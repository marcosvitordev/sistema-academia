<?php
require 'config.php';
require 'auth.php';
require_login();

require 'vendor/autoload.php';

use Dompdf\Dompdf;

$payment_id = $_GET['id'] ?? null;

if (!$payment_id) {
    echo "Pagamento inválido.";
    exit;
}

// Buscar pagamento + aluno
$stmt = $pdo->prepare("
    SELECT pay.*, s.name AS student_name, s.cpf, s.phone, s.email
    FROM payments pay
    JOIN students s ON s.id = pay.student_id
    WHERE pay.id = ?
");
$stmt->execute([$payment_id]);
$pay = $stmt->fetch();

if (!$pay || $pay['status'] !== 'pago') {
    echo "Pagamento não encontrado ou ainda não está marcado como pago.";
    exit;
}

$nomeAluno  = htmlspecialchars($pay['student_name']);
$cpfAluno   = htmlspecialchars($pay['cpf']);
$dataPagto  = date('d/m/Y', strtotime($pay['paid_date']));
$dataVenc   = date('d/m/Y', strtotime($pay['due_date']));
$mesAno     = date('m/Y', strtotime($pay['due_date']));
$valor      = number_format($pay['amount'], 2, ',', '.');

// Caminho da assinatura (pode trocar)
$assinaturaImg = "assets/assinatura.png";

$html = "
<html>
<head>
<meta charset='utf-8'>
<style>
  body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 13px;
    color: #333;
    margin: 0;
    padding: 0;
  }

  .recibo-container {
    width: 90%;
    margin: 25px auto;
    padding: 25px;
    border: 2px solid #1a73e8;
    border-radius: 10px;
  }

  .header {
    text-align: center;
    border-bottom: 2px solid #1a73e8;
    padding-bottom: 10px;
    margin-bottom: 20px;
  }

  .header h1 {
    font-size: 26px;
    margin: 0;
    color: #1a73e8;
    font-weight: bold;
  }

  .subtitulo {
    font-size: 14px;
    margin-top: 5px;
    color: #555;
  }

  .linha {
    margin: 10px 0;
    font-size: 15px;
  }

  .label {
    font-weight: bold;
    color: #000;
  }

  .info-box {
    background: #f5f9ff;
    border-left: 4px solid #1a73e8;
    padding: 12px;
    margin: 15px 0;
    border-radius: 6px;
  }

  .assinatura {
    text-align: center;
    margin-top: 40px;
  }

  .assinatura img {
    width: 200px;
    margin-bottom: 5px;
  }

  .assinatura span {
    display: block;
    width: 240px;
    margin: 0 auto;
    border-top: 1px solid #000;
    padding-top: 5px;
    font-size: 13px;
  }

  .footer {
    margin-top: 35px;
    text-align: center;
    font-size: 12px;
    color: #777;
    border-top: 1px solid #ddd;
    padding-top: 10px;
  }
</style>
</head>

<body>

<div class='recibo-container'>

  <div class='header'>
    <h1>RECIBO DE PAGAMENTO</h1>
    <div class='subtitulo'>Academia Exemplo Fitness • CNPJ: 00.000.000/0001-00</div>
  </div>

  <div class='linha'>
    <span class='label'>Aluno:</span> {$nomeAluno}
  </div>

  <div class='linha'>
    <span class='label'>CPF:</span> {$cpfAluno}
  </div>

  <div class='linha'>
    <span class='label'>Período da mensalidade:</span> {$mesAno}
  </div>

  <div class='linha'>
    <span class='label'>Vencimento:</span> {$dataVenc}
  </div>

  <div class='linha'>
    <span class='label'>Valor Pago:</span> <strong>R$ {$valor}</strong>
  </div>

  <div class='linha'>
    <span class='label'>Data do Pagamento:</span> {$dataPagto}
  </div>

  <div class='info-box'>
    Confirmamos que o aluno acima efetuou o pagamento da mensalidade referente ao período mencionado.
    Este documento comprova o recebimento do valor pela academia.
  </div>

  <div class='assinatura'>
    <img src='{$assinaturaImg}' alt='Assinatura'>
    <span>Responsável Financeiro</span>
  </div>

  <div class='footer'>
    Documento gerado automaticamente pelo Sistema Academia • Não necessita de assinatura física.
  </div>

</div>

</body>
</html>
";

// Gerar PDF
$dompdf = new Dompdf();
$dompdf->set_option('isRemoteEnabled', true);
$dompdf->set_option('isHtml5ParserEnabled', true);

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream("recibo-{$payment_id}.pdf", [
    "Attachment" => true
]);
