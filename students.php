<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin', 'recepcao']);

$pageTitle   = "Alunos";
$currentPage = "students";

// ========= CARREGAR PLANOS =========
$plans = $pdo->query("SELECT * FROM plans WHERE status='ativo' ORDER BY name")->fetchAll();

// ========= SALVAR (INSERT/UPDATE) =========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id         = $_POST['id'] ?? '';
    $name       = trim($_POST['name']);
    $cpf        = trim($_POST['cpf']);
    $phone      = trim($_POST['phone']);
    $email      = trim($_POST['email']);
    $plan_id    = $_POST['plan_id'] ?: null;
    $start_date = $_POST['start_date'] ?: null;
    $due_date   = $_POST['due_date'] ?: null;
    $status     = $_POST['status'] ?? 'pendente';

    // LOGIN DO ALUNO
    $account_email  = $_POST['account_email'] ?: null;
    $account_status = $_POST['account_status'] ?? 'ativo';

    // Senha → apenas se enviada
    if (!empty($_POST['account_password'])) {
        $account_password = password_hash($_POST['account_password'], PASSWORD_BCRYPT);
    } else {
        $account_password = null;
    }

    if ($name === '' || $cpf === '') {
        flash('students_error', 'Nome e CPF são obrigatórios.');
        header("Location: students.php");
        exit;
    }

    // Upload da foto
    $photoPath = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $newName = uniqid() . "." . $ext;
        $dest = "uploads/students/" . $newName;

        if (!is_dir("uploads/students")) {
            mkdir("uploads/students", 0777, true);
        }

        if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
            $photoPath = $dest;
        }
    }

    // ========= UPDATE =========
    if ($id) {

        // Buscar senha antiga caso não tenha sido alterada
        if ($account_password === null) {
            $old = $pdo->prepare("SELECT account_password FROM students WHERE id=?");
            $old->execute([$id]);
            $account_password = $old->fetchColumn();
        }

        // Buscar foto antiga caso não envie nova
        $oldPhoto = $pdo->prepare("SELECT photo FROM students WHERE id=?");
        $oldPhoto->execute([$id]);
        $oldPhoto = $oldPhoto->fetchColumn();

        if (!$photoPath) {
            $photoPath = $oldPhoto;
        }

        $stmt = $pdo->prepare("
            UPDATE students SET
            name=?, cpf=?, phone=?, email=?, plan_id=?, start_date=?, due_date=?, status=?,
            account_email=?, account_password=?, account_status=?, photo=?
            WHERE id=?
        ");

        try {
            $stmt->execute([
                $name, $cpf, $phone, $email, $plan_id, $start_date, $due_date, $status,
                $account_email, $account_password, $account_status, $photoPath, $id
            ]);

            flash('students_success', 'Aluno atualizado com sucesso.');

        } catch (PDOException $e) {
            flash('students_error', 'Erro: CPF ou e-mail já cadastrado.');
        }

    } else {

        // Auto calcular vencimento mensal
        if ($start_date && !$due_date) {
            $d = new DateTime($start_date);
            $d->modify("+1 month");
            $due_date = $d->format("Y-m-d");
        }

        $stmt = $pdo->prepare("
            INSERT INTO students 
            (name, cpf, phone, email, plan_id, start_date, due_date, status,
            account_email, account_password, account_status, photo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        try {
            $stmt->execute([
                $name, $cpf, $phone, $email, $plan_id, $start_date, $due_date, $status,
                $account_email, $account_password, $account_status, $photoPath
            ]);

            flash('students_success', 'Aluno cadastrado com sucesso.');

        } catch (PDOException $e) {
            flash('students_error', 'Erro: CPF ou e-mail já cadastrado.');
        }
    }

    header("Location: students.php");
    exit;
}

// ========= DELETAR =========
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $pdo->prepare("DELETE FROM students WHERE id=?")->execute([$id]);
    flash('students_success', 'Aluno removido.');
    header("Location: students.php");
    exit;
}

// ========= EDITAR =========
$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editing = $stmt->fetch();
}

include 'partials/header.php';
include 'partials/sidebar.php';

$success = flash('students_success');
$error   = flash('students_error');
?>

<!-- SCRIPT PARA VENCIMENTO AUTOMÁTICO -->
<script>
function atualizarVencimentoMensal() {
    const inicio = document.querySelector('input[name="start_date"]');
    const venc = document.querySelector('input[name="due_date"]');

    if (!inicio.value) return;

    const d = new Date(inicio.value + "T00:00:00");
    d.setMonth(d.getMonth() + 1);

    venc.value = d.toISOString().split("T")[0];
}
</script>

<div class="page-header">
  <h2>Alunos</h2>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

<div class="grid-2">

<!-- ========= FORMULÁRIO ========= -->

