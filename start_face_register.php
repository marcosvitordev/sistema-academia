<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin','recepcao','professor']);

$studentId = trim($_POST['student_id'] ?? '');

if (!$studentId || !is_numeric($studentId)) {
    flash('error', 'ID do aluno inválido.');
    header("Location: register_face.php");
    exit;
}

// confirma se aluno existe
$stmt = $pdo->prepare("SELECT id, name FROM students WHERE id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'Aluno não encontrado.');
    header("Location: register_face.php");
    exit;
}

// escreve pedido para o Python
file_put_contents(__DIR__ . "/python/register_request.txt", $studentId);

flash('success', "Registro facial iniciado para <strong>{$student['name']}</strong>. Olhe para a câmera.");
header("Location: register_face.php");
exit;
