<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin', 'recepcao']);

$pageTitle   = "Pagamentos";
$currentPage = "payments";

/**
 * ==========================
 * MERCADO PAGO SDK (PIX)
 * ==========================
 * Estrutura informada:
 * sistemacademia2/sdk/lib/vendor/autoload.php
 */
$mpAutoload = __DIR__ . '/sdk/lib/vendor/autoload.php';
if (!file_exists($mpAutoload)) {
    die("SDK Mercado Pago não encontrado em: {$mpAutoload}");
}
require_once $mpAutoload;

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;

/**
 * Tenta pegar o access token do seu config.php
 * - Se seu config.php tiver: $config['accesstoken']
 * - ou defina em env: MP_ACCESS_TOKEN
 */
$mpAccessToken = null;
if (isset($config) && is_array($config) && !empty($config['accesstoken'])) {
    $mpAccessToken = $config['accesstoken'];
}
if (!$mpAccessToken && getenv('MP_ACCESS_TOKEN')) {
    $mpAccessToken = getenv('MP_ACCESS_TOKEN');
}
if (!$mpAccessToken) {
    die("Access Token do Mercado Pago não configurado. Defina em config.php (accesstoken) ou na env MP_ACCESS_TOKEN.");
}
MercadoPagoConfig::setAccessToken($mpAccessToken);

/**
 * URL do webhook (ajuste se necessário)
 * Ex: https://seudominio.com/mp_webhook.php
 */
function base_url() {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $proto = $https ? "https" : "http";
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return "{$proto}://{$host}{$dir}";
}
$mpWebhookUrl = base_url() . "https://ophelia-nonmetalliferous-camelia.ngrok-free.dev/mp_webhook.php";

/**
 * ==========================
 * FUNÇÃO BADGE STATUS
 * ==========================
 */
function badge_status($s) {
    $s = strtolower($s);
    $map = [
        'pago'      => "background:#22c55e33;color:#22c55e;",
        'pendente'  => "background:#eab30833;color:#eab308;",
        'atrasado'  => "background:#ef444433;color:#ef4444;"
    ];
    $style = $map[$s] ?? "background:#94a3b833;color:#94a3b8;";
    return "<span style='padding:4px 10px;border-radius:30px;{$style}'>".htmlspecialchars($s)."</span>";
}

/**
 * ==========================
 * GERAR MENSALIDADES MULTIMÊS
 * ==========================
 */
$alunos = $pdo->query("SELECT * FROM students WHERE due_date IS NOT NULL")->fetchAll();

