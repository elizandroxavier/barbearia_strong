<?php
require_once '../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

$profissional_id = (int)($_GET['profissional_id'] ?? 0);
$data            = sanitize($_GET['data']          ?? '');
$duracao         = (int)($_GET['duracao']           ?? 30);

if (!$profissional_id || !$data) {
    jsonResponse(['ok' => false, 'erro' => 'Parâmetros inválidos.'], 400);
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
    jsonResponse(['ok' => false, 'erro' => 'Data inválida.'], 400);
}

if ($data < date('Y-m-d')) {
    jsonResponse(['ok' => false, 'horarios' => []]);
}

$db = getDB();

// Buscar agendamentos existentes do profissional nesta data
$stmt = $db->prepare("
    SELECT a.data_hora, s.duracao_min
    FROM agendamentos a
    JOIN servicos s ON s.id = a.servico_id
    WHERE a.profissional_id = ?
      AND DATE(a.data_hora) = ?
      AND a.status NOT IN ('cancelado')
    ORDER BY a.data_hora
");
$stmt->execute([$profissional_id, $data]);
$ocupados = $stmt->fetchAll();

// Montar array de intervalos ocupados (início, fim em timestamp)
$blocos_ocupados = [];
foreach ($ocupados as $ag) {
    $inicio = strtotime($ag['data_hora']);
    $fim    = $inicio + ($ag['duracao_min'] * 60);
    $blocos_ocupados[] = ['inicio' => $inicio, 'fim' => $fim];
}

$horaInicio = HORA_INICIO;
$horaFim    = HORA_FIM;
$intervalo  = INTERVALO; 

$horarios = [];
$agora    = time();

for ($h = $horaInicio; $h < $horaFim; $h++) {
    for ($m = 0; $m < 60; $m += $intervalo) {
        $slotStr   = sprintf('%s %02d:%02d:00', $data, $h, $m);
        $slotStart = strtotime($slotStr);
        $slotEnd   = $slotStart + ($duracao * 60);

        // Horário já passou
        if ($slotStart <= $agora) continue;

        // O slot + duração do serviço extrapola o horário de fechamento
        $fechamento = strtotime(sprintf('%s %02d:00:00', $data, $horaFim));
        if ($slotEnd > $fechamento) continue;

        // Verificar conflito com agendamentos existentes
        $disponivel = true;
        foreach ($blocos_ocupados as $bloco) {
            // Sobreposição: os intervalos se tocam
            if ($slotStart < $bloco['fim'] && $slotEnd > $bloco['inicio']) {
                $disponivel = false;
                break;
            }
        }

        $horarios[] = [
            'hora'       => sprintf('%02d:%02d', $h, $m),
            'disponivel' => $disponivel,
        ];
    }
}

jsonResponse(['ok' => true, 'horarios' => $horarios]);
