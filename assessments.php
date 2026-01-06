<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin', 'professor']); // Recepção não faz avaliação

$pageTitle = "Avaliações Físicas";
$currentPage = "assessments";

// Listar alunos para o select
$students = $pdo->query("SELECT id, name FROM students ORDER BY name")->fetchAll();

// SALVAR AVALIAÇÃO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'];
    $weight     = $_POST['weight'];
    $height     = $_POST['height'];
    $fat        = $_POST['fat_percentage'] ?: null;
    $notes      = $_POST['notes'];

    if ($student_id && $weight && $height) {
        $stmt = $pdo->prepare("INSERT INTO assessments (student_id, weight, height, fat_percentage, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$student_id, $weight, $height, $fat, $notes]);
        flash('success', 'Avaliação registrada!');
    } else {
        flash('error', 'Preencha os campos obrigatórios.');
    }
    header("Location: assessments.php");
    exit;
}

// DELETAR
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM assessments WHERE id=?")->execute([$_GET['delete']]);
    flash('success', 'Avaliação removida.');
    header("Location: assessments.php");
    exit;
}

include 'partials/header.php';
include 'partials/sidebar.php';

$msg = flash('success');
$err = flash('error');
?>

<div class="page-header">
    <h2>Avaliação Física e Bioimpedância</h2>
</div>

<?php if($msg): ?><div class="alert alert-success"><?=$msg?></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-error"><?=$err?></div><?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h3>Nova Avaliação</h3>
        <form method="post" class="form-grid">
            <div class="form-group form-group-full">
                <label>Aluno *</label>
                <select name="student_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?=$s['id']?>"><?=$s['name']?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Peso (kg) *</label>
                <input type="number" step="0.01" name="weight" required placeholder="Ex: 80.5">
            </div>

            <div class="form-group">
                <label>Altura (m) *</label>
                <input type="number" step="0.01" name="height" required placeholder="Ex: 1.75">
            </div>

            <div class="form-group">
                <label>% Gordura</label>
                <input type="number" step="0.01" name="fat_percentage" placeholder="Opcional">
            </div>

            <div class="form-group form-group-full">
                <label>Observações</label>
                <textarea name="notes" rows="3" placeholder="Medidas de braço, perna, objetivos..."></textarea>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary">Salvar Avaliação</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>Histórico Recente</h3>
        <table class="tabela">
            <thead>
                <tr>
                    <th>Aluno</th>
                    <th>IMC</th>
                    <th>Data</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $stmt = $pdo->query("
                    SELECT a.*, s.name as student_name 
                    FROM assessments a 
                    JOIN students s ON s.id = a.student_id 
                    ORDER BY a.created_at DESC LIMIT 10
                ");
                foreach($stmt as $row):
                    // Cálculo simples de IMC
                    $imc = $row['weight'] / ($row['height'] * $row['height']);
                    $imcFormatado = number_format($imc, 2);
                ?>
                <tr>
                    <td>
                        <strong><?=htmlspecialchars($row['student_name'])?></strong><br>
                        <small><?=$row['weight']?>kg / <?=$row['height']?>m</small>
                    </td>
                    <td>
                        <span class="badge badge-ativo">IMC: <?=$imcFormatado?></span>
                    </td>
                    <td><?=date('d/m/Y', strtotime($row['created_at']))?></td>
                    <td>
                        <a href="assessments.php?delete=<?=$row['id']?>" class="link link-danger" onclick="return confirm('Apagar?')">X</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'partials/footer.php'; ?>