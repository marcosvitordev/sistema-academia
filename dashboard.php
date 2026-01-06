<?php
require 'config.php';
require 'auth.php';
require_login();

$pageTitle = 'Dashboard da Academia';
$currentPage = 'dashboard';

// ----------- MÉTRICAS PRINCIPAIS -----------
$totalStudents = $pdo->query("SELECT COUNT(*) FROM students WHERE status='ativo'")->fetchColumn();
$totalPendentes = $pdo->query("SELECT COUNT(*) FROM students WHERE status='pendente' OR status='atrasado'")->fetchColumn();
$receitaMes = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='pago' AND MONTH(paid_date)=MONTH(CURRENT_DATE())")->fetchColumn();
$totalPresencasMes = $pdo->query('SELECT COUNT(*) FROM attendance WHERE MONTH(checkin_time)=MONTH(CURRENT_DATE())')->fetchColumn();

// ----------- GRÁFICO: Receita últimos 6 meses -----------
$sqlChart = "
    SELECT DATE_FORMAT(paid_date, '%Y-%m') AS mes, SUM(amount) AS total
    FROM payments 
    WHERE status='pago'
    AND paid_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY mes
    ORDER BY mes ASC
";
$chartData = $pdo->query($sqlChart)->fetchAll();

$labels = [];
$values = [];
foreach ($chartData as $d) {
  $labels[] = date('m/Y', strtotime($d['mes'] . '-01'));
  $values[] = (float) $d['total'];
}

