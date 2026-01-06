<?php
require 'config.php';
require 'auth.php';
require_login();
require 'vendor/autoload.php';

use Dompdf\Dompdf;

$id = $_GET['id'] ?? null;
if (!$id) die("Aluno inválido.");

// Buscar dados completos
$stmt = $pdo->prepare("SELECT s.*, p.name as plan_name, p.price FROM students s LEFT JOIN plans p ON p.id = s.plan_id WHERE s.id = ?");
$stmt->execute([$id]);
$aluno = $stmt->fetch();

if(!$aluno) die("Aluno não encontrado");

// Texto do contrato (Exemplo genérico)
$html = "
<html>
<head>
    <style>
        body { font-family: 'Helvetica', sans-serif; font-size: 12px; line-height: 1.5; text-align: justify; }
        h1 { text-align: center; font-size: 16px; text-transform: uppercase; }
        .box { border: 1px solid #000; padding: 10px; margin-bottom: 15px; }
        .assinaturas { margin-top: 50px; display: table; width: 100%; }
        .col { display: table-cell; width: 50%; text-align: center; }
        .line { border-top: 1px solid #000; width: 80%; margin: 0 auto; margin-top: 40px; }
    </style>
</head>
<body>
    <h1>Contrato de Prestação de Serviços de Academia</h1>

    <div class='box'>
        <strong>CONTRATANTE:</strong> " . mb_strtoupper($aluno['name']) . "<br>
        <strong>CPF:</strong> {$aluno['cpf']} <br>
        <strong>PLANO ESCOLHIDO:</strong> {$aluno['plan_name']} (R$ " . number_format($aluno['price'],2,',','.') . " mensais)
    </div>

    <p><strong>CLÁUSULA 1ª:</strong> A ACADEMIA PRO compromete-se a prestar serviços de atividade física nas suas dependências.</p>
    
    <p><strong>CLÁUSULA 2ª:</strong> O ALUNO deve respeitar as normas de conduta, utilizar toalha e guardar os pesos após o uso.</p>

    <p><strong>CLÁUSULA 3ª:</strong> O pagamento deve ser efetuado até a data de vencimento escolhida ({$aluno['due_date']}), sujeito a multa de 2% em caso de atraso.</p>

    <p><strong>CLÁUSULA 4ª:</strong> Em caso de desistência, o aluno deve comunicar a recepção com 30 dias de antecedência.</p>

    <br><br>
    <p style='text-align:center'>Local e Data: ______________________, " . date('d/m/Y') . "</p>

    <div class='assinaturas'>
        <div class='col'>
            <div class='line'></div>
            <strong>ACADEMIA PRO</strong><br>CNPJ: 00.000.000/0001-00
        </div>
        <div class='col'>
            <div class='line'></div>
            <strong>" . mb_strtoupper($aluno['name']) . "</strong><br>Aluno(a)
        </div>
    </div>
</body>
</html>
";

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Contrato-{$aluno['name']}.pdf", ["Attachment" => false]);