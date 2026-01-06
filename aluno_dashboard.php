<?php
require 'config.php';
require 'aluno_auth.php';

aluno_requer_login();

$aluno_id = $_SESSION['aluno_id'];

// Dados do aluno (com plano)
$stmtAluno = $pdo->prepare("
  SELECT s.*, p.name AS plan_name
  FROM students s
  LEFT JOIN plans p ON p.id = s.plan_id
  WHERE s.id = ?
  LIMIT 1
");
$stmtAluno->execute([$aluno_id]);
$dados = $stmtAluno->fetch();

if(!$dados){
  die("Aluno não encontrado.");
}

// Último pagamento
$stmtUltPag = $pdo->prepare("
  SELECT *
  FROM payments
  WHERE student_id = ?
  ORDER BY due_date DESC
  LIMIT 1
");
$stmtUltPag->execute([$aluno_id]);
$pagamentoAtual = $stmtUltPag->fetch();

// Lista pagamentos
$stmtPagamentos = $pdo->prepare("
  SELECT *
  FROM payments
  WHERE student_id = ?
  ORDER BY due_date DESC
  LIMIT 10
");
$stmtPagamentos->execute([$aluno_id]);

// Treinos
$stmtTreinos = $pdo->prepare("
  SELECT *
  FROM trainings
  WHERE student_id = ?
  ORDER BY created_at DESC
");
$stmtTreinos->execute([$aluno_id]);

// Check-ins
$stmtCheckins = $pdo->prepare("
  SELECT *
  FROM attendance
  WHERE student_id = ?
  ORDER BY checkin_time DESC
  LIMIT 10
");
$stmtCheckins->execute([$aluno_id]);

// Histórico de Peso para o Gráfico
$stmtPeso = $pdo->prepare("
  SELECT weight, DATE_FORMAT(created_at, '%d/%m') as data_av
  FROM assessments
  WHERE student_id = ?
  ORDER BY created_at ASC
");
$stmtPeso->execute([$aluno_id]);
$historico = $stmtPeso->fetchAll();

$labelsPeso = [];
$dadosPeso  = [];
foreach($historico as $h) {
  $labelsPeso[] = $h['data_av'];
  $dadosPeso[]  = (float)$h['weight'];
}

// Helpers
function badgeClass($status){
  $s = strtolower(trim((string)$status));
  // usa suas classes já existentes: badge-ativo, badge-pendente, badge-atrasado, badge-pago, badge-cancelado...
  // fallback:
  return $s ?: "pendente";
}

$nomeAluno = htmlspecialchars($dados['name'] ?? $_SESSION['aluno_nome'] ?? "Aluno");
$statusAluno = $dados['status'] ?? 'ativo';

$planoAtual = $dados['plan_name'] ? htmlspecialchars($dados['plan_name']) : "Sem plano";
$vencimento = $pagamentoAtual['due_date'] ?? null;
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Área do Aluno</title>
  <link rel="stylesheet" href="public/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    /* Ajustes extras só para a Área do Aluno (tema escuro e layout) */
    .student-wrap{
      /* max-width: 1200px; */
      margin: 0 auto;
    }

    .topbar{
      display:flex;
      align-items:flex-end;
      justify-content:space-between;
      gap:12px;
      margin-bottom: 14px;
    }

    .topbar .subtitle{
      margin-top: 6px;
      color:#9ca3af;
      font-size:.92rem;
    }

    .quick-actions{
      display:flex;
      gap:8px;
      flex-wrap:wrap;
    }

    .pill{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding:8px 10px;
      border-radius:999px;
      border:1px solid rgba(255,255,255,0.08);
      background:#0b1220;
      color:#cbd5e1;
      font-size:.86rem;
    }

    .section-title{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
      margin: 0 0 10px;
    }

    .section-title h3{
      margin:0;
    }

    .card .muted{
      color:#9ca3af;
      font-size:.9rem;
      margin: 6px 0 0;
    }

    .list-clean{
      list-style:none;
      padding:0;
      margin:0;
      display:flex;
      flex-direction:column;
      gap:10px;
    }

    .training-item{
      padding:10px;
      border:1px solid rgba(255,255,255,0.08);
      background:#0b1220;
      border-radius:12px;
    }

    .training-item strong{
      display:block;
      margin-bottom:4px;
    }

    .table-wrap{
      border:1px solid rgba(255,255,255,0.08);
      border-radius:12px;
      overflow:hidden;
      margin-top:10px;
    }

    .tabela{
      width:100%;
      border-collapse:collapse;
      font-size:.9rem;
    }

    .tabela th, .tabela td{
      padding:10px 12px;
      border-bottom:1px solid rgba(255,255,255,0.06);
      vertical-align:middle;
    }

    .tabela th{
      color:#9ca3af;
      background:#0f172a;
      text-align:left;
      position:sticky;
      top:0;
      z-index:1;
    }

    .tabela tr:hover td{
      background: rgba(255,255,255,0.03);
    }

    .chart-box{
      height: 300px;
      margin-top: 10px;
    }

    /* Melhor responsivo */
    @media (max-width: 900px){
      .topbar{ flex-direction:column; align-items:flex-start; }
      .quick-actions{ width:100%; }
      .pill{ width:fit-content; }
    }
  </style>
</head>

<body>
<div class="layout">

  <aside class="sidebar">
    <div class="brand">
      <div class="brand-logo">GYM</div>
      <div class="brand-text">
        <strong>Área do Aluno</strong>
        <small>Treinos • Pagamentos • Presenças</small>
      </div>
    </div>

    <div class="user-info">
      <div class="user-name"><?= htmlspecialchars($_SESSION['aluno_nome'] ?? "Aluno") ?></div>
      <div class="user-role">Aluno</div>
    </div>

    <nav class="menu">
      <a href="aluno_dashboard.php" class="nav-link active">Início</a>
      <a href="aluno_logout.php" class="nav-link">Sair</a>
    </nav>
  </aside>

  <main class="main">
    <div class="student-wrap">

      <header class="topbar">
        <div>
          <h1>Bem-vindo, <?= $nomeAluno ?></h1>
          <div class="subtitle">Aqui você acompanha seu plano, pagamentos, treinos e evolução.</div>
        </div>

        <div class="quick-actions">
          <div class="pill">📅 Hoje: <?= date('d/m/Y') ?></div>
          <div class="pill">🧾 Plano: <?= $planoAtual ?></div>
        </div>
      </header>

      <section class="page">

        <!-- CARDS -->
        <div class="cards">
          <div class="card">
            <h3>Plano Atual</h3>
            <p><?= $planoAtual ?></p>
            <p class="muted">Consulte a recepção para trocar/atualizar.</p>
          </div>

          <div class="card">
            <h3>Vencimento</h3>
            <p>
              <?= $vencimento ? date("d/m/Y", strtotime($vencimento)) : "-" ?>
            </p>
            <p class="muted">
              <?= $pagamentoAtual ? "Referente ao último boleto/mensalidade." : "Nenhum pagamento lançado ainda." ?>
            </p>
          </div>

          <div class="card">
            <h3>Status</h3>
            <p class="badge badge-<?= badgeClass($statusAluno) ?>">
              <?= htmlspecialchars($statusAluno) ?>
            </p>
            <p class="muted">Situação atual da matrícula.</p>
          </div>
        </div>

        <div class="grid-2">

          <!-- Pagamentos -->
          <div class="card">
            <div class="section-title">
              <h3>Últimos Pagamentos</h3>
              <span class="muted">Até 10 registros</span>
            </div>

            <div class="table-wrap">
              <table class="tabela">
                <thead>
                  <tr>
                    <th>Valor</th>
                    <th>Vencimento</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $temPag = false;
                  foreach ($stmtPagamentos as $pag):
                    $temPag = true;
                  ?>
                    <tr>
                      <td>R$ <?= number_format((float)$pag['amount'],2,',','.') ?></td>
                      <td><?= $pag['due_date'] ? date("d/m/Y", strtotime($pag['due_date'])) : "-" ?></td>
                      <td>
                        <span class="badge badge-<?= badgeClass($pag['status'] ?? '') ?>">
                          <?= htmlspecialchars($pag['status'] ?? '-') ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>

                  <?php if(!$temPag): ?>
                    <tr><td colspan="3">Nenhum pagamento encontrado.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Treinos -->
          <div class="card">
            <div class="section-title">
              <h3>Treinos</h3>
              <span class="muted">Lista completa</span>
            </div>

            <ul class="list-clean">
              <?php
              $temTreino = false;
              foreach ($stmtTreinos as $t):
                $temTreino = true;
              ?>
                <li class="training-item">
                  <strong><?= htmlspecialchars($t['title'] ?? 'Treino') ?></strong>
                  <small class="muted"><?= nl2br(htmlspecialchars($t['description'] ?? '')) ?></small>
                </li>
              <?php endforeach; ?>

              <?php if(!$temTreino): ?>
                <li class="training-item">Nenhum treino cadastrado ainda.</li>
              <?php endif; ?>
            </ul>
          </div>

        </div>

        <!-- Checkins -->
        <div class="card" style="margin-top: 16px;">
          <div class="section-title">
            <h3>Últimos Check-ins</h3>
            <span class="muted">Últimos 10</span>
          </div>

          <div class="table-wrap">
            <table class="tabela">
              <thead>
                <tr><th>Data</th></tr>
              </thead>
              <tbody>
                <?php
                $temCheckin = false;
                foreach ($stmtCheckins as $c):
                  $temCheckin = true;
                ?>
                  <tr>
                    <td><?= date("d/m/Y H:i", strtotime($c['checkin_time'])) ?></td>
                  </tr>
                <?php endforeach; ?>

                <?php if(!$temCheckin): ?>
                  <tr><td>Nenhum check-in registrado ainda.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Gráfico de peso -->
        <div class="card" style="margin-top: 16px;">
          <div class="section-title">
            <h3>Minha Evolução (Peso)</h3>
            <span class="muted">Histórico de avaliações</span>
          </div>

          <?php if(empty($dadosPeso)): ?>
            <p class="muted">Nenhuma avaliação física registrada ainda.</p>
          <?php else: ?>
            <div class="chart-box">
              <canvas id="weightChart"></canvas>
            </div>

            <script>
              Chart.defaults.color = '#e5e7eb';
              Chart.defaults.borderColor = 'rgba(255,255,255,0.10)';
              Chart.defaults.font.family = 'system-ui, -apple-system, Segoe UI, sans-serif';

              new Chart(document.getElementById('weightChart'), {
                type: 'line',
                data: {
                  labels: <?= json_encode($labelsPeso) ?>,
                  datasets: [{
                    label: 'Peso (kg)',
                    data: <?= json_encode($dadosPeso) ?>,
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34, 197, 94, 0.18)',
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3
                  }]
                },
                options: {
                  responsive: true,
                  maintainAspectRatio: false,
                  plugins: {
                    tooltip: {
                      callbacks: {
                        label: (ctx) => ` ${ctx.raw} kg`
                      }
                    },
                    legend: {
                      labels: { color: '#e5e7eb' }
                    }
                  },
                  scales: {
                    y: { grid: { color: 'rgba(255,255,255,0.08)' } },
                    x: { grid: { display: false } }
                  }
                }
              });
            </script>
          <?php endif; ?>
        </div>

      </section>
    </div>
  </main>
</div>
</body>
</html>
