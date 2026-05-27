<?php
require_once 'includes/config.php';

if (usuarioLogado()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$erro = '';
$sucesso = '';
$modo = $_GET['modo'] ?? 'login'; // 'login' ou 'cadastro'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();

    if ($modo === 'login') {
        //  LOGIN 
        $email = sanitize($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if (!$email || !$senha) {
            $erro = 'Preencha e-mail e senha.';
        } else {
            $stmt = $db->prepare("SELECT * FROM usuarios WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($senha, $user['senha'])) {
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['nome']       = $user['nome'];
                $_SESSION['email']      = $user['email'];
                $_SESSION['tipo']       = $user['tipo'];

                header('Location: ' . ($user['tipo'] === 'admin' ? SITE_URL . '/admin.php' : SITE_URL . '/agendamentos.php'));
                exit;
            } else {
                $erro = 'E-mail ou senha incorretos.';
            }
        }

    } else {
        // CADASTRO 
        $nome     = sanitize($_POST['nome']     ?? '');
        $email    = sanitize($_POST['email']    ?? '');
        $telefone = sanitize($_POST['telefone'] ?? '');
        $senha    = $_POST['senha']    ?? '';
        $confirma = $_POST['confirma'] ?? '';

        if (!$nome || !$email || !$telefone || !$senha) {
            $erro = 'Todos os campos são obrigatórios.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'E-mail inválido.';
        } elseif (strlen($senha) < 6) {
            $erro = 'A senha deve ter pelo menos 6 caracteres.';
        } elseif ($senha !== $confirma) {
            $erro = 'As senhas não coincidem.';
        } else {
            // Verificar se e-mail já existe
            $check = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $erro = 'Este e-mail já está cadastrado.';
            } else {
                $hash = password_hash($senha, PASSWORD_BCRYPT);
                $ins  = $db->prepare("INSERT INTO usuarios (nome, email, telefone, senha, tipo) VALUES (?, ?, ?, ?, 'cliente')");
                $ins->execute([$nome, $email, $telefone, $hash]);

                $sucesso = 'Cadastro realizado! Faça login para continuar.';
                $modo    = 'login';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $modo === 'login' ? 'Entrar' : 'Cadastrar' ?> — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-body">

<div class="auth-wrapper">
  <!-- Lado decorativo -->
  <div class="auth-deco">
    <div class="auth-deco-content">
      <a href="index.php" class="brand large">
        <span class="brand-icon">✦</span>
        <span>Noir</span>
      </a>
      <blockquote class="auth-quote">
        "Um bom corte não é apenas aparência.<br>É estado de espírito."
      </blockquote>
      <div class="auth-deco-lines"></div>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-form-wrap">
      <div class="auth-tabs">
        <a href="login.php?modo=login"    class="auth-tab <?= $modo === 'login'    ? 'active' : '' ?>">Entrar</a>
        <a href="login.php?modo=cadastro" class="auth-tab <?= $modo === 'cadastro' ? 'active' : '' ?>">Cadastrar</a>
      </div>

      <?php if ($erro): ?>
        <div class="alert alert-error"><?= $erro ?></div>
      <?php endif; ?>
      <?php if ($sucesso): ?>
        <div class="alert alert-success"><?= $sucesso ?></div>
      <?php endif; ?>

      <?php if ($modo === 'login'): ?>
      <!-- FORM LOGIN -->
      <form method="POST" class="auth-form" novalidate>
        <input type="hidden" name="modo" value="login">
        <div class="form-group">
          <label for="email">E-mail</label>
          <input type="email" id="email" name="email" placeholder="seu@email.com"
                 value="<?= sanitize($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="senha">Senha</label>
          <input type="password" id="senha" name="senha" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-submit">Entrar →</button>
      </form>

      <?php else: ?>
      <!-- FORM CADASTRO -->
      <form method="POST" class="auth-form" novalidate>
        <input type="hidden" name="modo" value="cadastro">
        <div class="form-group">
          <label for="nome">Nome completo</label>
          <input type="text" id="nome" name="nome" placeholder="Seu nome"
                 value="<?= sanitize($_POST['nome'] ?? '') ?>" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" placeholder="seu@email.com"
                   value="<?= sanitize($_POST['email'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label for="telefone">Telefone</label>
            <input type="tel" id="telefone" name="telefone" placeholder="+244 999 999 999"
                   value="<?= sanitize($_POST['telefone'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" placeholder="Mín. 6 caracteres" required minlength="6">
          </div>
          <div class="form-group">
            <label for="confirma">Confirmar senha</label>
            <input type="password" id="confirma" name="confirma" placeholder="Repita a senha" required>
          </div>
        </div>
        <button type="submit" class="btn-submit">Criar Conta →</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="js/main.js"></script>
</body>
</html>
