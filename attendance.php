<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin','recepcao','professor']);

$pageTitle = "Presenças";
$currentPage = "attendance";

// REGISTRAR CHECK-IN MANUAL (ID / CPF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search = trim($_POST['search_term']);

    // Remove tudo que não é número (CPF sem máscara)
    $cpfNumerico = preg_replace('/\D/', '', $search);

    $stmt = $pdo->prepare("
        SELECT id, name, status 
        FROM students 
        WHERE id = ?
           OR REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = ?
    ");
    $stmt->execute([$search, $cpfNumerico]);
    $student = $stmt->fetch();

    if ($student) {
        if ($student['status'] !== 'ativo') {
            flash('error', "Aluno <strong>{$student['name']}</strong> está {$student['status']}! Regularize na secretaria.");
        } else {
            $check = $pdo->prepare("
                SELECT id 
                FROM attendance 
                WHERE student_id = ? 
                AND DATE(checkin_time) = CURDATE()
            ");
            $check->execute([$student['id']]);

            if ($check->fetch()) {
                flash('error', "Aluno <strong>{$student['name']}</strong> já fez check-in hoje.");
            } else {
                $pdo->prepare("INSERT INTO attendance (student_id) VALUES (?)")
                    ->execute([$student['id']]);
                flash('success', "Check-in realizado: <strong>{$student['name']}</strong>");
            }
        }
    } else {
        flash('error', "Aluno não encontrado com ID ou CPF: $search");
    }

    header("Location: attendance.php");
    exit;
}

include 'partials/header.php';
include 'partials/sidebar.php';
?>

<div class="page-header">
    <h2>Controle de Acesso</h2>
</div>

<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?= $msg ?></div>
<?php endif; ?>

<?php if ($err = flash('error')): ?>
    <div class="alert alert-error"><?= $err ?></div>
<?php endif; ?>

<div class="grid-2">

    <!-- REGISTRO DE ENTRADA -->
    <div class="card">
        <h3>Registrar Entrada</h3>
        <p style="margin-bottom:15px; color:#9ca3af;">
            Digite o <strong>ID</strong> ou <strong>CPF</strong> do aluno.
        </p>

        <form method="post" class="form-grid">
            <div class="form-group form-group-full">
                <input 
                    type="text" 
                    name="search_term" 
                    required 
                    placeholder="Digite aqui..." 
                    autofocus 
                    id="searchInput"
                    style="font-size:1.5rem; text-align:center;"
                >
            </div>

            <div class="form-actions">
                <button class="btn btn-primary btn-full" style="font-size:1.2rem;">
                    CONFIRMAR ENTRADA
                </button>
            </div>
        </form>

        <!-- BOTÃO DE RECONHECIMENTO FACIAL -->
        <div class="form-actions" style="margin-top:10px;">
            <a href="face_checkin.php" class="btn btn-success btn-full" style="font-size:1.2rem;">
                🎥 ENTRADA POR RECONHECIMENTO FACIAL
            </a>
        </div>
    </div>

    <!-- ÚLTIMOS CHECK-INS -->
    <div class="card">
        <h3>Últimos Check-ins</h3>

        <table class="tabela">
            <thead>
                <tr>
                    <th>Aluno</th>
                    <th>Hora</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query("
                    SELECT a.*, s.name 
                    FROM attendance a 
                    JOIN students s ON s.id = a.student_id 
                    ORDER BY a.checkin_time DESC 
                    LIMIT 10
                ");
                foreach ($stmt as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['name']) ?></td>
                        <td><?= date('H:i', strtotime($r['checkin_time'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<?php include 'partials/footer.php'; ?>

<!-- Máscara de CPF -->
<script>
document.getElementById("searchInput").addEventListener("input", function (e) {
    let v = e.target.value.replace(/\D/g, "");

    if (v.length > 3) v = v.replace(/(\d{3})(\d)/, "$1.$2");
    if (v.length > 7) v = v.replace(/(\d{3})(\d)/, "$1.$2");
    if (v.length > 11) v = v.replace(/(\d{3})(\d{1,2})$/, "$1-$2");

    e.target.value = v;
});
</script>
