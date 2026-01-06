<?php
// partials/sidebar.php
$user = current_user();
$currentPage = $currentPage ?? '';
?>
<aside class="sidebar">

  <!-- LOGO -->
  <div class="brand">
    <div class="brand-logo">
      <ion-icon name="barbell-outline"></ion-icon>
    </div>
    <div class="brand-text">
      <strong>Academia Pro</strong>
      <small>Sistema de Gestão</small>
    </div>
  </div>

  <!-- INFO DO USUÁRIO -->
  <div class="user-info">
    <div class="user-name"><?= htmlspecialchars($user['name'] ?? 'Usuário') ?></div>
    <div class="user-role"><?= htmlspecialchars(ucfirst($user['role']) ?? '') ?></div>
  </div>

  <nav class="menu">

  <a href="dashboard.php"
     class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
    <ion-icon name="grid-outline"></ion-icon>
    <span>Dashboard</span>
  </a>

  <a href="students.php"
     class="nav-link <?= $currentPage === 'students' ? 'active' : '' ?>">
    <ion-icon name="people-outline"></ion-icon>
    <span>Alunos</span>
  </a>

  <a href="plans.php"
     class="nav-link <?= $currentPage === 'plans' ? 'active' : '' ?>">
    <ion-icon name="clipboard-outline"></ion-icon>
    <span>Planos</span>
  </a>

  <a href="payments.php"
     class="nav-link <?= $currentPage === 'payments' ? 'active' : '' ?>">
    <ion-icon name="cash-outline"></ion-icon>
    <span>Pagamentos</span>
  </a>

  <a href="teachers.php"
     class="nav-link <?= $currentPage === 'teachers' ? 'active' : '' ?>">
    <ion-icon name="school-outline"></ion-icon>
    <span>Professores</span>
  </a>

  <a href="trainings.php"
     class="nav-link <?= $currentPage === 'trainings' ? 'active' : '' ?>">
    <ion-icon name="barbell-outline"></ion-icon>
    <span>Treinos</span>
  </a>

  <a href="attendance.php"
     class="nav-link <?= $currentPage === 'attendance' ? 'active' : '' ?>">
    <ion-icon name="checkmark-done-outline"></ion-icon>
    <span>Presenças</span>
  </a>

  <a href="assessments.php"
     class="nav-link <?= $currentPage === 'assessments' ? 'active' : '' ?>">
    <ion-icon name="analytics-outline"></ion-icon>
    <span>Avaliações</span>
  </a>

  <a href="reports_retention.php"
     class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
    <ion-icon name="alert-circle-outline"></ion-icon>
    <span>Alunos Ausentes</span>
  </a>

  <a href="expenses.php"
     class="nav-link <?= $currentPage === 'expenses' ? 'active' : '' ?>">
    <ion-icon name="trending-down-outline"></ion-icon>
    <span>Despesas</span>
  </a>

  <a href="ranking.php"
     class="nav-link <?= $currentPage === 'ranking' ? 'active' : '' ?>">
    <ion-icon name="trophy-outline"></ion-icon>
    <span>Ranking</span>
  </a>

  <a href="register_face.php"
     class="nav-link <?= $currentPage === 'register_face' ? 'active' : '' ?>">
    <ion-icon name="scan-outline"></ion-icon>
    <span>Registro Facial</span>
  </a>

</nav>

  <!-- FOOTER -->
  <div class="sidebar-footer">
    <a href="logout.php" class="btn btn-outline">Sair</a>
  </div>

</aside>

<!-- CONTEÚDO PRINCIPAL -->
<main class="main">
  <header class="topbar">
    <h1><?= htmlspecialchars($pageTitle) ?></h1>
  </header>

  <section class="page">