foreach ($alunos as $aluno) {
    $venc = new DateTime($aluno['due_date']);
    $hoje = new DateTime();

    while ($venc <= $hoje) {
        $mes = $venc->format("Y-m");

        $check = $pdo->prepare("
            SELECT COUNT(*) 
            FROM payments 
            WHERE student_id = ? 
              AND DATE_FORMAT(due_date, '%Y-%m') = ?
        ");
        $check->execute([$aluno['id'], $mes]);

        if ($check->fetchColumn() == 0) {
            $insert = $pdo->prepare("
                INSERT INTO payments (student_id, amount, due_date, status)
                VALUES (?, 0.00, ?, 'pendente')
            ");
            $insert->execute([
                $aluno['id'],
                $venc->format("Y-m-d")
            ]);
        }

        $venc->modify("+1 month");
    }
}

/**
 * ==========================
 * FUNÇÃO: MARCAR COMO PAGO (REUSO)
 * ==========================
 */
function marcarComoPago(PDO $pdo, int $payment_id, float $amount, ?string $paid_date = null) {
    $paid_date = $paid_date ?: date("Y-m-d");

    // Atualiza pagamento
    $stmt = $pdo->prepare("
        UPDATE payments SET 
            amount = ?, 
            paid_date = ?, 
            status = 'pago'
        WHERE id = ?
    ");
    $stmt->execute([$amount, $paid_date, $payment_id]);

    // Atualiza vencimento do aluno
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

/**
 * ==========================
 * POST: PAGAMENTO MANUAL ou GERAR PIX
 * ==========================
 */
$pixData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action     = $_POST['action'] ?? '';
    $payment_id = (int)($_POST['payment_id'] ?? 0);
    $amount     = (float)($_POST['amount'] ?? 0);

    if ($payment_id <= 0) {
        flash('payments_error', 'Pagamento inválido.');
        header("Location: payments.php");
        exit;
    }

    if ($action === 'manual_pay') {
        if ($amount <= 0) {
            flash('payments_error', 'Pagamento inválido. Preencha o valor.');
            header("Location: payments.php?pagar=" . $payment_id);
            exit;
        }

        marcarComoPago($pdo, $payment_id, $amount);
        flash('payments_success', 'Pagamento registrado com sucesso!');
        header("Location: payments.php");
        exit;
    }

    if ($action === 'generate_pix') {
        if ($amount <= 0) {
            flash('payments_error', 'Informe um valor válido para gerar o PIX.');
            header("Location: payments.php?pagar=" . $payment_id);
            exit;
        }

        // Busca info do aluno (para payer)
        $stmt = $pdo->prepare("
            SELECT pay.*, s.name AS student_name, s.email AS student_email, s.cpf AS student_cpf
            FROM payments pay
            JOIN students s ON s.id = pay.student_id
            WHERE pay.id = ?
        ");
        $stmt->execute([$payment_id]);
        $mens = $stmt->fetch();

        if (!$mens) {
            flash('payments_error', 'Mensalidade não encontrada.');
            header("Location: payments.php");
            exit;
        }

        try {
            $client = new PaymentClient();

            // CPF numérico (se existir)
            $cpfNumerico = '';
            if (!empty($mens['student_cpf'])) {
                $cpfNumerico = preg_replace('/\D/', '', $mens['student_cpf']);
            }

            $payer = [
                "email" => !empty($mens['student_email']) ? $mens['student_email'] : "pagador{$payment_id}@exemplo.com"
            ];
            if (!empty($cpfNumerico)) {
                $payer["identification"] = [
                    "type"   => "CPF",
                    "number" => $cpfNumerico
                ];
            }

            $description = "Mensalidade Academia - " . $mens['student_name'] . " (" . date('m/Y', strtotime($mens['due_date'])) . ")";

            $createRequest = [
                "transaction_amount" => (float)$amount,
                "description" => $description,
                "payment_method_id" => "pix",
                "payer" => $payer,

                // MUITO IMPORTANTE: usar o payment_id do seu banco como referência
                "external_reference" => (string)$payment_id,

                // webhook
                // "notification_url" => $mpWebhookUrl,
                "notification_url" => $config['url_notification_sdk'],

            ];

            $mpPayment = $client->create($createRequest);

            // Dados PIX
            $qrBase64 = $mpPayment->point_of_interaction->transaction_data->qr_code_base64 ?? null;
            $qrCode   = $mpPayment->point_of_interaction->transaction_data->qr_code ?? null;
            $ticket   = $mpPayment->point_of_interaction->transaction_data->ticket_url ?? null;

            // Salva no banco (se colunas existirem)
            // Se você ainda não rodou o ALTER TABLE, essas colunas podem não existir.
            // Nesse caso, comente este bloco.
            $up = $pdo->prepare("
                UPDATE payments SET
                    mp_payment_id = ?,
                    mp_status = ?,
                    mp_qr_code = ?,
                    mp_qr_base64 = ?,
                    mp_ticket_url = ?,
                    mp_created_at = NOW()
                WHERE id = ?
            ");
            $up->execute([
                (string)($mpPayment->id ?? ''),
                (string)($mpPayment->status ?? 'pending'),
                $qrCode,
                $qrBase64,
                $ticket,
                $payment_id
            ]);

            // Mostra na tela
            $pixData = [
                "mp_id"   => $mpPayment->id ?? null,
                "status"  => $mpPayment->status ?? null,
                "qrBase64"=> $qrBase64,
                "qrCode"  => $qrCode,
                "ticket"  => $ticket
            ];

            flash('payments_success', 'PIX gerado! Aguarde o pagamento e a confirmação automática.');
            header("Location: payments.php?pagar={$payment_id}&pix=1");
            exit;

        } catch (\MercadoPago\Exceptions\MPApiException $e) {
    $apiResponse = $e->getApiResponse(); // traz status code + corpo
    $content = $apiResponse ? $apiResponse->getContent() : null;

    // Mostra o erro na tela (pra debug). Depois você pode voltar a usar flash.
    echo "<pre>";
    echo "MPApiException\n";
    echo "Status Code: " . ($apiResponse ? $apiResponse->getStatusCode() : "N/A") . "\n";
    echo "Response:\n";
    var_dump($content);
    echo "</pre>";
    exit;

} catch (Exception $e) {
    echo "<pre>Exception:\n" . $e->getMessage() . "</pre>";
    exit;
}

    }

    flash('payments_error', 'Ação inválida.');
    header("Location: payments.php");
    exit;
}

/**
 * ==========================
 * SELECIONAR MENSALIDADE
 * ==========================
 */
$mensalidade = null;

if (isset($_GET['pagar'])) {
    $stmt = $pdo->prepare("
        SELECT pay.*, s.name AS student_name, s.phone, s.email AS student_email
        FROM payments pay
        JOIN students s ON s.id = pay.student_id
        WHERE pay.id = ?
    ");
    $stmt->execute([$_GET['pagar']]);
    $mensalidade = $stmt->fetch();

    // Se pediu para exibir o PIX salvo
    if ($mensalidade && isset($_GET['pix'])) {
        // Tenta buscar dados salvos
        $pixData = [
            "mp_id"   => $mensalidade['mp_payment_id'] ?? null,
            "status"  => $mensalidade['mp_status'] ?? null,
            "qrBase64"=> $mensalidade['mp_qr_base64'] ?? null,
            "qrCode"  => $mensalidade['mp_qr_code'] ?? null,
            "ticket"  => $mensalidade['mp_ticket_url'] ?? null,
        ];
    }
}

/**
 * ==========================
 * FILTROS POR MÊS/ANO
 * ==========================
 */
$currentYear = date('Y');
$month = isset($_GET['month']) && $_GET['month'] !== '' ? $_GET['month'] : '';
$year  = isset($_GET['year']) && $_GET['year'] !== '' ? $_GET['year'] : '';

$conditions = ["pay.status IN ('pendente', 'atrasado')"];
$params = [];

if ($month !== '') {
    $conditions[] = "DATE_FORMAT(pay.due_date, '%m') = ?";
    $params[] = str_pad($month, 2, '0', STR_PAD_LEFT);
}

if ($year !== '') {
    $conditions[] = "DATE_FORMAT(pay.due_date, '%Y') = ?";
    $params[] = $year;
}

$sqlMensalidades = "
    SELECT pay.*, s.name AS student_name, s.phone, s.id AS student_id
    FROM payments pay
    JOIN students s ON s.id = pay.student_id
    WHERE " . implode(" AND ", $conditions) . "
    ORDER BY pay.due_date ASC
";

$stmt = $pdo->prepare($sqlMensalidades);
$stmt->execute($params);
$mensalidades = $stmt->fetchAll();

include 'partials/header.php';
include 'partials/sidebar.php';

$success = flash('payments_success');
$error   = flash('payments_error');
?>

<div class="page-header">
  <h2>Mensalidades Pendentes / Atrasadas</h2>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

<div class="card" style="margin-bottom: 15px;">
    <form method="GET" class="form-grid">

        <div class="form-group">
            <label>Mês</label>
            <select name="month">
                <option value="">Todos</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= ($month == $m ? 'selected' : '') ?>>
                        <?= str_pad($m, 2, '0', STR_PAD_LEFT) ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Ano</label>
            <select name="year">
                <option value="">Todos</option>
                <?php for ($y = $currentYear - 3; $y <= $currentYear + 1; $y++): ?>
                    <option value="<?= $y ?>" <?= ($year == $y ? 'selected' : '') ?>>
                        <?= $y ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary">Filtrar</button>
            <a href="payments.php" class="btn btn-outline">Limpar</a>
        </div>
    </form>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="form-group" style="width:300px;">
        <label>Pesquisar aluno</label>
        <input type="text" id="searchInput" placeholder="Digite o nome...">
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const input = document.getElementById("searchInput");
    const rows = document.querySelectorAll("#mensalidadesTable tbody tr");

    input.addEventListener("keyup", () => {
        const filtro = input.value.toLowerCase();
        rows.forEach(row => {
            const nome = row.querySelector("td")?.innerText.toLowerCase();
            row.style.display = nome.includes(filtro) ? "" : "none";
        });
    });
});
</script>

<div class="card">
  <table class="tabela" id="mensalidadesTable">
    <thead>
      <tr>
        <th>Aluno</th>
        <th>Mês</th>
        <th>Telefone</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>

    <tbody>
    <?php if (empty($mensalidades)): ?>
      <tr><td colspan="5" style="text-align:center;">Nenhuma mensalidade pendente 🎉</td></tr>
    <?php else: foreach ($mensalidades as $m): ?>
      <tr>
        <td><?= htmlspecialchars($m['student_name']) ?></td>
        <td><?= date('m/Y', strtotime($m['due_date'])) ?></td>
        <td><?= $m['phone'] ?: '-' ?></td>
        <td><?= badge_status($m['status']) ?></td>
        <td>
          <a class="btn btn-small btn-primary" href="payments.php?pagar=<?= $m['id'] ?>">Pagar</a>
          <a class="btn btn-small" href="student_extract.php?id=<?= $m['student_id'] ?>">Extrato</a>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php if ($mensalidade): ?>
<div class="card" style="margin-top:20px;">

  <h3>Pagar Mensalidade — <?= htmlspecialchars($mensalidade['student_name']) ?></h3>

  <div class="form-group form-group-full" style="margin-bottom:10px;">
    <strong>Mês:</strong> <?= date('m/Y', strtotime($mensalidade['due_date'])) ?><br>
    <strong>Vencimento:</strong> <?= date('d/m/Y', strtotime($mensalidade['due_date'])) ?><br>
    <small style="opacity:.8;">Webhook Mercado Pago: <?= htmlspecialchars($mpWebhookUrl) ?></small>
  </div>

  <form method="post" class="form-grid" style="margin-bottom:16px;">
    <input type="hidden" name="payment_id" value="<?= (int)$mensalidade['id'] ?>">

    <div class="form-group">
      <label>Valor (R$)</label>
      <input type="number" step="0.01" name="amount" required value="<?= htmlspecialchars($mensalidade['amount'] ?? '') ?>">
    </div>

    <div class="form-actions">
      <button class="btn btn-primary" name="action" value="generate_pix">Gerar PIX (QR Code)</button>
      <button class="btn btn-outline" name="action" value="manual_pay">Confirmar Manual</button>
      <a class="btn btn-outline" href="payments.php">Cancelar</a>
    </div>
  </form>

  <?php
    // Se já existe PIX salvo, exibe
    if (!empty($mensalidade['mp_qr_base64']) || !empty($mensalidade['mp_qr_code']) || !empty($mensalidade['mp_ticket_url'])):
  ?>
    <div class="card" style="margin-top:10px; padding:16px; border:1px solid rgba(255,255,255,.08);">
      <h4 style="margin-bottom:10px;">PIX gerado</h4>

      <div style="display:flex; gap:16px; flex-wrap:wrap; align-items:flex-start;">
        <?php if (!empty($mensalidade['mp_qr_base64'])): ?>
          <div>
            <img
              src="data:image/png;base64,<?= htmlspecialchars($mensalidade['mp_qr_base64']) ?>"
              width="220"
              alt="QR Code PIX"
              style="border-radius:12px; border:1px solid rgba(255,255,255,.08);"
            />
          </div>
        <?php endif; ?>

        <div style="flex:1; min-width:260px;">
          <div style="margin-bottom:8px;">
            <strong>Status MP:</strong> <?= htmlspecialchars($mensalidade['mp_status'] ?? '-') ?><br>
            <strong>ID MP:</strong> <?= htmlspecialchars($mensalidade['mp_payment_id'] ?? '-') ?>
          </div>

          <?php if (!empty($mensalidade['mp_qr_code'])): ?>
            <label><strong>Copia e Cola</strong></label>
            <textarea readonly style="width:100%; min-height:120px; padding:10px; border-radius:12px;"><?= htmlspecialchars($mensalidade['mp_qr_code']) ?></textarea>
            <div style="display:flex; gap:10px; margin-top:8px; flex-wrap:wrap;">
              <button class="btn btn-small" type="button" onclick="navigator.clipboard.writeText(document.getElementById('pixcopy').value)">Copiar</button>
            </div>
            <textarea id="pixcopy" style="position:absolute; left:-9999px; top:-9999px;"><?= htmlspecialchars($mensalidade['mp_qr_code']) ?></textarea>
          <?php endif; ?>

          <?php if (!empty($mensalidade['mp_ticket_url'])): ?>
            <div style="margin-top:10px;">
              <a class="btn btn-small btn-primary" target="_blank" href="<?= htmlspecialchars($mensalidade['mp_ticket_url']) ?>">
                Abrir link do PIX
              </a>
            </div>
          <?php endif; ?>

          <p style="margin-top:10px; opacity:.85;">
            Assim que o PIX for pago, o Mercado Pago chamará o webhook e o sistema marcará como <strong>pago</strong> automaticamente.
          </p>
        </div>
      </div>
    </div>
  <?php endif; ?>

</div>
<?php endif; ?>

<?php include 'partials/footer.php'; ?>