// ----------- GRÁFICO: Distribuição alunos por status -----------
$statusData = $pdo->query('
    SELECT status, COUNT(*) AS total
    FROM students
    GROUP BY status
')->fetchAll();

$pieLabels = array_column($statusData, 'status');
$pieValues = array_column($statusData, 'total');

// ----------- GRÁFICO: Presenças últimos 7 dias -----------
$presData = $pdo->query('
    SELECT DATE(checkin_time) AS dia, COUNT(*) AS total
    FROM attendance
    WHERE checkin_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY dia
    ORDER BY dia
')->fetchAll();

$daysLabels = [];
$daysValues = [];
foreach ($presData as $p) {
  $daysLabels[] = date('d/m', strtotime($p['dia']));
  $daysValues[] = (int) $p['total'];
}

include 'partials/header.php';
include 'partials/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* ====== DASHBOARD (DARK / CLEAN) ====== */
.dashboard-wrap{
  /* max-width: 1200px; */
  margin: 0 auto;
  padding: 8px 2px 40px;
}

.dashboard-header{
  display:flex;
  align-items:flex-end;
  justify-content:space-between;
  gap:12px;
  margin-bottom:14px;
}
.dashboard-header h2{
  font-size:1.4rem;
  line-height:1.2;
  margin:0;
  color:#e5e7eb;
}
.dashboard-header p{
  margin:6px 0 0;
  color:#9ca3af;
  font-size:.9rem;
}
.dashboard-actions{
  display:flex;
  gap:8px;
  flex-wrap:wrap;
}
.dashboard-actions .chip{
  display:inline-flex;
  align-items:center;
  gap:8px;
  border:1px solid rgba(255,255,255,0.08);
  background:#0b1220;
  padding:8px 10px;
  border-radius:999px;
  font-size:.85rem;
  color:#cbd5e1;
  box-shadow: 0 12px 30px rgba(0,0,0,0.35);
}

/* ====== KPIs ====== */
.kpi-grid{
  display:grid;
  grid-template-columns: repeat(4, 1fr);
  gap:14px;
  margin: 14px 0 18px;
}
.kpi{
  background:#0b1220;
  border:1px solid rgba(255,255,255,0.08);
  border-radius:16px;
  padding:14px;
  box-shadow: 0 12px 35px rgba(0,0,0,0.35);
  position:relative;
  overflow:hidden;
}
.kpi::before{
  content:"";
  position:absolute;
  inset:0 auto 0 0;
  width:6px;
  background: var(--accent, #38bdf8);
}
.kpi-top{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:10px;
}
.kpi-title{
  margin:0;
  font-size:.92rem;
  color:#9ca3af;
}
.kpi-icon{
  width:40px;
  height:40px;
  border-radius:14px;
  display:flex;
  align-items:center;
  justify-content:center;
  background: rgba(255,255,255,0.04);
  border:1px solid rgba(255,255,255,0.08);
  color: var(--accent, #38bdf8);
  font-size:18px;
}
.kpi-value{
  font-size:1.65rem;
  font-weight:800;
  margin:10px 0 2px;
  color:#e5e7eb;
}
.kpi-sub{
  font-size:.85rem;
  color:#9ca3af;
  margin:0;
}
.kpi-sub strong{ color:#e5e7eb; }

/* ====== Panels ====== */
.panel{
  background:#0b1220;
  border:1px solid rgba(255,255,255,0.08);
  border-radius:16px;
  padding:16px;
  box-shadow: 0 12px 35px rgba(0,0,0,0.35);
}
.panel h3{
  margin:0 0 10px;
  font-size:1rem;
  color:#e5e7eb;
  display:flex;
  align-items:center;
  gap:8px;
}
.panel .hint{
  margin:0 0 12px;
  color:#9ca3af;
  font-size:.9rem;
}

/* ====== Grids ====== */
.grid-3{
  display:grid;
  grid-template-columns: repeat(3, 1fr);
  gap:14px;
}
.grid-2{
  display:grid;
  grid-template-columns: 1.25fr 1fr;
  gap:14px;
}
.mt-14{ margin-top:14px; }
.mt-18{ margin-top:18px; }
.mt-24{ margin-top:24px; }

/* ====== Charts ====== */
.chart-box{ height: 240px; }
.chart-box.medium{ height: 300px; }

/* ====== Tables ====== */
.table-wrap{
  border:1px solid rgba(255,255,255,0.08);
  border-radius:14px;
  overflow:hidden;
  background:#0b1220;
}
.student-table{
  width:100%;
  border-collapse:collapse;
  font-size:.9rem;
}
.student-table th,
.student-table td{
  padding:10px 12px;
  border-bottom:1px solid rgba(255,255,255,0.06);
  vertical-align:middle;
}
.student-table th{
  text-align:left;
  color:#9ca3af;
  font-weight:700;
  background:#0f172a;
  position:sticky;
  top:0;
  z-index:1;
}
.student-table tr:hover td{
  background: rgba(255,255,255,0.03);
}
.student-table td{
  color:#e5e7eb;
}
.student-table td strong{
  color:#e5e7eb;
}

/* Status pill */
.status-pill{
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:4px 10px;
  border-radius:999px;
  font-size:.82rem;
  border:1px solid rgba(255,255,255,0.10);
  background: rgba(255,255,255,0.04);
  color:#cbd5e1;
}
.status-pill.ativo{
  background: rgba(34,197,94,0.15);
  border-color: rgba(34,197,94,0.35);
  color:#bbf7d0;
}
.status-pill.pendente{
  background: rgba(245,158,11,0.15);
  border-color: rgba(245,158,11,0.35);
  color:#fde68a;
}
.status-pill.atrasado{
  background: rgba(239,68,68,0.15);
  border-color: rgba(239,68,68,0.35);
  color:#fecaca;
}

/* Small text */
.muted{
  color:#9ca3af;
  font-size:.88rem;
}

/* Responsive */
@media (max-width: 1100px){
  .kpi-grid{ grid-template-columns: repeat(2, 1fr); }
  .grid-3{ grid-template-columns: 1fr; }
  .grid-2{ grid-template-columns: 1fr; }
}
@media (max-width: 520px){
  .dashboard-header{ align-items:flex-start; flex-direction:column; }
  .kpi-grid{ grid-template-columns: 1fr; }
  .panel{ padding:14px; }
  .student-table th, .student-table td{ padding:10px; }
}

</style>

<div class="dashboard-wrap">

  <!-- HEADER -->
  <div class="dashboard-header">
    <div>
      <h2>Dashboard</h2>
      <p>Visão geral do mês: alunos, pendências, receita e presença.</p>
    </div>
    <div class="dashboard-actions">
      <div class="chip">📅 <?= date('d/m/Y') ?></div>
      <div class="chip">⏱️ Atualizado agora</div>
    </div>
  </div>

  <!-- KPIs -->
  <div class="kpi-grid">
    <div class="kpi" style="--accent:#22c55e;">
      <div class="kpi-top">
        <h4 class="kpi-title">Alunos Ativos</h4>
        <div class="kpi-icon">👥</div>
      </div>
      <div class="kpi-value"><?= (int) $totalStudents ?></div>
      <p class="kpi-sub">Matrículas com status <strong>ativo</strong></p>
    </div>

    <div class="kpi" style="--accent:#f59e0b;">
      <div class="kpi-top">
        <h4 class="kpi-title">Pendências</h4>
        <div class="kpi-icon">⚠️</div>
      </div>
      <div class="kpi-value"><?= (int) $totalPendentes ?></div>
      <p class="kpi-sub">Pendente ou atrasado</p>
    </div>

    <div class="kpi" style="--accent:#38bdf8;">
      <div class="kpi-top">
        <h4 class="kpi-title">Faturamento do Mês</h4>
        <div class="kpi-icon">💰</div>
      </div>
      <div class="kpi-value">R$ <?= number_format((float) $receitaMes, 2, ',', '.') ?></div>
      <p class="kpi-sub">Pagamentos com status <strong>pago</strong></p>
    </div>

    <div class="kpi" style="--accent:#8b5cf6;">
      <div class="kpi-top">
        <h4 class="kpi-title">Presenças no Mês</h4>
        <div class="kpi-icon">✅</div>
      </div>
      <div class="kpi-value"><?= (int) $totalPresencasMes ?></div>
      <p class="kpi-sub">Check-ins registrados</p>
    </div>
  </div>

  <!-- GRÁFICOS (3) -->
  <div class="grid-3">
    <div class="panel">
      <h3>📈 Receita (6 meses)</h3>
      <div class="chart-box">
        <canvas id="chartReceita"></canvas>
      </div>
      <p class="muted" style="margin-top:10px;">Total por mês de pagamentos confirmados.</p>
    </div>

    <div class="panel">
      <h3>🎯 Status dos alunos</h3>
      <div class="chart-box">
        <canvas id="chartStatus"></canvas>
      </div>
      <p class="muted" style="margin-top:10px;">Distribuição atual por status.</p>
    </div>

    <div class="panel">
      <h3>🏃 Presenças (7 dias)</h3>
      <div class="chart-box">
        <canvas id="chartPresencas"></canvas>
      </div>
      <p class="muted" style="margin-top:10px;">Volume diário de check-ins.</p>
    </div>
  </div>

  <!-- RADAR -->
  <div class="panel mt-14">
    <h3>🧭 Indicadores gerais</h3>
    <div class="chart-box medium">
      <canvas id="chartRadar"></canvas>
    </div>
  </div>

  <!-- =================== INFORMAÇÕES DE ALUNOS =================== -->
  <div class="panel mt-18">
    <h3>📚 Informações dos alunos</h3>
    <p class="hint">Planos, inadimplência, presença e cadastros.</p>

    <?php
    $studentsTotal = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
    $studentsComPlano = (int) $pdo->query('SELECT COUNT(*) FROM students WHERE plan_id IS NOT NULL')->fetchColumn();
    $studentsSemPlano = $studentsTotal - $studentsComPlano;

    // se suas colunas forem diferentes, troque aqui:
    $studentsComTelefone = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE phone IS NOT NULL AND TRIM(phone) <> ''")->fetchColumn();
    $studentsComEmail = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE email IS NOT NULL AND TRIM(email) <> ''")->fetchColumn();

    $cadastroOkPct = $studentsTotal > 0
      ? round((($studentsComTelefone + $studentsComEmail) / ($studentsTotal * 2)) * 100)
      : 0;

    $inadimplentes = $pdo->query("
        SELECT 
          s.id,
          s.name,
          s.status,
          p.name AS plano,
          (SELECT MAX(pa.paid_date) 
             FROM payments pa 
            WHERE pa.student_id = s.id AND pa.status = 'pago'
          ) AS ultimo_pagamento
        FROM students s
        LEFT JOIN plans p ON p.id = s.plan_id
        WHERE s.status IN ('pendente','atrasado')
        ORDER BY s.status DESC, s.name ASC
        LIMIT 8
    ")->fetchAll();

    $assiduos = $pdo->query('
        SELECT 
          s.id,
          s.name,
          p.name AS plano,
          COUNT(a.id) AS presencas_mes
        FROM attendance a
        INNER JOIN students s ON s.id = a.student_id
        LEFT JOIN plans p ON p.id = s.plan_id
        WHERE MONTH(a.checkin_time) = MONTH(CURRENT_DATE())
          AND YEAR(a.checkin_time) = YEAR(CURRENT_DATE())
        GROUP BY s.id
        ORDER BY presencas_mes DESC
        LIMIT 5
    ')->fetchAll();

    $semPresencaMes = $pdo->query("
        SELECT 
          s.id,
          s.name,
          p.name AS plano
        FROM students s
        LEFT JOIN plans p ON p.id = s.plan_id
        LEFT JOIN attendance a 
          ON a.student_id = s.id
         AND MONTH(a.checkin_time) = MONTH(CURRENT_DATE())
         AND YEAR(a.checkin_time) = YEAR(CURRENT_DATE())
        WHERE s.status = 'ativo'
        GROUP BY s.id
        HAVING COUNT(a.id) = 0
        ORDER BY s.name ASC
        LIMIT 5
    ")->fetchAll();

    $planStats = $pdo->query("
        SELECT COALESCE(p.name, 'Sem plano') AS plano, COUNT(s.id) AS total
        FROM students s
        LEFT JOIN plans p ON p.id = s.plan_id
        GROUP BY plano
        ORDER BY total DESC
    ")->fetchAll();

    $antigos = $pdo->query('
        SELECT name, start_date, DATEDIFF(CURDATE(), start_date) AS dias
        FROM students
        WHERE start_date IS NOT NULL
        ORDER BY dias DESC
        LIMIT 5
    ')->fetchAll();

    $novos = $pdo->query('
        SELECT name, start_date
        FROM students
        WHERE start_date IS NOT NULL
          AND MONTH(start_date) = MONTH(CURDATE())
          AND YEAR(start_date) = YEAR(CURDATE())
        ORDER BY start_date DESC
        LIMIT 5
    ')->fetchAll();
    ?>

    <!-- KPIs internos -->
    <div class="kpi-grid" style="margin-top:6px;">
      <div class="kpi" style="--accent:#0ea5e9;">
        <div class="kpi-top">
          <h4 class="kpi-title">Total cadastrados</h4>
          <div class="kpi-icon">🧾</div>
        </div>
        <div class="kpi-value"><?= $studentsTotal ?></div>
        <p class="kpi-sub">Base completa</p>
      </div>

      <div class="kpi" style="--accent:#22c55e;">
        <div class="kpi-top">
          <h4 class="kpi-title">Com plano</h4>
          <div class="kpi-icon">📝</div>
        </div>
        <div class="kpi-value"><?= $studentsComPlano ?></div>
        <p class="kpi-sub">Sem plano: <strong><?= $studentsSemPlano ?></strong></p>
      </div>

      <div class="kpi" style="--accent:#f59e0b;">
        <div class="kpi-top">
          <h4 class="kpi-title">Com telefone</h4>
          <div class="kpi-icon">📞</div>
        </div>
        <div class="kpi-value"><?= $studentsComTelefone ?></div>
        <p class="kpi-sub">Contato mais rápido</p>
      </div>

      <div class="kpi" style="--accent:#8b5cf6;">
        <div class="kpi-top">
          <h4 class="kpi-title">Qualidade cadastro</h4>
          <div class="kpi-icon">✨</div>
        </div>
        <div class="kpi-value"><?= $cadastroOkPct ?>%</div>
        <p class="kpi-sub">email + telefone</p>
      </div>
    </div>

    <!-- tabelas em 2 colunas -->
    <div class="grid-2 mt-14">
      <div class="panel" style="box-shadow:none;border-color:#eef2f7;">
        <h3>⚠️ Inadimplentes (pendente/atrasado)</h3>
        <div class="table-wrap">
          <table class="student-table">
            <thead>
              <tr>
                <th>Aluno</th>
                <th>Status</th>
                <th>Plano</th>
                <th>Últ. pagamento</th>
                <th>Dias</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($inadimplentes)): ?>
                <tr><td colspan="5">Nenhum aluno pendente/atrasado 🎉</td></tr>
              <?php
else:
  foreach ($inadimplentes as $i):
    $ultimo = $i['ultimo_pagamento'];
    $dias = $ultimo ? (int) ((strtotime(date('Y-m-d')) - strtotime(date('Y-m-d', strtotime($ultimo)))) / 86400) : null;

    $statusClass = ($i['status'] === 'ativo') ? 'ativo' : (($i['status'] === 'atrasado') ? 'atrasado' : 'pendente');
    ?>
                <tr>
                  <td><strong><?= htmlspecialchars($i['name']) ?></strong></td>
                  <td>
                    <span class="status-pill <?= $statusClass ?>">
                      <?= htmlspecialchars($i['status']) ?>
                    </span>
                  </td>
                  <td><?= htmlspecialchars($i['plano'] ?? 'Sem plano') ?></td>
                  <td><?= $ultimo ? date('d/m/Y', strtotime($ultimo)) : 'Nunca pagou' ?></td>
                  <td><?= $dias !== null ? ($dias . ' dias') : '-' ?></td>
                </tr>
              <?php endforeach;
endif; ?>
            </tbody>
          </table>
        </div>
        <p class="muted" style="margin-top:10px;">Use esta lista para cobrar e reativar alunos com maior risco de evasão.</p>
      </div>

      <div class="panel" style="box-shadow:none;border-color:#eef2f7;">
        <h3>🔥 Assiduidade</h3>

        <div class="table-wrap" style="margin-bottom:14px;">
          <table class="student-table">
            <thead>
              <tr>
                <th>Top 5 mais assíduos (mês)</th>
                <th>Plano</th>
                <th>Presenças</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($assiduos)): ?>
                <tr><td colspan="3">Sem registros de presença neste mês.</td></tr>
              <?php else:
  foreach ($assiduos as $a): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($a['name']) ?></strong></td>
                  <td><?= htmlspecialchars($a['plano'] ?? 'Sem plano') ?></td>
                  <td><?= (int) $a['presencas_mes'] ?></td>
                </tr>
              <?php endforeach;
endif; ?>
            </tbody>
          </table>
        </div>

        <div class="table-wrap">
          <table class="student-table">
            <thead>
              <tr>
                <th>Ativos sem presença (mês)</th>
                <th>Plano</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($semPresencaMes)): ?>
                <tr><td colspan="2">Nenhum aluno ativo sem presença neste mês.</td></tr>
              <?php else:
  foreach ($semPresencaMes as $sp): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($sp['name']) ?></strong></td>
                  <td><?= htmlspecialchars($sp['plano'] ?? 'Sem plano') ?></td>
                </tr>
              <?php endforeach;
endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Planos -->
    <div class="panel mt-14" style="box-shadow:none;border-color:#eef2f7;">
      <h3>📌 Alunos por plano</h3>
      <div class="table-wrap">
        <table class="student-table">
          <thead>
            <tr><th>Plano</th><th>Quantidade</th></tr>
          </thead>
          <tbody>
            <?php foreach ($planStats as $p): ?>
            <tr>
              <td><strong><?= htmlspecialchars($p['plano']) ?></strong></td>
              <td><?= (int) $p['total'] ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Antigos / Novos -->
    <div class="grid-2 mt-14">
      <div class="panel" style="box-shadow:none;border-color:#eef2f7;">
        <h3>🏋️‍♂️ Alunos mais antigos</h3>
        <div class="table-wrap">
          <table class="student-table">
            <thead>
              <tr><th>Nome</th><th>Início</th><th>Dias</th></tr>
            </thead>
            <tbody>
              <?php foreach ($antigos as $a): ?>
              <tr>
                <td><strong><?= htmlspecialchars($a['name']) ?></strong></td>
                <td><?= date('d/m/Y', strtotime($a['start_date'])) ?></td>
                <td><?= (int) $a['dias'] ?> dias</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel" style="box-shadow:none;border-color:#eef2f7;">
        <h3>🆕 Novos alunos do mês</h3>
        <div class="table-wrap">
          <table class="student-table">
            <thead>
              <tr><th>Nome</th><th>Data</th></tr>
            </thead>
            <tbody>
              <?php if (empty($novos)): ?>
                <tr><td colspan="2">Nenhum aluno novo este mês.</td></tr>
              <?php else:
  foreach ($novos as $n): ?>
              <tr>
                <td><strong><?= htmlspecialchars($n['name']) ?></strong></td>
                <td><?= date('d/m/Y', strtotime($n['start_date'])) ?></td>
              </tr>
              <?php endforeach;
endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- =================== SCRIPTS DOS GRÁFICOS =================== -->
<script>
Chart.defaults.color = '#e5e7eb';
Chart.defaults.borderColor = 'rgba(255,255,255,0.10)';

Chart.defaults.font.family = 'system-ui, -apple-system, Segoe UI, sans-serif';

const moneyFmt = (v) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);

new Chart(document.getElementById('chartReceita'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($labels) ?>,
    datasets: [{
      label: 'Receita',
      data: <?= json_encode($values) ?>,
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      tooltip: {
        callbacks: { label: (ctx) => moneyFmt(ctx.raw || 0) }
      }
    },
    scales: {
      y: {
        ticks: { callback: (v) => moneyFmt(v) }
      }
    }
  }
});

new Chart(document.getElementById('chartStatus'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($pieLabels) ?>,
    datasets: [{
      data: <?= json_encode($pieValues) ?>,
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '62%',
    plugins: { legend: { position: 'bottom' } }
  }
});

new Chart(document.getElementById('chartPresencas'), {
  type: 'line',
  data: {
    labels: <?= json_encode($daysLabels) ?>,
    datasets: [{
      label: 'Presenças',
      data: <?= json_encode($daysValues) ?>,
      borderWidth: 2,
      fill: false,
      tension: 0.35,
      pointRadius: 3
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } }
  }
});

new Chart(document.getElementById('chartRadar'), {
  type: 'radar',
  data: {
    labels: ['Alunos Ativos','Pendências','Receita','Presenças'],
    datasets: [{
      label: 'Indicadores',
      data: [
        <?= (int) $totalStudents ?>,
        <?= (int) $totalPendentes ?>,
        <?= (int) $receitaMes ?>,
        <?= (int) $totalPresencasMes ?>
      ],
      borderWidth: 2
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' } }
  }
});
</script>

<?php include 'partials/footer.php'; ?>
