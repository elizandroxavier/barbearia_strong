<?php if (!defined('SITE_NAME')) require_once __DIR__ . '/config.php'; ?>
<nav class="navbar" id="navbar">
  <a href="<?= SITE_URL ?>/index.php" class="brand">
    <span class="brand-icon">✦</span>
    <span>Noir</span>
  </a>
  <ul class="nav-links" id="nav-links">
    <li><a href="<?= SITE_URL ?>/index.php#servicos">Serviços</a></li>
    <li><a href="<?= SITE_URL ?>/index.php#equipe">Equipe</a></li>
    <?php if (usuarioLogado()): ?>
      <li><a href="<?= SITE_URL ?>/agendamentos.php">Meus Agendamentos</a></li>
      <?php if (isAdmin()): ?>
        <li><a href="<?= SITE_URL ?>/admin.php">Painel Admin</a></li>
      <?php endif; ?>
      <li>
        <a href="<?= SITE_URL ?>/agendar.php" class="btn-nav">Agendar</a>
      </li>
      <li>
        <a href="<?= SITE_URL ?>/logout.php" class="nav-logout">
          Sair (<?= sanitize(explode(' ', $_SESSION['nome'])[0]) ?>)
        </a>
      </li>
    <?php else: ?>
      <li><a href="<?= SITE_URL ?>/login.php">Entrar</a></li>
      <li><a href="<?= SITE_URL ?>/agendar.php" class="btn-nav">Agendar</a></li>
    <?php endif; ?>
  </ul>
  <button class="nav-toggle" onclick="toggleMenu()" aria-label="Menu">☰</button>
</nav>
