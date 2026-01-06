<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin','recepcao','professor']);

$pageTitle = "Registro Facial";
$currentPage = "register_face";

include 'partials/header.php';
include 'partials/sidebar.php';
?>

<div class="page-header">
    <h2>Registro Facial do Aluno</h2>
</div>

<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?= $msg ?></div>
<?php endif; ?>

<?php if ($err = flash('error')): ?>
    <div class="alert alert-error"><?= $err ?></div>
<?php endif; ?>

<div class="card" style="max-width:500px;">
    <h3>Cadastro Facial</h3>

    <p style="color:#9ca3af; margin-bottom:15px;">
        Informe o <strong>ID do aluno</strong> e clique em iniciar.
        A câmera será aberta automaticamente.
    </p>

    <form method="post" action="start_face_register.php">
        <div class="form-group">
            <label>ID do Aluno</label>
            <input 
                type="number" 
                name="student_id" 
                required 
                placeholder="Ex: 12"
            >
        </div>

        <div class="form-actions">
            <button class="btn btn-primary btn-full">
                📷 INICIAR REGISTRO FACIAL
            </button>
        </div>
    </form>

    <div style="margin-top:15px; font-size:0.9rem; color:#9ca3af;">
        ⚠️ Mantenha o rosto visível, boa iluminação e aguarde a captura automática.
    </div>
</div>

<?php include 'partials/footer.php'; ?>
