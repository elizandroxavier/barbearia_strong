<?php
require_once 'includes/config.php';

if (!usuarioLogado()) {
    header('Location: ' . SITE_URL . '/login.php?redirect=agendar');
    exit;
}

$db = getDB();
$servicos      = $db->query("SELECT * FROM servicos WHERE ativo = 1 ORDER BY preco ASC")->fetchAll();
$profissionais = $db->query("SELECT * FROM profissionais WHERE ativo = 1 ORDER BY nome ASC")->fetchAll();

$servicoSel     = (int)($_GET['servico']     ?? 0);
$profissionalSel = (int)($_GET['profissional'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Agendar Horário — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-main">
  <div class="container">
    <div class="page-header">
      <a href="agendamentos.php" class="back-link">← Voltar</a>
      <h1 class="page-title">Novo Agendamento</h1>
      <p class="page-sub">Escolha o serviço, profissional, data e horário</p>
    </div>

    <!-- Steps indicator -->
    <div class="steps">
      <div class="step active" id="step-ind-1"><span>1</span> Serviço</div>
      <div class="step-line"></div>
      <div class="step" id="step-ind-2"><span>2</span> Profissional</div>
      <div class="step-line"></div>
      <div class="step" id="step-ind-3"><span>3</span> Data & Hora</div>
      <div class="step-line"></div>
      <div class="step" id="step-ind-4"><span>4</span> Confirmar</div>
    </div>

    <form id="form-agendamento" method="POST" action="php/salvar_agendamento.php">

      <!-- ══ STEP 1: Serviço ══ -->
      <div class="form-step active" id="step-1">
        <h2 class="step-title">Qual serviço você deseja?</h2>
        <div class="services-select-grid">
          <?php foreach ($servicos as $s): ?>
          <label class="service-option <?= $servicoSel == $s['id'] ? 'selected' : '' ?>">
            <input type="radio" name="servico_id" value="<?= $s['id'] ?>"
                   data-duracao="<?= $s['duracao_min'] ?>"
                   <?= $servicoSel == $s['id'] ? 'checked' : '' ?>>
            <div class="service-opt-inner">
              <span class="service-opt-name"><?= sanitize($s['nome']) ?></span>
              <span class="service-opt-time">⏱ <?= $s['duracao_min'] ?>min</span>
              <span class="service-opt-price">R$ <?= number_format($s['preco'], 2, ',', '.') ?></span>
            </div>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="step-actions">
          <button type="button" class="btn-primary" onclick="nextStep(1)">Próximo →</button>
        </div>
      </div>

      <!-- ══ STEP 2: Profissional ══ -->
      <div class="form-step" id="step-2">
        <h2 class="step-title">Com quem você quer ser atendido?</h2>
        <div class="team-select-grid">
          <?php foreach ($profissionais as $p): ?>
          <label class="team-option <?= $profissionalSel == $p['id'] ? 'selected' : '' ?>">
            <input type="radio" name="profissional_id" value="<?= $p['id'] ?>"
                   <?= $profissionalSel == $p['id'] ? 'checked' : '' ?>>
            <div class="team-opt-inner">
              <div class="team-opt-avatar"><?= strtoupper(substr($p['nome'], 0, 1)) ?></div>
              <span class="team-opt-name"><?= sanitize($p['nome']) ?></span>
              <span class="team-opt-role"><?= sanitize($p['especialidade']) ?></span>
            </div>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="step-actions">
          <button type="button" class="btn-ghost" onclick="prevStep(2)">← Voltar</button>
          <button type="button" class="btn-primary" onclick="nextStep(2)">Próximo →</button>
        </div>
      </div>

      <!-- ══ STEP 3: Data & Hora ══ -->
      <div class="form-step" id="step-3">
        <h2 class="step-title">Escolha a data e horário</h2>
        <div class="datetime-picker">
          <div class="date-section">
            <label for="data">Data</label>
            <input type="date" id="data" name="data"
                   min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                   max="<?= date('Y-m-d', strtotime('+' . DIAS_ANTECEDENCIA . ' days')) ?>"
                   required>
          </div>
          <div class="time-section">
            <label>Horário Disponível</label>
            <div id="horarios-container" class="horarios-grid">
              <p class="horarios-hint">← Selecione uma data</p>
            </div>
            <input type="hidden" id="hora_selecionada" name="hora">
          </div>
        </div>
        <div class="form-group mt-2">
          <label for="observacoes">Observações (opcional)</label>
          <textarea id="observacoes" name="observacoes" rows="3"
                    placeholder="Ex: Prefiro degradê alto, barba estilo..."></textarea>
        </div>
        <div class="step-actions">
          <button type="button" class="btn-ghost" onclick="prevStep(3)">← Voltar</button>
          <button type="button" class="btn-primary" onclick="nextStep(3)">Próximo →</button>
        </div>
      </div>

      <!-- ══ STEP 4: Confirmação ══ -->
      <div class="form-step" id="step-4">
        <h2 class="step-title">Confirme seu agendamento</h2>
        <div class="confirm-card">
          <div class="confirm-row">
            <span class="confirm-label">Serviço</span>
            <span class="confirm-value" id="conf-servico">—</span>
          </div>
          <div class="confirm-row">
            <span class="confirm-label">Profissional</span>
            <span class="confirm-value" id="conf-profissional">—</span>
          </div>
          <div class="confirm-row">
            <span class="confirm-label">Data</span>
            <span class="confirm-value" id="conf-data">—</span>
          </div>
          <div class="confirm-row">
            <span class="confirm-label">Horário</span>
            <span class="confirm-value" id="conf-hora">—</span>
          </div>
          <div class="confirm-row total">
            <span class="confirm-label">Total</span>
            <span class="confirm-value" id="conf-preco">—</span>
          </div>
        </div>
        <div class="step-actions">
          <button type="button" class="btn-ghost" onclick="prevStep(4)">← Voltar</button>
          <button type="submit" class="btn-primary" id="btn-confirmar">✓ Confirmar Agendamento</button>
        </div>
      </div>

    </form>
  </div>
</main>

<div id="toast" class="toast"></div>

<script>
// ── Dados PHP → JS ──
const PROFISSIONAIS = <?= json_encode(array_column($profissionais, 'nome', 'id'), JSON_UNESCAPED_UNICODE) ?>;
const SERVICOS_DATA = <?= json_encode(
    array_combine(
        array_column($servicos, 'id'),
        array_map(fn($s) => ['nome' => $s['nome'], 'preco' => $s['preco'], 'duracao' => $s['duracao_min']], $servicos)
    )
, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="js/agendar.js"></script>
</body>
</html>
