<?php
require_once 'includes/config.php';

$db = getDB();

// Buscar serviços ativos para exibir na landing
$servicos = $db->query("SELECT * FROM servicos WHERE ativo = 1 ORDER BY preco ASC")->fetchAll();

// Buscar profissionais ativos
$profissionais = $db->query("SELECT * FROM profissionais WHERE ativo = 1 ORDER BY nome ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= SITE_NAME ?> — Arte em cada corte</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;0,900;1,400&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="navbar" id="navbar">
  <a href="index.php" class="brand">
    <span class="brand-icon">✦</span>
    <span>Strong</span>
  </a>
  <ul class="nav-links">
    <li><a href="#servicos">Serviços</a></li>
    <li><a href="#equipe">Equipe</a></li>
    <?php if (usuarioLogado()): ?>
      <li><a href="agendamentos.php">Meus Agendamentos</a></li>
      <?php if (isAdmin()): ?>
        <li><a href="admin.php" class="btn-nav">Painel Admin</a></li>
      <?php else: ?>
        <li><a href="agendar.php" class="btn-nav">Agendar</a></li>
      <?php endif; ?>
      <li><a href="logout.php" class="nav-logout">Sair</a></li>
    <?php else: ?>
      <li><a href="login.php">Entrar</a></li>
      <li><a href="agendar.php" class="btn-nav">Agendar Agora</a></li>
    <?php endif; ?>
  </ul>
  <button class="nav-toggle" onclick="toggleMenu()" aria-label="Menu">☰</button>
</nav>

<section class="hero">
  <div class="hero-bg">
    <div class="hero-grain"></div>
    <div class="hero-lines"></div>
  </div>
  <div class="hero-content">
    <p class="hero-eyebrow">Rangel, Luanda</p>
    <h1 class="hero-title">
      <span class="title-line">Arte em</span>
      <span class="title-line italic">cada corte</span>
    </h1>
    <p class="hero-sub">Tradição artesanal encontra estética contemporânea.<br>Reserva o seu momento.</p>
    <div class="hero-actions">
      <a href="agendar.php" class="btn-primary">Agendar Horário</a>
      <a href="#servicos" class="btn-ghost">Ver Serviços</a>
    </div>
  </div>
  <div class="hero-badge">
    <span>OPEN</span>
    <span class="badge-time">Seg–Sáb 08–19h</span>
  </div>
  <div class="hero-scroll">↓</div>
</section>

<!-- == Serviços == -->
<section class="section" id="servicos">
  <div class="container">
    <div class="section-header">
      <span class="section-tag">O que fazemos?</span>
      <h2 class="section-title">Nossos Serviços</h2>
    </div>
    <div class="services-grid">
      <?php foreach ($servicos as $s): ?>
      <div class="service-card">
        <div class="service-inner">
          <div class="service-top">
            <h3 class="service-name"><?= sanitize($s['nome']) ?></h3>
            <span class="service-duration"><?= $s['duracao_min'] ?>min</span>
          </div>
          <p class="service-desc"><?= sanitize($s['descricao']) ?></p>
          <div class="service-footer">
            <span class="service-price">Kzs <?= number_format($s['preco'], 2, ',', '.') ?></span>
            <a href="agendar.php?servico=<?= $s['id'] ?>" class="service-btn">Agendar</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- == Barbeiros == -->
<section class="section section-dark" id="equipe">
  <div class="container">
    <div class="section-header">
      <span class="section-tag light">Quem faz</span>
      <h2 class="section-title light">Barbeiros</h2>
    </div>
    <div class="team-grid">
      <?php foreach ($profissionais as $p): ?>
      <div class="team-card">
        <div class="team-avatar">
          <?= strtoupper(substr($p['nome'], 0, 1)) ?>
        </div>
        <h3 class="team-name"><?= sanitize($p['nome']) ?></h3>
        <p class="team-role"><?= sanitize($p['especialidade']) ?></p>
        <a href="agendar.php?profissional=<?= $p['id'] ?>" class="team-btn">Agendar com <?= explode(' ', $p['nome'])[0] ?></a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-cta">
  <div class="container">
    <div class="cta-box">
      <div class="cta-deco">✦</div>
      <h2 class="cta-title">Pronto para um novo visual?</h2>
      <p class="cta-sub">Agende online em menos de 2 minutos. Sem ligação, sem fila.</p>
      <a href="agendar.php" class="btn-primary large">Reservar Meu Horário →</a>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="brand footer-brand">
          <span class="brand-icon">✦</span><span>Strong</span>
        </div>
        <p class="footer-tagline">Arte em cada corte desde 2020.</p>
      </div>
      <div>
        <h4 class="footer-heading">Navegação</h4>
        <ul class="footer-links">
          <li><a href="index.php">Início</a></li>
          <li><a href="agendar.php">Agendar</a></li>
          <li><a href="login.php">Entrar</a></li>
          <li><a href="cadastro.php">Cadastrar</a></li>
        </ul>
      </div>
      <div>
        <h4 class="footer-heading">Contato</h4>
        <ul class="footer-links">
          <li>Rua da Ambaca</li>
          <li>+244 944362734</li>
          <li>strong@barbearia.com</li>
        </ul>
      </div>
      <div>
        <h4 class="footer-heading">Horários</h4>
        <ul class="footer-links">
          <li>Seg – Sex: 08h às 19h</li>
          <li>Sábado: 09h às 17h</li>
          <li>Domingo: Fechado</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© <?= date('Y') ?> <?= SITE_NAME ?>. Todos os direitos reservados.</p>
    </div>
  </div>
</footer>

<script src="js/main.js"></script>
</body>
</html>
