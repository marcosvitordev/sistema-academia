<?php
require 'config.php';
require 'auth.php';
require_login();
require_role(['admin', 'professor']);

$pageTitle = "Relatório de Retenção";
$currentPage = "reports";

// Lógica: Alunos ATIVOS que não têm check-in nos últimos 10 dias
// Ou que nunca treinaram
$diasLimite = 10;

$sql = "
    SELECT s.id, s.name, s.phone, s.status, MAX(a.checkin_time) as ultimo_treino
    FROM students s
    LEFT JOIN attendance a ON s.id = a.student_id
    WHERE s.status = 'ativo'
    GROUP BY s.id
    HAVING ultimo_treino < DATE_SUB(NOW(), INTERVAL $diasLimite DAY) 
       OR ultimo_treino IS NULL
    ORDER BY ultimo_treino ASC
";

$alunosEmRisco = $pdo->query($sql)->fetchAll();

include 'partials/header.php';
include 'partials/sidebar.php';
?>

<div class="page-header">
    <h2>Alunos Ausentes (Risco de Evasão)</h2>
    <p>Alunos ativos que não frequentam a academia há mais de <?= $diasLimite ?> dias.</p>
</div>

<div class="card">
    <table class="tabela">
        <thead>
            <tr>
                <th>Aluno</th>
                <th>Último Treino</th>
                <th>Dias Ausente</th>
                <th>Ação</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($alunosEmRisco as $aluno): 
                $dataUltimo = $aluno['ultimo_treino'] ? date('d/m/Y', strtotime($aluno['ultimo_treino'])) : 'Nunca treinou';
                
                // Calculando dias exatos
                $dias = 'Muitos';
                if($aluno['ultimo_treino']) {
                    $d1 = new DateTime($aluno['ultimo_treino']);
                    $d2 = new DateTime();
                    $diff = $d2->diff($d1);
                    $dias = $diff->days;
                }

                // Link do WhatsApp específico para recuperação
                $zapRaw = preg_replace('/[^0-9]/', '', $aluno['phone']);
                $msg = "Oi {$aluno['name']}! Sentimos sua falta nos treinos. Bora voltar hoje?";
                $linkZap = "https://wa.me/55{$zapRaw}?text=" . urlencode($msg);
            ?>
            <tr>
                <td><?= htmlspecialchars($aluno['name']) ?></td>
                <td><?= $dataUltimo ?></td>
                <td><span class="badge badge-cancelado"><?= $dias ?> dias</span></td>
                <td>
                    <?php if(strlen($zapRaw) >= 10): ?>
                        <a href="<?= $linkZap ?>" target="_blank" class="btn btn-small btn-primary">
                            Chamar no WhatsApp
                        </a>
                    <?php else: ?>
                        Sem telefone
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            
            <?php if(empty($alunosEmRisco)): ?>
                <tr><td colspan="4" style="text-align: center;">Parabéns! Todos os alunos estão frequentando. 🏋️‍♂️</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'partials/footer.php'; ?>