<?php
// index.php (login)
require 'config.php';
require 'auth.php';

if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Informe e-mail e senha.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['role'];

            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Login inválido.";
        }
    }
}

$pageTitle = "Login - Sistema de Academia";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="public/css/style.css">
</head>
<body class="login-body">
  <div class="login-container">
    <div class="login-card">
      <h1>Sistema de Academia</h1>
      <p>Acesse com seu usuário</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="form-group">
          <label for="email">E-mail</label>
          <input type="email" id="email" name="email" required placeholder="admin@academia.com" />
        </div>
<br>
        <div class="form-group">
          <label for="password">Senha</label>
          <input type="password" id="password" name="password" required placeholder="admin123" />
        </div>
<br>
        <button type="submit" class="btn btn-primary btn-full">Entrar</button>
      </form>

      <small class="login-hint">
        Usuário padrão: admin@academia.com / admin123
      </small>
    </div>
  </div>
</body>
</html>
