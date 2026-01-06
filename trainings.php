<?php
// trainings.php
require 'config.php';
require 'auth.php';
require_login();
// professor e admin podem mexer
require_role(['admin','professor']);

$pageTitle   = "Treinos";
$currentPage = "trainings";

// Alunos
$students = $pdo->query("SELECT id, name FROM students ORDER BY name")->fetchAll();

// SALVAR
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id         = $_POST['id'] ?? '';
    $student_id = (int)($_POST['student_id'] ?? 0);
    $title      = trim($_POST['title'] ?? '');
    $description= trim($_POST['description'] ?? '');

    if (!$student_id || $title === '') {
        flash('trainings_error', 'Aluno e título são obrigatórios.');
    } else {
        if ($id) {
            $stmt = $pdo->prepare("
              UPDATE trainings SET student_id = ?, title = ?, description = ?
              WHERE id = ?
            ");
            $stmt->execute([$student_id, $title, $description, $id]);
            flash('trainings_success', 'Treino atualizado.');
        } else {
            $stmt = $pdo->prepare("
              INSERT INTO trainings (student_id, title, description)
              VALUES (?, ?, ?)
            ");
            $stmt->execute([$student_id, $title, $description]);
            flash('trainings_success', 'Treino cadastrado.');
        }
    }
    header("Location: trainings.php");
    exit;
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM trainings WHERE id = ?");
    $stmt->execute([$id]);
    flash('trainings_success', 'Treino excluído.');
    header("Location: trainings.php");
    exit;
}

// EDIT
$editing = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM trainings WHERE id = ?");
    $stmt->execute([$id]);
    $editing = $stmt->fetch();
}

include 'partials/header.php';
include 'partials/sidebar.php';

$success = flash('trainings_success');
$error   = flash('trainings_error');
?>

<div class="page-header">
  <h2>Treinos</h2>
  <p>Cadastro de treinos por aluno.</p>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="grid-2">
  <div class="card">
    <h3><?= $editing ? 'Editar Treino' : 'Novo Treino' ?></h3>
    <form method="post" class="form-grid">
      <input type="hidden" name="id" value="<?= htmlspecialchars($editing['id'] ?? '') ?>">

      <div class="form-group">
        <label>Aluno *</label>
        <select name="student_id" required>
          <option value="">-- Selecionar --</option>
          <?php foreach ($students as $s): ?>
            <option value="<?= $s['id'] ?>"
              <?= isset($editing['student_id']) && $editing['student_id'] == $s['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($s['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Título *</label>
        <input type="text" name="title" required
               value="<?= htmlspecialchars($editing['title'] ?? '') ?>">
      </div>

      <div class="form-group form-group-full">
        <label>Descrição</label>
        <textarea name="description" rows="5"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Salvar</button>
        <a href="trainings.php" class="btn btn-outline">Cancelar</a>
      </div>
    </form>
  </div>

  <div class="card">
    <h3>Treinos Cadastrados</h3>
    <table class="tabela">
      <thead>
        <tr>
          <th>Aluno</th>
          <th>Título</th>
          <th>Criado em</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $stmt = $pdo->query("
          SELECT t.*, s.name AS student_name
          FROM trainings t
          JOIN students s ON s.id = t.student_id
          ORDER BY t.created_at DESC
        ");
        foreach ($stmt as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['student_name']) ?></td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
            <td>
              <a class="link" href="trainings.php?edit=<?= $row['id'] ?>">Editar</a>
              <a class="link link-danger"
                 onclick="return confirm('Excluir este treino?')"
                 href="trainings.php?delete=<?= $row['id'] ?>">Excluir</a>
            </td>
            <td>
  <a class="link" target="_blank" href="training_print.php?id=<?= $row['id'] ?>">📄 Imprimir</a> <a class="link" href="trainings.php?edit=<?= $row['id'] ?>">Editar</a>
  </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'partials/footer.php'; ?>
