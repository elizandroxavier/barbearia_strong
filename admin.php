<?php
require_once 'includes/config.php';
requireAdmin();

$db = getDB();

// ── Processar ações POST ──
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $aid  = (int)($_POST['ag_id'] ?? 0);

    if ($acao === 'status' && $aid) {
        $novoStatus = sanitize($_POST['status'] ?? '');
        $permitidos = ['pendente','confirmado','concluido','cancelado'];
        if (in_array($novoStatus, $permitidos)) {
            $db->prepare("UPDATE agendamentos SET status = ? WHERE id = ?")->execute([$novoStatus, $aid]);
            $msg = "Status atualizado com sucesso.";
        }
    }

    if ($acao === 'excluir' && $aid) {
        $db->prepare("DELETE FROM agendamentos WHERE id = ?")->execute([$aid]);
        $msg = "Agendamento excluído.";
    }
}

// ── Filtros ──
$filtroData   = sanitize($_GET['data']   ?? date('Y-m-d'));
$filtroPro    = (int)($_GET['prof']      ?? 0);
$filtroStatus = sanitize($_GET['status'] ?? '');

// ── Query de agendamentos ──
$where = ["DATE(a.data_hora) = ?"];
$params = [$filtroData];

if ($filtroPro) {
    $where[]  = "a.profissional_id = ?";
    $params[] = $filtroPro;
}
if ($filtroStatus) {
    $where[]  = "a.status = ?";
    $params[] = $filtroStatus;
}

$sql = "
    SELECT
        a.id, a.data_hora, a.status, a.observacoes, a.criado_em,
        u.nome AS cliente_nome, u.telefone AS cliente_tel,
        s.nome AS servico_nome, s.preco, s.duracao_min,
        p.nome AS profissional_nome
    FROM agendamentos a
    JOIN usuarios u     ON u.id = a.usuario_id
    JOIN servicos s     ON s.id = a.servico_id
    JOIN profissionais p ON p.id = a.profissional_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.data_hora ASC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$agendamentos = $stmt->fetchAll();

// ── Estatísticas do dia ──
$statsStmt = $db->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(s.preco) AS receita,
        SUM(CASE WHEN a.status = 'confirmado' THEN 1 ELSE 0 END) AS confirmados,
        SUM(CASE WHEN a.status = 'pendente'   THEN 1 ELSE 0 END) AS pendentes,
        SUM(CASE WHEN a.status = 'cancelado'  THEN 1 ELSE 0 END) AS cancelados
    FROM agendamentos a
    JOIN servicos s ON s.id = a.servico_id
    WHERE DATE(a.data_hora) = ?
      AND a.status != 'cancelado'
");
$statsStmt->execute([$filtroData]);
$stats = $statsStmt->fetch();

$profissionais = $db->query("SELECT * FROM profissionais WHERE ativo=1 ORDER BY nome")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Painel Admin — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="admin-body">

<?php include 'includes/navbar.php'; ?>

