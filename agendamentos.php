<?php
require_once 'includes/config.php';
requireLogin();

$db  = getDB();
$uid = (int)$_SESSION['usuario_id'];

$sucesso = '';
$erro    = '';

// Processar cancelamento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_id'])) {
    $aid = (int)$_POST['cancelar_id'];
    // Confirmar que o agendamento pertence ao usuário logado
    $chk = $db->prepare("SELECT id, data_hora FROM agendamentos WHERE id = ? AND usuario_id = ? AND status = 'pendente'");
    $chk->execute([$aid, $uid]);
    $ag = $chk->fetch();

    if ($ag) {
        // Só pode cancelar com pelo menos 2h de antecedência
        if (strtotime($ag['data_hora']) - time() >= 7200) {
            $upd = $db->prepare("UPDATE agendamentos SET status = 'cancelado' WHERE id = ?");
            $upd->execute([$aid]);
            $sucesso = 'Agendamento cancelado com sucesso.';
        } else {
            $erro = 'Não é possível cancelar com menos de 2 horas de antecedência.';
        }
    } else {
        $erro = 'Agendamento não encontrado ou já processado.';
    }
}

// Buscar agendamentos do usuário
$agendamentos = $db->prepare("
    SELECT
        a.id, a.data_hora, a.status, a.observacoes, a.criado_em,
        s.nome AS servico_nome, s.preco, s.duracao_min,
        p.nome AS profissional_nome
    FROM agendamentos a
    JOIN servicos s ON s.id = a.servico_id
    JOIN profissionais p ON p.id = a.profissional_id
    WHERE a.usuario_id = ?
    ORDER BY a.data_hora DESC
");
$agendamentos->execute([$uid]);
$todos = $agendamentos->fetchAll();

// Separar futuros e passados
$futuros  = array_filter($todos, fn($a) => in_array($a['status'], ['pendente','confirmado']) && strtotime($a['data_hora']) >= time());
$passados = array_filter($todos, fn($a) => !in_array($a, $futuros));

$sucesso_flash = $_GET['sucesso'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Meus Agendamentos — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-main">
  <div class="container">
    <div class="page-header">
      <h1 class="page-title">Meus Agendamentos</h1>
      <a href="agendar.php" class="btn-primary small">+ Novo Agendamento</a>
    </div>

    <?php if ($sucesso || $sucesso_flash): ?>
      <div class="alert alert-success"><?= $sucesso ?: 'Agendamento realizado com sucesso!' ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
      <div class="alert alert-error"><?= $erro ?></div>
    <?php endif; ?>

    <!-- Próximos Agendamentos -->
    <section class="ag-section">
      <h2 class="ag-section-title">Próximos</h2>
      <?php if (empty($futuros)): ?>
        <div class="empty-state">
          <div class="empty-icon">📅</div>
          <p>Nenhum agendamento futuro.</p>
          <a href="agendar.php" class="btn-primary small">Agendar Agora</a>
        </div>
      <?php else: ?>
        <div class="ag-grid">
          <?php foreach ($futuros as $ag): ?>
          <div class="ag-card <?= $ag['status'] ?>">
            <div class="ag-card-header">
              <div class="ag-date">
                <span class="ag-day"><?= date('d', strtotime($ag['data_hora'])) ?></span>
                <span class="ag-month"><?= strftime_pt(date('n', strtotime($ag['data_hora']))) ?></span>
              </div>
              <div class="ag-info">
                <h3 class="ag-service"><?= sanitize($ag['servico_nome']) ?></h3>
                <p class="ag-meta">
                  com <strong><?= sanitize($ag['profissional_nome']) ?></strong>
                  às <?= date('H:i', strtotime($ag['data_hora'])) ?>
                </p>
                <p class="ag-meta">⏱ <?= $ag['duracao_min'] ?>min · R$ <?= number_format($ag['preco'], 2, ',', '.') ?></p>
              </div>
              <span class="ag-status-badge <?= $ag['status'] ?>"><?= ucfirst($ag['status']) ?></span>
            </div>
            <?php if ($ag['observacoes']): ?>
              <p class="ag-obs">"<?= sanitize($ag['observacoes']) ?>"</p>
            <?php endif; ?>
            <?php if ($ag['status'] === 'pendente' && strtotime($ag['data_hora']) - time() >= 7200): ?>
            <div class="ag-card-footer">
              <form method="POST" onsubmit="return confirm('Tem certeza que deseja cancelar este agendamento?')">
                <input type="hidden" name="cancelar_id" value="<?= $ag['id'] ?>">
                <button type="submit" class="btn-danger small">Cancelar Agendamento</button>
              </form>
            </div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Histórico -->
    <?php if (!empty($passados)): ?>
    <section class="ag-section">
      <h2 class="ag-section-title">Histórico</h2>
      <div class="ag-grid">
        <?php foreach ($passados as $ag): ?>
        <div class="ag-card <?= $ag['status'] ?> past">
          <div class="ag-card-header">
            <div class="ag-date">
              <span class="ag-day"><?= date('d', strtotime($ag['data_hora'])) ?></span>
              <span class="ag-month"><?= strftime_pt(date('n', strtotime($ag['data_hora']))) ?></span>
            </div>
            <div class="ag-info">
              <h3 class="ag-service"><?= sanitize($ag['servico_nome']) ?></h3>
              <p class="ag-meta">
                com <strong><?= sanitize($ag['profissional_nome']) ?></strong>
                às <?= date('H:i', strtotime($ag['data_hora'])) ?>
              </p>
            </div>
            <span class="ag-status-badge <?= $ag['status'] ?>"><?= ucfirst($ag['status']) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  </div>
</main>

<?php
function strftime_pt(int $mes): string {
    $meses = ['','Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
    return $meses[$mes];
}
?>
<script src="js/main.js"></script>
</body>
</html>
