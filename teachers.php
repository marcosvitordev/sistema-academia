<?php
// teachers.php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin']);

$pageTitle   = "Professores";
$currentPage = "teachers";

// SALVAR
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = $_POST['id'] ?? '';
    $name      = trim($_POST['name'] ?? '');
    $specialty = trim($_POST['specialty'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $status    = $_POST['status'] ?? 'ativo';

    if ($name === '') {
        flash('teachers_error', 'Nome é obrigatório.');
    } else {
        if ($id) {
            $stmt = $pdo->prepare("
              UPDATE teachers
              SET name = ?, specialty = ?, phone = ?, email = ?, status = ?
              WHERE id = ?
            ");
            $stmt->execute([$name, $specialty, $phone, $email, $status, $id]);
            flash('teachers_success', 'Professor atualizado.');
        } else {
            $stmt = $pdo->prepare("
              INSERT INTO teachers (name, specialty, phone, email, status)
              VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $specialty, $phone, $email, $status]);
            flash('teachers_success', 'Professor cadastrado.');
        }
    }
    header("Location: teachers.php");
    exit;
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
    $stmt->execute([$id]);
    flash('teachers_success', 'Professor excluído.');
    header("Location: teachers.php");
    exit;
}

// EDIT
$editing = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
    $stmt->execute([$id]);
    $editing = $stmt->fetch();
}

include 'partials/header.php';
include 'partials/sidebar.php';

$success = flash('teachers_success');
$error   = flash('teachers_error');
?>

<div class="page-header">
  <h2>Professores</h2>
  <p>Cadastro e gerenciamento de professores.</p>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="grid-2">
  <div class="card">
    <h3><?= $editing ? 'Editar Professor' : 'Novo Professor' ?></h3>
    <form method="post" class="form-grid">
      <input type="hidden" name="id" value="<?= htmlspecialchars($editing['id'] ?? '') ?>">

      <div class="form-group">
        <label>Nome *</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($editing['name'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label>Especialidade</label>
        <input type="text" name="specialty" value="<?= htmlspecialchars($editing['specialty'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label>Telefone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($editing['phone'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label>E-mail</label>
        <input type="email" name="email" value="<?= htmlspecialchars($editing['email'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label>Status</label>
        <?php $s = $editing['status'] ?? 'ativo'; ?>
        <select name="status">
          <option value="ativo"   <?= $s === 'ativo' ? 'selected' : '' ?>>Ativo</option>
          <option value="inativo" <?= $s === 'inativo' ? 'selected' : '' ?>>Inativo</option>
        </select>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Salvar</button>
        <a href="teachers.php" class="btn btn-outline">Cancelar</a>
      </div>
    </form>
  </div>

  <div class="card">
    <h3>Lista de Professores</h3>
    <table class="tabela">
      <thead>
        <tr>
          <th>Nome</th>
          <th>Especialidade</th>
          <th>Telefone</th>
          <th>Status</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $stmt = $pdo->query("SELECT * FROM teachers ORDER BY created_at DESC");
        foreach ($stmt as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['specialty']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><span class="badge badge-<?= htmlspecialchars($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
            <td>
              <a class="link" href="teachers.php?edit=<?= $row['id'] ?>">Editar</a>
              <a class="link link-danger"
                 onclick="return confirm('Excluir este professor?')"
                 href="teachers.php?delete=<?= $row['id'] ?>">Excluir</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'partials/footer.php'; ?>
