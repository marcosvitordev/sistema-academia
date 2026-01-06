<?php
require 'config.php';
require 'auth.php';
require_login();
require 'vendor/autoload.php';

use Dompdf\Dompdf;

$id = $_GET['id'] ?? null;

if (!$id) die("Treino não especificado.");

// Buscar treino e aluno
$stmt = $pdo->prepare("
    SELECT t.*, s.name as student_name, s.goal 
    FROM trainings t
    JOIN students s ON s.id = t.student_id
    WHERE t.id = ?
");
$stmt->execute([$id]);
$treino = $stmt->fetch();

if (!$treino) die("Treino não encontrado.");

// HTML do PDF
$html = "
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #22c55e; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; color: #020617; }
        .info { background: #f0fdf4; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .content { white-space: pre-wrap; line-height: 1.6; font-size: 14px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class='header'>
        <h1>Ficha de Treino</h1>
        <small>Academia Pro</small>
    </div>

    <div class='info'>
        <strong>Aluno:</strong> " . htmlspecialchars($treino['student_name']) . "<br>
        <strong>Treino:</strong> " . htmlspecialchars($treino['title']) . "<br>
        <strong>Data:</strong> " . date('d/m/Y', strtotime($treino['created_at'])) . "
    </div>

    <h3>Descrição dos Exercícios</h3>
    <div class='content'>" . nl2br(htmlspecialchars($treino['description'])) . "</div>

    <div class='footer'>
        Bom treino! • Gerado pelo Sistema Academia
    </div>
</body>
</html>
";

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("treino-{$treino['student_name']}.pdf", ["Attachment" => false]);