<div class="card">
  <h3><?= $editing ? 'Editar Aluno' : 'Novo Aluno' ?></h3>

  <form method="post" enctype="multipart/form-data" class="form-grid">

    <input type="hidden" name="id" value="<?= $editing['id'] ?? '' ?>">

    <div class="form-group">
      <label>Nome *</label>
      <input type="text" name="name" required value="<?= $editing['name'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>CPF *</label>
      <input type="text" name="cpf" required value="<?= $editing['cpf'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>Telefone</label>
      <input type="text" name="phone" value="<?= $editing['phone'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>E-mail</label>
      <input type="email" name="email" value="<?= $editing['email'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>Plano (Mensal)</label>
      <select name="plan_id" onchange="atualizarVencimentoMensal()">
        <option value="">Selecione um plano</option>
        <?php foreach ($plans as $p): ?>
          <option value="<?= $p['id'] ?>"
            <?= ($editing['plan_id'] ?? '') == $p['id'] ? 'selected':'' ?>>
            <?= $p['name'] ?> — Mensal
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>Data de Início</label>
      <input type="date" name="start_date"
             onchange="atualizarVencimentoMensal()"
             value="<?= $editing['start_date'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>Vencimento</label>
      <input type="date" name="due_date" value="<?= $editing['due_date'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>Status *</label>
      <?php $s = $editing['status'] ?? 'pendente'; ?>
      <select name="status">
        <option value="pendente" <?= $s=='pendente'?'selected':'' ?>>Pendente</option>
        <option value="ativo" <?= $s=='ativo'?'selected':'' ?>>Ativo</option>
        <option value="atrasado" <?= $s=='atrasado'?'selected':'' ?>>Atrasado</option>
        <option value="inativo" <?= $s=='inativo'?'selected':'' ?>>Inativo</option>
      </select>
    </div>

    <div class="form-group form-group-full">
      <label>Foto do Aluno</label>
      <?php if(!empty($editing['photo'])): ?>
          <img src="<?= $editing['photo'] ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 50%; display:block; margin-bottom:10px;">
      <?php endif; ?>
      <input type="file" name="photo" accept="image/*">
    </div>

    <div class="form-group form-group-full">
      <strong>Login de Acesso do Aluno</strong>
    </div>

    <div class="form-group">
      <label>E-mail do aluno</label>
      <input type="email" name="account_email" value="<?= $editing['account_email'] ?? '' ?>">
    </div>

    <div class="form-group">
      <label>Senha (deixe vazio para não alterar)</label>
      <input type="password" name="account_password">
    </div>

    <div class="form-group">
      <label>Status do acesso</label>
      <?php $ac = $editing['account_status'] ?? 'ativo'; ?>
      <select name="account_status">
        <option value="ativo" <?= $ac=='ativo'?'selected':'' ?>>Ativo</option>
        <option value="bloqueado" <?= $ac=='bloqueado'?'selected':'' ?>>Bloqueado</option>
      </select>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary">Salvar</button>
      <a href="students.php" class="btn btn-outline">Cancelar</a>
    </div>

  </form>
</div>

<!-- ========= LISTA DE ALUNOS ========= -->

<div class="card">
  <h3>Lista de Alunos</h3>

  <table class="tabela">
    <thead>
      <tr>
        <th>Foto</th>
        <th>Nome</th>
        <th>CPF</th>
        <th>Plano</th>
        <th>Vencimento</th>
        <th>Status</th>
        <th>Acesso</th>
        <th>Ações</th>
      </tr>
    </thead>

    <tbody>
      <?php
      $list = $pdo->query("
        SELECT s.*, p.name AS plan_name
        FROM students s
        LEFT JOIN plans p ON p.id = s.plan_id
        ORDER BY s.id DESC
      ");

      foreach ($list as $row):
      ?>
      <tr>
        <td>
          <?php if($row['photo']): ?>
              <img src="<?=$row['photo']?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
          <?php else: ?>
              <div style="width:40px; height:40px; background:#333; border-radius:50%; display:flex; align-items:center; justify-content:center;">📷</div>
          <?php endif; ?>
        </td>

        <td><?= $row['name'] ?></td>
        <td><?= $row['cpf'] ?></td>
        <td><?= $row['plan_name'] ?? '—' ?></td>

        <td>
          <?= $row['due_date'] ? date('d/m/Y', strtotime($row['due_date'])) : '—' ?>
        </td>

        <td>
          <span class="badge badge-<?= $row['status'] ?>">
            <?= $row['status'] ?>
          </span>
        </td>

        <td>
          <span class="badge badge-<?= $row['account_status'] ?>">
            <?= $row['account_status'] ?>
          </span>
        </td>

        <td>
          <a class="link" href="students.php?edit=<?= $row['id'] ?>">Editar</a>
          <a class="link link-danger"
             onclick="return(confirm('Excluir este aluno?'))"
             href="students.php?delete=<?= $row['id'] ?>">Excluir</a>
             <a class="link" target="_blank" href="contract_print.php?id=<?= $row['id'] ?>">Contrato</a>
        </td>
      </tr>

      <?php endforeach; ?>
    </tbody>

  </table>

</div>

</div>

<?php include 'partials/footer.php'; ?>
