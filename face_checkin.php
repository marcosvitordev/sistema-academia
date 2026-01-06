<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin','recepcao','professor']);

$resultFile = __DIR__ . "/python/result.txt";

if (!file_exists($resultFile)) {
    flash('error', 'Serviço facial não iniciado.');
    header("Location: attendance.php");
    exit;
}

$studentId = trim(file_get_contents($resultFile));

if (!$studentId || !is_numeric($studentId)) {
    flash('error', 'Nenhum rosto reconhecido.');
    header("Location: attendance.php");
    exit;
}

// limpa para evitar duplicar
file_put_contents($resultFile, "");

$stmt = $pdo->prepare("SELECT id, name, status FROM students WHERE id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'Aluno não encontrado.');
} elseif ($student['status'] !== 'ativo') {
    flash('error', "Aluno <strong>{$student['name']}</strong> está {$student['status']}.");
} else {
    $check = $pdo->prepare("
        SELECT id FROM attendance
        WHERE student_id = ?
        AND DATE(checkin_time) = CURDATE()
    ");
    $check->execute([$studentId]);

    if ($check->fetch()) {
        flash('error', "Aluno <strong>{$student['name']}</strong> já fez check-in hoje.");
    } else {
        $pdo->prepare("INSERT INTO attendance (student_id) VALUES (?)")
            ->execute([$studentId]);
        flash('success', "Check-in facial realizado: <strong>{$student['name']}</strong>");
    }
}

header("Location: attendance.php");
exit;
