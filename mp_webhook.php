<?php
require 'config.php';

// SDK
$mpAutoload = __DIR__ . '/sdk/lib/vendor/autoload.php';
if (!file_exists($mpAutoload)) {
    http_response_code(500);
    echo "SDK Mercado Pago não encontrado.";
    exit;
}
require_once $mpAutoload;

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;

$mpAccessToken = null;
if (isset($config) && is_array($config) && !empty($config['accesstoken'])) {
    $mpAccessToken = $config['accesstoken'];
}
if (!$mpAccessToken && getenv('MP_ACCESS_TOKEN')) {
    $mpAccessToken = getenv('MP_ACCESS_TOKEN');
}
if (!$mpAccessToken) {
    http_response_code(500);
    echo "Access Token Mercado Pago não configurado.";
    exit;
}
MercadoPagoConfig::setAccessToken($mpAccessToken);

/**
 * Recebe notificações em formatos diferentes.
 * Normalmente vem: { "type": "payment", "data": { "id": "123" } }
 * ou querystring: ?type=payment&data.id=123
 */
$paymentId = null;

// querystring
if (isset($_GET['data_id'])) $paymentId = $_GET['data_id'];
if (isset($_GET['id'])) $paymentId = $_GET['id'];
if (isset($_GET['data.id'])) $paymentId = $_GET['data.id'];

// json body
$raw = file_get_contents('php://input');
if ($raw) {
    $body = json_decode($raw, true);
    if (isset($body['data']['id'])) $paymentId = $body['data']['id'];
    if (isset($body['id'])) $paymentId = $body['id'];
}

if (!$paymentId) {
    // Não quebra: só responde ok pra MP não ficar tentando infinito sem necessidade
    http_response_code(200);
    echo "OK (no payment id)";
    exit;
}

try {
    $client = new PaymentClient();
    $mpPayment = $client->get((int)$paymentId);

    $status = $mpPayment->status ?? null;
    $externalRef = $mpPayment->external_reference ?? null; // aqui é o ID do payments da sua tabela
    $paidAmount = (float)($mpPayment->transaction_amount ?? 0);
    $dateApproved = $mpPayment->date_approved ?? null; // pode ser null

    if (!$externalRef) {
        http_response_code(200);
        echo "OK (no external_reference)";
        exit;
    }

    $payment_id = (int)$externalRef;

    // Atualiza MP status no seu banco
    $up = $pdo->prepare("
        UPDATE payments SET
            mp_payment_id = ?,
            mp_status = ?
        WHERE id = ?
    ");
    $up->execute([(string)$paymentId, (string)$status, $payment_id]);

    // Se aprovado, marca como pago (e atualiza vencimento do aluno)
    if ($status === 'approved') {
        $paid_date = date("Y-m-d");
        if (!empty($dateApproved)) {
            // tenta converter para YYYY-MM-DD se vier ISO
            $ts = strtotime($dateApproved);
            if ($ts) $paid_date = date("Y-m-d", $ts);
        }

        // marca como pago
        $stmt = $pdo->prepare("
            UPDATE payments SET 
                amount = ?, 
                paid_date = ?, 
                status = 'pago'
            WHERE id = ?
        ");
        $stmt->execute([$paidAmount, $paid_date, $payment_id]);

        // atualiza vencimento do aluno
        $stmt = $pdo->prepare("SELECT student_id, due_date FROM payments WHERE id = ?");
        $stmt->execute([$payment_id]);
        $info = $stmt->fetch();

        if ($info) {
            $nova = new DateTime($info['due_date']);
            $nova->modify("+1 month");

            $updateStudent = $pdo->prepare("
                UPDATE students 
                SET due_date = ?, status = 'ativo'
                WHERE id = ?
            ");
            $updateStudent->execute([$nova->format("Y-m-d"), $info['student_id']]);
        }
    }

    http_response_code(200);
    echo "OK";
    exit;

} catch (Exception $e) {
    // Mercado Pago costuma reenviar, então retornamos 200 pra não virar loop infinito
    http_response_code(200);
    echo "OK (exception)";
    exit;
}
