<?php
require_once '../includes/config.php';
requireAdmin();

$db  = getDB();
$msg = '';
$erro = '';

// ── CRUD de Serviços ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'criar') {
        $nome    = sanitize($_POST['nome']    ?? '');
        $desc    = sanitize($_POST['descricao'] ?? '');
        $preco   = floatval($_POST['preco']   ?? 0);
        $duracao = (int)($_POST['duracao_min'] ?? 0);

        if (!$nome || $preco <= 0 || $duracao <= 0) {
            $erro = 'Preencha todos os campos corretamente.';
        } else {
            $db->prepare("INSERT INTO servicos (nome, descricao, preco, duracao_min) VALUES (?, ?, ?, ?)")
               ->execute([$nome, $desc, $preco, $duracao]);
            $msg = "Serviço '$nome' criado com sucesso.";
        }
    }

    if ($acao === 'editar') {
        $id      = (int)$_POST['id'];
        $nome    = sanitize($_POST['nome']    ?? '');
        $desc    = sanitize($_POST['descricao'] ?? '');
        $preco   = floatval($_POST['preco']   ?? 0);
        $duracao = (int)($_POST['duracao_min'] ?? 0);
        $ativo   = (int)isset($_POST['ativo']);

        if (!$nome || $preco <= 0 || $duracao <= 0) {
            $erro = 'Preencha todos os campos corretamente.';
        } else {
            $db->prepare("UPDATE servicos SET nome=?, descricao=?, preco=?, duracao_min=?, ativo=? WHERE id=?")
               ->execute([$nome, $desc, $preco, $duracao, $ativo, $id]);
            $msg = "Serviço atualizado com sucesso.";
        }
    }

    if ($acao === 'excluir') {
        $id = (int)$_POST['id'];
        // Verificar se tem agendamentos futuros com este serviço
        $chk = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE servico_id=? AND data_hora>NOW() AND status NOT IN ('cancelado')");
        $chk->execute([$id]);
        if ($chk->fetchColumn() > 0) {
            $erro = 'Não é possível excluir: há agendamentos futuros com este serviço.';
        } else {
            $db->prepare("DELETE FROM servicos WHERE id=?")->execute([$id]);
            $msg = 'Serviço excluído.';
        }
    }
}

$servicos = $db->query("SELECT * FROM servicos ORDER BY ativo DESC, nome ASC")->fetchAll();
$editando = null;
if (isset($_GET['editar'])) {
    $editId = (int)$_GET['editar'];
    foreach ($servicos as $s) { if ($s['id'] == $editId) { $editando = $s; break; } }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gerenciar Serviços — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin-body">
<?php

$_SESSION_NAV_PREFIX = '../';
?>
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
      <h1 class="page-title">Gerenciar Serviços</h1>
      <a href="?novo=1" class="btn-primary small">+ Novo Serviço</a>
    </div>

    <?php if ($msg):  ?><div class="alert alert-success"><?= $msg  ?></div><?php endif; ?>
    <?php if ($erro): ?><div class="alert alert-error"><?= $erro ?></div><?php endif; ?>

    <!-- Formulário criar/editar -->
    <?php if (isset($_GET['novo']) || $editando): ?>
    <div class="admin-form-card">
      <h2 class="step-title"><?= $editando ? 'Editar Serviço' : 'Novo Serviço' ?></h2>
      <form method="POST" class="auth-form">
        <input type="hidden" name="acao" value="<?= $editando ? 'editar' : 'criar' ?>">
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= $editando['id'] ?>"><?php endif; ?>

        <div class="form-row">
          <div class="form-group">
            <label>Nome do serviço</label>
            <input type="text" name="nome" required value="<?= sanitize($editando['nome'] ?? '') ?>">
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Preço (R$)</label>
              <input type="number" name="preco" step="0.01" min="0.01" required value="<?= $editando['preco'] ?? '' ?>">
            </div>
            <div class="form-group">
              <label>Duração (min)</label>
              <input type="number" name="duracao_min" min="15" step="15" required value="<?= $editando['duracao_min'] ?? 30 ?>">
            </div>
          </div>
        </div>
        <div class="form-group">
          <label>Descrição</label>
          <textarea name="descricao" rows="2"><?= sanitize($editando['descricao'] ?? '') ?></textarea>
        </div>
        <?php if ($editando): ?>
        <div class="form-group" style="flex-direction:row;align-items:center;gap:10px">
          <input type="checkbox" name="ativo" id="ativo" value="1" <?= $editando['ativo'] ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:var(--gold)">
          <label for="ativo" style="text-transform:none;font-size:.9rem">Serviço ativo</label>
        </div>
        <?php endif; ?>
        <div class="step-actions">
          <a href="admin_servicos.php" class="btn-ghost small">Cancelar</a>
          <button type="submit" class="btn-primary small"><?= $editando ? 'Salvar alterações' : 'Criar Serviço' ?></button>
        </div>
      </form>
    </div>
    <?php endif; ?>

    <!-- Tabela de serviços -->
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>#</th><th>Nome</th><th>Descrição</th><th>Preço</th><th>Duração</th><th>Status</th><th>Ações</th></tr>
        </thead>
        <tbody>
        <?php foreach ($servicos as $s): ?>
        <tr <?= !$s['ativo'] ? 'style="opacity:.5"' : '' ?>>
          <td class="td-id"><?= $s['id'] ?></td>
          <td><strong><?= sanitize($s['nome']) ?></strong></td>
          <td><?= sanitize($s['descricao']) ?></td>
          <td>R$ <?= number_format($s['preco'],2,',','.') ?></td>
          <td><?= $s['duracao_min'] ?>min</td>
          <td><span class="ag-status-badge <?= $s['ativo'] ? 'confirmado' : 'cancelado' ?>"><?= $s['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
          <td style="display:flex;gap:8px;align-items:center">
            <a href="?editar=<?= $s['id'] ?>" class="btn-ghost small">Editar</a>
            <form method="POST" onsubmit="return confirm('Excluir este serviço?')" style="display:inline">
              <input type="hidden" name="acao" value="excluir">
              <input type="hidden" name="id" value="<?= $s['id'] ?>">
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
<style>
.admin-form-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-lg);padding:32px;margin-bottom:28px;max-width:720px}
</style>
<script src="../js/main.js"></script>
</body>
</html>
