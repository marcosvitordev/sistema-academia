<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin']);

$pageTitle   = "Planos";
$currentPage = "plans";

// ==================== SALVAR (INSERT / UPDATE) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id     = $_POST['id'] ?? '';
    $name   = trim($_POST['name']);
    $price  = $_POST['price'];
    $status = $_POST['status'] ?? 'ativo';

    if ($name === '' || $price === '') {
        flash("plans_error", "Preencha todos os campos obrigatórios.");
        header("Location: plans.php");
        exit;
    }

    if ($id) {
        // UPDATE
        $stmt = $pdo->prepare("
            UPDATE plans
            SET name=?, price=?, status=?
            WHERE id=?
        ");

        $stmt->execute([$name, $price, $status, $id]);
        flash("plans_success", "Plano atualizado com sucesso.");

    } else {
        // INSERT
        $stmt = $pdo->prepare("
            INSERT INTO plans (name, price, status)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([$name, $price, $status]);
        flash("plans_success", "Plano criado com sucesso.");
    }

    header("Location: plans.php");
    exit;
}

// ==================== DELETAR ====================
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM plans WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    flash("plans_success", "Plano removido.");
    header("Location: plans.php");
    exit;
}

// ==================== EDITAR ====================
$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM plans WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editing = $stmt->fetch();
}

// ==================== LISTAR PLANOS ====================
$plans = $pdo->query("SELECT * FROM plans ORDER BY id DESC")->fetchAll();

include 'partials/header.php';
include 'partials/sidebar.php';

$success = flash("plans_success");
$error   = flash("plans_error");
?>

<div class="page-header">
  <h2>Planos Mensais</h2>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

<div class="grid-2">

<!-- =============== FORMULÁRIO DO PLANO =============== -->

<div class="card">
  <h3><?= $editing ? "Editar Plano" : "Novo Plano" ?></h3>

  <form method="post" class="form-grid">
    
    <input type="hidden" name="id" value="<?= $editing['id'] ?? '' ?>">

    <div class="form-group">
      <label>Nome do Plano *</label>
      <input type="text" name="name" required
             value="<?= $editing['name'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>Preço Mensal (R$) *</label>
      <input type="number" step="0.01" name="price" required
             value="<?= $editing['price'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>Status</label>
      <?php $status = $editing['status'] ?? 'ativo'; ?>
      <select name="status">
        <option value="ativo" <?= $status=='ativo'?'selected':'' ?>>Ativo</option>
        <option value="inativo" <?= $status=='inativo'?'selected':'' ?>>Inativo</option>
      </select>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary">Salvar</button>
      <a class="btn btn-outline" href="plans.php">Cancelar</a>
    </div>

  </form>
</div>

<!-- =============== LISTA DE PLANOS =============== -->

<div class="card">
  <h3>Planos Cadastrados</h3>

  <table class="tabela">
    <thead>
      <tr>
        <th>Nome</th>
        <th>Preço</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>

    <tbody>
      <?php foreach ($plans as $p): ?>

      <tr>
        <td><?= $p['name'] ?></td>
        <td>R$ <?= number_format($p['price'], 2, ',', '.') ?></td>

        <td>
          <span class="badge badge-<?= $p['status'] ?>">
            <?= $p['status'] ?>
          </span>
        </td>

        <td>
          <a class="link" href="plans.php?edit=<?= $p['id'] ?>">Editar</a>

          <a class="link link-danger"
             onclick="return confirm('Excluir este plano?')"
             href="plans.php?delete=<?= $p['id'] ?>">
             Excluir
          </a>
        </td>
      </tr>

      <?php endforeach; ?>
    </tbody>

  </table>
</div>

</div>

<?php include 'partials/footer.php'; ?>
