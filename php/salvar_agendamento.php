<?php
require_once '../includes/config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'erro' => 'Método inválido.'], 405);
}

$db = getDB();

// ── Coletar e validar dados ──
$usuario_id      = (int)$_SESSION['usuario_id'];
$servico_id      = (int)($_POST['servico_id']      ?? 0);
$profissional_id = (int)($_POST['profissional_id'] ?? 0);
$data            = sanitize($_POST['data']          ?? '');
$hora            = sanitize($_POST['hora']          ?? '');
$observacoes     = sanitize($_POST['observacoes']   ?? '');

// Validações básicas
if (!$servico_id || !$profissional_id || !$data || !$hora) {
    jsonResponse(['ok' => false, 'erro' => 'Preencha todos os campos obrigatórios.'], 400);
}

// Validar formato de data
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
    jsonResponse(['ok' => false, 'erro' => 'Data inválida.'], 400);
}

// Validar formato de hora
if (!preg_match('/^\d{2}:\d{2}$/', $hora)) {
    jsonResponse(['ok' => false, 'erro' => 'Horário inválido.'], 400);
}

$data_hora = $data . ' ' . $hora . ':00';

// Impedir agendamento no passado
if (strtotime($data_hora) <= time()) {
    jsonResponse(['ok' => false, 'erro' => 'Não é possível agendar no passado.'], 400);
}

// Verificar antecedência máxima
$maxDate = date('Y-m-d', strtotime('+' . DIAS_ANTECEDENCIA . ' days'));
if ($data > $maxDate) {
    jsonResponse(['ok' => false, 'erro' => 'Data muito distante. Máximo ' . DIAS_ANTECEDENCIA . ' dias.'], 400);
}

// Verificar se profissional existe e está ativo
$pCheck = $db->prepare("SELECT id FROM profissionais WHERE id = ? AND ativo = 1");
$pCheck->execute([$profissional_id]);
if (!$pCheck->fetch()) {
    jsonResponse(['ok' => false, 'erro' => 'Profissional não encontrado.'], 400);
}

// Verificar se serviço existe e está ativo
$sCheck = $db->prepare("SELECT id, duracao_min FROM servicos WHERE id = ? AND ativo = 1");
$sCheck->execute([$servico_id]);
$servico = $sCheck->fetch();
if (!$servico) {
    jsonResponse(['ok' => false, 'erro' => 'Serviço não encontrado.'], 400);
}

// ── Verificar conflito de horário ──
// Considera a duração do serviço para evitar sobreposição
$duracao = (int)$servico['duracao_min'];
$dataHoraFim = date('Y-m-d H:i:s', strtotime($data_hora) + $duracao * 60);

$conflito = $db->prepare("
    SELECT a.id
    FROM agendamentos a
    JOIN servicos s ON s.id = a.servico_id
    WHERE a.profissional_id = ?
      AND a.status NOT IN ('cancelado')
      AND (
          -- Novo agendamento começa dentro de um existente
          (? >= a.data_hora AND ? < DATE_ADD(a.data_hora, INTERVAL s.duracao_min MINUTE))
          OR
          -- Novo agendamento termina dentro de um existente
          (? > a.data_hora AND ? <= DATE_ADD(a.data_hora, INTERVAL s.duracao_min MINUTE))
          OR
          -- Novo agendamento engloba um existente
          (? <= a.data_hora AND ? >= DATE_ADD(a.data_hora, INTERVAL s.duracao_min MINUTE))
      )
    LIMIT 1
");
$conflito->execute([
    $profissional_id,
    $data_hora, $data_hora,
    $dataHoraFim, $dataHoraFim,
    $data_hora, $dataHoraFim
]);

if ($conflito->fetch()) {
    jsonResponse(['ok' => false, 'erro' => 'Este horário não está mais disponível. Por favor, escolha outro.'], 409);
}

// ── Verificar se o mesmo cliente não tem agendamento no mesmo horário ──
$clienteConflito = $db->prepare("
    SELECT id FROM agendamentos
    WHERE usuario_id = ?
      AND data_hora = ?
      AND status NOT IN ('cancelado')
    LIMIT 1
");
$clienteConflito->execute([$usuario_id, $data_hora]);
if ($clienteConflito->fetch()) {
    jsonResponse(['ok' => false, 'erro' => 'Você já tem um agendamento neste horário.'], 409);
}

// ── Inserir agendamento ──
try {
    $ins = $db->prepare("
        INSERT INTO agendamentos (usuario_id, profissional_id, servico_id, data_hora, status, observacoes)
        VALUES (?, ?, ?, ?, 'pendente', ?)
    ");
    $ins->execute([$usuario_id, $profissional_id, $servico_id, $data_hora, $observacoes ?: null]);
    $novoId = $db->lastInsertId();

    jsonResponse([
        'ok'  => true,
        'msg' => 'Agendamento realizado com sucesso!',
        'id'  => $novoId,
        'redirect' => '../agendamentos.php?sucesso=1'
    ]);

} catch (PDOException $e) {
    // Unique constraint violation = horário já ocupado
    if ($e->getCode() === '23000') {
        jsonResponse(['ok' => false, 'erro' => 'Este horário acabou de ser reservado. Escolha outro.'], 409);
    }
    jsonResponse(['ok' => false, 'erro' => 'Erro ao salvar agendamento.'], 500);
}
