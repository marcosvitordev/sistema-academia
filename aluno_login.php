<?php
require 'config.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $error = 'Informe e-mail e senha.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM students WHERE account_email = ?');
        $stmt->execute([$email]);
        $aluno = $stmt->fetch();

        if ($aluno && password_verify($senha, $aluno['account_password'])) {
            if ($aluno['account_status'] !== 'ativo') {
                $error = 'Seu acesso está bloqueado. Procure a recepção.';
            } else {
                $_SESSION['aluno_id'] = $aluno['id'];
                $_SESSION['aluno_nome'] = $aluno['name'];

                header('Location: aluno_dashboard.php');
                exit;
            }
        } else {
            $error = 'Login inválido.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Área do Aluno - Login</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body class="login-body">

<div class="login-container">
    <div class="login-card">
        <h1>Área do Aluno</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label>E-mail</label>
                <input type="email" name="email" required placeholder="email cadastrado">
            </div>
            <br>
            <div class="form-group">
                <label>Senha</label>
                <input type="password" name="senha" required placeholder="********">
            </div>
<br>
            <button class="btn btn-primary btn-full">Entrar</button>
        </form>

        <a class="link" href="index.php">Voltar ao sistema</a>
    </div>
</div>

</body>
</html>
