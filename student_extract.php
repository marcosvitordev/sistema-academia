<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin', 'recepcao']);

$pageTitle   = "Extrato Financeiro do Aluno";
$currentPage = "payments";

$student_id = $_GET['id'] ?? null;

if (!$student_id) {
    header("Location: payments.php");
    exit;
}

// ===========================
// BUSCAR DADOS DO ALUNO + VALOR DO PLANO
// ===========================
$stmt = $pdo->prepare("
    SELECT s.*, p.price AS plan_value, p.name AS plan_name
    FROM students s
    LEFT JOIN plans p ON p.id = s.plan_id
    WHERE s.id = ?
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    echo "Aluno não encontrado.";
    exit;
}

// pega o valor mensal vindo de p.price
$valorMensal = floatval($student['plan_value']);

// se vier 0 ou NULL, usa um valor padrão (ajuste se quiser)
if ($valorMensal <= 0) {
    $valorMensal = 100.00; // padrão, já que seu plano está com price 100.00
}

// ===========================
// PAGAR TODAS AS PENDÊNCIAS
// ===========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_all'])) {

    // Buscar mensalidades pendentes/atrasadas
    $stmtPend = $pdo->prepare("
        SELECT * FROM payments 
        WHERE student_id = ? 
          AND status IN ('pendente','atrasado')
        ORDER BY due_date ASC
    ");
    $stmtPend->execute([$student_id]);
    $pendencias = $stmtPend->fetchAll();

    if (!empty($pendencias)) {

        $hoje = date("Y-m-d");
        $ultimaData = null;

        // Atualiza cada mensalidade com valor REAL
        $update = $pdo->prepare("
            UPDATE payments SET 
                amount = ?, 
                paid_date = ?, 
                status = 'pago'
            WHERE id = ?
        ");

        foreach ($pendencias as $p) {
            $update->execute([
                $valorMensal,
                $hoje,
                $p['id']
            ]);
            $ultimaData = $p['due_date'];
        }

        // Atualizar vencimento do aluno para o mês seguinte ao último vencimento
        if ($ultimaData) {
            $nova = new DateTime($ultimaData);
            $nova->modify("+1 month");

            $stmtDue = $pdo->prepare("
                UPDATE students SET due_date = ?, status='ativo'
                WHERE id = ?
            ");
            $stmtDue->execute([$nova->format("Y-m-d"), $student_id]);
        }

        flash('extract_success', 'Todas as pendências foram pagas com sucesso!');
    } else {
        flash('extract_error', 'Nenhuma pendência para pagar.');
    }

    header("Location: student_extract.php?id=" . $student_id);
    exit;
}


// ===========================
// BUSCAR HISTÓRICO DE PAGAMENTOS
// ===========================
$stmtPay = $pdo->prepare("
    SELECT * FROM payments
    WHERE student_id = ?
    ORDER BY due_date ASC
");
$stmtPay->execute([$student_id]);
$payments = $stmtPay->fetchAll();

include 'partials/header.php';
include 'partials/sidebar.php';

$success = flash('extract_success');
$error   = flash('extract_error');
?>

<div class="page-header">
  <h2>Extrato Financeiro — <?= htmlspecialchars($student['name']) ?></h2>
</div>

<div class="card">
    <p><strong>Aluno:</strong> <?= htmlspecialchars($student['name']) ?></p>
    <p><strong>Plano:</strong> <?= $student['plan_name'] ?? 'Sem plano' ?></p>
    <p><strong>Valor mensal:</strong> R$ <?= number_format($valorMensal, 2, ',', '.') ?></p>
    <p><strong>Vencimento atual:</strong> <?= $student['due_date'] ? date('d/m/Y', strtotime($student['due_date'])) : '-' ?></p>

    <a href="payments.php" class="btn btn-outline">Voltar</a>
</div>

<?php if ($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-error"><?= $error ?></div>
<?php endif; ?>

<!-- BOTÃO PAGAR TODAS AS PENDÊNCIAS -->
<div class="card" style="margin-bottom:15px;">
    <form method="POST" onsubmit="return confirm('Deseja realmente pagar TODAS as pendências deste aluno?');">
        <button class="btn btn-primary" name="pay_all" value="1">
            💰 Pagar todas as pendências
        </button>
    </form>
</div>

<!-- TABELA DO EXTRATO -->
<div class="card">
  <h3>Histórico de Mensalidades</h3>

  <table class="tabela">
    <thead>
      <tr>
        <th>Mês</th>
        <th>Vencimento</th>
        <th>Valor</th>
        <th>Status</th>
        <th>Pago em</th>
        <th>Recibo</th>
      </tr>
    </thead>

    <tbody>
      <?php if (empty($payments)): ?>
        <tr><td colspan="6" style="text-align:center;">Nenhuma mensalidade registrada.</td></tr>
      <?php else: ?>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td><?= date('m/Y', strtotime($p['due_date'])) ?></td>
            <td><?= date('d/m/Y', strtotime($p['due_date'])) ?></td>
            <td>R$ <?= number_format($p['amount'], 2, ',', '.') ?></td>

            <td>
              <?php if ($p['status'] == 'pago'): ?>
                <span style="color:green;font-weight:bold;">Pago</span>
              <?php elseif ($p['status'] == 'pendente'): ?>
                <span style="color:orange;font-weight:bold;">Pendente</span>
              <?php else: ?>
                <span style="color:red;font-weight:bold;">Atrasado</span>
              <?php endif; ?>
            </td>

            <td>
              <?= $p['paid_date'] ? date('d/m/Y', strtotime($p['paid_date'])) : '-' ?>
            </td>

            <td>
              <?php if ($p['status'] == 'pago'): ?>
                <a class="btn btn-small" 
                   target="_blank"
                   href="recibo.php?id=<?= $p['id'] ?>">
                   📄 Recibo
                </a>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include 'partials/footer.php'; ?>
