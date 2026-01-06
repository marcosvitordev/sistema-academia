<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin']); // Só admin vê contas

$pageTitle = "Despesas";
$currentPage = "expenses";

// SALVAR
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $desc   = $_POST['description'];
    $amount = $_POST['amount'];
    $date   = $_POST['expense_date'];
    $cat    = $_POST['category'];

    if ($desc && $amount && $date) {
        $stmt = $pdo->prepare("INSERT INTO expenses (description, amount, expense_date, category) VALUES (?, ?, ?, ?)");
        $stmt->execute([$desc, $amount, $date, $cat]);
        flash('success', 'Despesa lançada.');
    } else {
        flash('error', 'Preencha os campos obrigatórios.');
    }
    header("Location: expenses.php");
    exit;
}

// DELETAR
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([$_GET['delete']]);
    flash('success', 'Despesa removida.');
    header("Location: expenses.php");
    exit;
}

include 'partials/header.php';
include 'partials/sidebar.php';
?>

<div class="page-header">
    <h2>Controle de Despesas</h2>
</div>

<?php if($msg = flash('success')): ?><div class="alert alert-success"><?=$msg?></div><?php endif; ?>
<?php if($err = flash('error')): ?><div class="alert alert-error"><?=$err?></div><?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h3>Lançar Saída</h3>
        <form method="post" class="form-grid">
            <div class="form-group form-group-full">
                <label>Descrição *</label>
                <input type="text" name="description" required placeholder="Ex: Conta de Luz">
            </div>
            
            <div class="form-group">
                <label>Valor (R$) *</label>
                <input type="number" step="0.01" name="amount" required>
            </div>

            <div class="form-group">
                <label>Data *</label>
                <input type="date" name="expense_date" required value="<?= date('Y-m-d') ?>">
            </div>

            <div class="form-group">
                <label>Categoria</label>
                <select name="category">
                    <option value="Infraestrutura">Infraestrutura</option>
                    <option value="Pessoal">Pessoal / Salários</option>
                    <option value="Equipamentos">Equipamentos</option>
                    <option value="Outros">Outros</option>
                </select>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary">Registrar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>Últimas Despesas</h3>
        <table class="tabela">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Descrição</th>
                    <th>Valor</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query("SELECT * FROM expenses ORDER BY expense_date DESC LIMIT 10");
                foreach($stmt as $row):
                ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($row['expense_date'])) ?></td>
                    <td>
                        <?= htmlspecialchars($row['description']) ?><br>
                        <small class="badge" style="font-size:0.7em"><?= $row['category'] ?></small>
                    </td>
                    <td style="color: #ef4444; font-weight:bold;">- R$ <?= number_format($row['amount'], 2, ',', '.') ?></td>
                    <td><a href="expenses.php?delete=<?=$row['id']?>" class="link link-danger" onclick="return confirm('Apagar?')">X</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'partials/footer.php'; ?>