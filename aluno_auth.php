<?php
function aluno_logado() {
    return isset($_SESSION['aluno_id']);
}

function aluno_requer_login() {
    if (!aluno_logado()) {
        header("Location: aluno_login.php");
        exit;
    }
}