<main class="admin-main">
  <div class="container">

    <!-- Header -->
    <div class="admin-header">
      <div>
        <h1 class="page-title">Painel Administrativo</h1>
        <p class="page-sub">Bem-vindo, <?= sanitize($_SESSION['nome']) ?></p>
      </div>
      <div class="admin-quick">
        <a href="php/admin_servicos.php" class="btn-ghost small">Gerenciar Serviços</a>
        <a href="php/admin_profissionais.php" class="btn-ghost small">Profissionais</a>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-success"><?= sanitize($msg) ?></div>
    <?php endif; ?>

    <!-- Stats do dia -->
    <div class="stats-row">
      <div class="stat-card">
        <span class="stat-value"><?= $stats['total'] ?? 0 ?></span>
        <span class="stat-label">Agendamentos</span>
      </div>
      <div class="stat-card green">
        <span class="stat-value"><?= $stats['confirmados'] ?? 0 ?></span>
        <span class="stat-label">Confirmados</span>
      </div>
      <div class="stat-card yellow">
        <span class="stat-value"><?= $stats['pendentes'] ?? 0 ?></span>
        <span class="stat-label">Pendentes</span>
      </div>
      <div class="stat-card red">
        <span class="stat-value"><?= $stats['cancelados'] ?? 0 ?></span>
        <span class="stat-label">Cancelados</span>
      </div>
      <div class="stat-card accent">
        <span class="stat-value">Kzs <?= number_format($stats['receita'] ?? 0, 2, ',', '.') ?></span>
        <span class="stat-label">Receita do dia</span>
      </div>
    </div>

    <!-- Filtros -->
    <div class="admin-filters">
      <form method="GET" class="filters-form">
        <div class="filter-group">
          <label>Data</label>
          <input type="date" name="data" value="<?= $filtroData ?>">
        </div>
        <div class="filter-group">
          <label>Profissional</label>
          <select name="prof">
            <option value="">Todos</option>
            <?php foreach ($profissionais as $p): ?>
              <option value="<?= $p['id'] ?>" <?= $filtroPro == $p['id'] ? 'selected' : '' ?>>
                <?= sanitize($p['nome']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label>Status</label>
          <select name="status">
            <option value="">Todos</option>
            <option value="pendente"   <?= $filtroStatus === 'pendente'   ? 'selected' : '' ?>>Pendente</option>
            <option value="confirmado" <?= $filtroStatus === 'confirmado' ? 'selected' : '' ?>>Confirmado</option>
            <option value="concluido"  <?= $filtroStatus === 'concluido'  ? 'selected' : '' ?>>Concluído</option>
            <option value="cancelado"  <?= $filtroStatus === 'cancelado'  ? 'selected' : '' ?>>Cancelado</option>
          </select>
        </div>
        <button type="submit" class="btn-primary small">Filtrar</button>
        <a href="admin.php" class="btn-ghost small">Limpar</a>
      </form>
    </div>

    <!-- Agenda -->
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Horário</th>
            <th>Cliente</th>
            <th>Serviço</th>
            <th>Profissional</th>
            <th>Preço</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($agendamentos)): ?>
          <tr>
            <td colspan="8" class="table-empty">Nenhum agendamento para este filtro.</td>
          </tr>
          <?php else: ?>
          <?php foreach ($agendamentos as $ag): ?>
          <tr class="row-<?= $ag['status'] ?>">
            <td class="td-id"><?= $ag['id'] ?></td>
            <td class="td-hora">
              <strong><?= date('H:i', strtotime($ag['data_hora'])) ?></strong>
              <span>⏱<?= $ag['duracao_min'] ?>min</span>
            </td>
            <td>
              <strong><?= sanitize($ag['cliente_nome']) ?></strong><br>
              <small><?= sanitize($ag['cliente_tel']) ?></small>
            </td>
            <td><?= sanitize($ag['servico_nome']) ?></td>
            <td><?= sanitize($ag['profissional_nome']) ?></td>
            <td>R$ <?= number_format($ag['preco'], 2, ',', '.') ?></td>
            <td>
              <form method="POST" class="inline-form">
                <input type="hidden" name="acao"  value="status">
                <input type="hidden" name="ag_id" value="<?= $ag['id'] ?>">
                <select name="status" onchange="this.form.submit()" class="status-select <?= $ag['status'] ?>">
                  <option value="pendente"   <?= $ag['status'] === 'pendente'   ? 'selected' : '' ?>>Pendente</option>
                  <option value="confirmado" <?= $ag['status'] === 'confirmado' ? 'selected' : '' ?>>Confirmado</option>
                  <option value="concluido"  <?= $ag['status'] === 'concluido'  ? 'selected' : '' ?>>Concluído</option>
                  <option value="cancelado"  <?= $ag['status'] === 'cancelado'  ? 'selected' : '' ?>>Cancelado</option>
                </select>
              </form>
            </td>
            <td>
              <form method="POST" onsubmit="return confirm('Excluir permanentemente?')" class="inline-form">
                <input type="hidden" name="acao"  value="excluir">
                <input type="hidden" name="ag_id" value="<?= $ag['id'] ?>">
                <input type="hidden" name="data"  value="<?= $filtroData ?>">
                <button type="submit" class="btn-icon-danger" title="Excluir">✕</button>
              </form>
            </td>
          </tr>
          <?php if ($ag['observacoes']): ?>
          <tr class="row-obs row-<?= $ag['status'] ?>">
            <td></td>
            <td colspan="7" class="td-obs">💬 <?= sanitize($ag['observacoes']) ?></td>
          </tr>
          <?php endif; ?>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</main>

<script src="js/main.js"></script>
</body>
</html>
