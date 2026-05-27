<?php
require_once '../includes/config.php';
requireAdmin();

$db  = getDB();
$msg = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'criar') {
        $nome  = sanitize($_POST['nome'] ?? '');
        $espec = sanitize($_POST['especialidade'] ?? '');
        if (!$nome || !$espec) { $erro = 'Preencha nome e especialidade.'; }
        else {
            $db->prepare("INSERT INTO profissionais (nome, especialidade) VALUES (?, ?)")->execute([$nome, $espec]);
            $msg = "Profissional '$nome' adicionado.";
        }
    }

    if ($acao === 'editar') {
        $id    = (int)$_POST['id'];
        $nome  = sanitize($_POST['nome'] ?? '');
        $espec = sanitize($_POST['especialidade'] ?? '');
        $ativo = (int)isset($_POST['ativo']);
        $db->prepare("UPDATE profissionais SET nome=?, especialidade=?, ativo=? WHERE id=?")->execute([$nome, $espec, $ativo, $id]);
        $msg = 'Profissional atualizado.';
    }

    if ($acao === 'excluir') {
        $id = (int)$_POST['id'];
        $chk = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE profissional_id=? AND data_hora>NOW() AND status NOT IN ('cancelado')");
        $chk->execute([$id]);
        if ($chk->fetchColumn() > 0) { $erro = 'Há agendamentos futuros com este profissional.'; }
        else { $db->prepare("DELETE FROM profissionais WHERE id=?")->execute([$id]); $msg = 'Profissional removido.'; }
    }
}

$lista = $db->query("SELECT p.*, (SELECT COUNT(*) FROM agendamentos a WHERE a.profissional_id=p.id AND a.status!='cancelado') AS total_ag FROM profissionais p ORDER BY p.ativo DESC, p.nome")->fetchAll();
$editando = null;
if (isset($_GET['editar'])) { foreach ($lista as $p) { if ($p['id'] == (int)$_GET['editar']) { $editando=$p; break; } } }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Profissionais — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin-body">
<nav class="navbar" id="navbar">
  <a href="../index.php" class="brand"><span class="brand-icon">✦</span><span>Noir</span></a>
  <ul class="nav-links">
    <li><a href="../admin.php">← Painel Admin</a></li>
    <li><a href="../logout.php" class="nav-logout">Sair</a></li>
  </ul>
  <button class="nav-toggle" onclick="toggleMenu()">☰</button>
</nav>
<main class="admin-main">
  <div class="container">
    <div class="page-header">
      <h1 class="page-title">Profissionais</h1>
      <a href="?novo=1" class="btn-primary small">+ Adicionar</a>
    </div>

    <?php if ($msg):  ?><div class="alert alert-success"><?= $msg  ?></div><?php endif; ?>
    <?php if ($erro): ?><div class="alert alert-error"><?= $erro ?></div><?php endif; ?>

    <?php if (isset($_GET['novo']) || $editando): ?>
    <div class="admin-form-card">
      <h2 class="step-title"><?= $editando ? 'Editar Profissional' : 'Novo Profissional' ?></h2>
      <form method="POST" class="auth-form">
        <input type="hidden" name="acao" value="<?= $editando ? 'editar' : 'criar' ?>">
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= $editando['id'] ?>"><?php endif; ?>
        <div class="form-row">
          <div class="form-group">
            <label>Nome completo</label>
            <input type="text" name="nome" required value="<?= sanitize($editando['nome'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Especialidade</label>
            <input type="text" name="especialidade" required value="<?= sanitize($editando['especialidade'] ?? '') ?>">
          </div>
        </div>
        <?php if ($editando): ?>
        <div class="form-group" style="flex-direction:row;align-items:center;gap:10px">
          <input type="checkbox" name="ativo" id="ativo" value="1" <?= $editando['ativo'] ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:var(--gold)">
          <label for="ativo" style="text-transform:none;font-size:.9rem">Profissional ativo</label>
        </div>
        <?php endif; ?>
        <div class="step-actions">
          <a href="admin_profissionais.php" class="btn-ghost small">Cancelar</a>
          <button type="submit" class="btn-primary small"><?= $editando ? 'Salvar' : 'Adicionar' ?></button>
        </div>
      </form>
    </div>
    <?php endif; ?>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>#</th><th>Nome</th><th>Especialidade</th><th>Agendamentos</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $p): ?>
        <tr <?= !$p['ativo'] ? 'style="opacity:.5"' : '' ?>>
          <td class="td-id"><?= $p['id'] ?></td>
          <td><div style="display:flex;align-items:center;gap:12px"><div class="team-avatar" style="width:36px;height:36px;font-size:1rem;flex-shrink:0"><?= strtoupper(substr($p['nome'],0,1)) ?></div><strong><?= sanitize($p['nome']) ?></strong></div></td>
          <td><?= sanitize($p['especialidade']) ?></td>
          <td><?= $p['total_ag'] ?> total</td>
          <td><span class="ag-status-badge <?= $p['ativo'] ? 'confirmado' : 'cancelado' ?>"><?= $p['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
          <td style="display:flex;gap:8px;align-items:center">
            <a href="?editar=<?= $p['id'] ?>" class="btn-ghost small">Editar</a>
            <form method="POST" onsubmit="return confirm('Remover?')" style="display:inline">
              <input type="hidden" name="acao" value="excluir">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button type="submit" class="btn-icon-danger">✕</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<style>.admin-form-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-lg);padding:32px;margin-bottom:28px;max-width:720px}</style>
<script src="../js/main.js"></script>
</body>
</html>
