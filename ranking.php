<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin', 'professor', 'recepcao']);

$pageTitle = "Ranking de Alunos";
$currentPage = "ranking";

// Pegar mês atual
$mesAtual = date('m');
$anoAtual = date('Y');

// Query poderosa: Conta check-ins do mês atual e ordena
$sql = "
    SELECT s.name, s.photo, COUNT(a.id) as total_treinos
    FROM attendance a
    JOIN students s ON s.id = a.student_id
    WHERE MONTH(a.checkin_time) = ? AND YEAR(a.checkin_time) = ?
    GROUP BY s.id
    ORDER BY total_treinos DESC
    LIMIT 20
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$mesAtual, $anoAtual]);
$ranking = $stmt->fetchAll();

include 'partials/header.php';
include 'partials/sidebar.php';
?>

<div class="page-header">
    <h2>🏆 Alunos Mais Assíduos (<?= date('m/Y') ?>)</h2>
    <p>Quem está focado no projeto verão?</p>
</div>

<div class="card">
    <table class="tabela">
        <thead>
            <tr>
                <th width="50">#</th>
                <th>Aluno</th>
                <th>Frequência</th>
                <th>Nível</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $pos = 1;
            foreach ($ranking as $r): 
                // Definir medalhas
                $medalha = "";
                if($pos == 1) $medalha = "🥇";
                elseif($pos == 2) $medalha = "🥈";
                elseif($pos == 3) $medalha = "🥉";
            ?>
            <tr>
                <td style="font-size: 1.5rem; font-weight:bold;"><?= $medalha ?: $pos."º" ?></td>
                <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <?php if($r['photo']): ?>
                            <img src="<?=$r['photo']?>" style="width:40px; height:40px; border-radius:50%; object-fit:cover;">
                        <?php else: ?>
                            <div style="width:40px; height:40px; background:#333; border-radius:50%; display:flex; align-items:center; justify-content:center;">👤</div>
                        <?php endif; ?>
                        <strong><?= htmlspecialchars($r['name']) ?></strong>
                    </div>
                </td>
                <td>
                    <span class="badge badge-ativo" style="font-size:1rem;">
                        <?= $r['total_treinos'] ?> treinos
                    </span>
                </td>
                <td>
                    <?php 
                    if($r['total_treinos'] >= 20) echo "<span style='color:#eab308'>🔥 Beast Mode</span>";
                    elseif($r['total_treinos'] >= 12) echo "<span style='color:#22c55e'>💪 Focado</span>";
                    else echo "<span style='color:#9ca3af'>🏃 Iniciante</span>";
                    ?>
                </td>
            </tr>
            <?php $pos++; endforeach; ?>
            
            <?php if(empty($ranking)): ?>
                <tr><td colspan="4">Nenhum treino registrado este mês ainda.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'partials/footer.php'; ?>