<?php
require_once 'admin_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php?erro=acao');
    exit;
}

$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    header('Location: admin.php?erro=csrf');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$res_concerto = pg_query_params(
    $conn,
    "SELECT estado, data_hora <= LOCALTIMESTAMP AS passado
       FROM concerto
      WHERE id_concerto = $1 AND id_admin = $2",
    [$id, $id_admin]
);
$c = $res_concerto ? pg_fetch_assoc($res_concerto) : false;

if (!$c) {
    if (!$res_concerto) {
        error_log('Falha ao procurar concerto para cancelamento: ' . pg_last_error($conn));
        header('Location: admin.php?erro=cancelar');
    } else {
        header('Location: admin.php?erro=nao_encontrado');
    }
    exit;
}

if ($c['estado'] !== 'disponivel' || $c['passado'] === 't') {
    header('Location: admin.php?erro=acao');
    exit;
}

if (!pg_query($conn, 'BEGIN')) {
    error_log('Falha ao iniciar cancelamento: ' . pg_last_error($conn));
    header('Location: admin.php?erro=cancelar');
    exit;
}

$res_update = pg_query_params(
    $conn,
    "UPDATE concerto SET estado = 'cancelado' WHERE id_concerto = $1 AND id_admin = $2",
    [$id, $id_admin]
);
$res_reservas = $res_update
    ? pg_query_params($conn, "UPDATE reserva SET estado = 'cancelada' WHERE id_concerto = $1 AND estado = 'ativa'", [$id])
    : false;

if (!$res_update || !$res_reservas) {
    error_log('Falha ao cancelar concerto: ' . pg_last_error($conn));
    pg_query($conn, 'ROLLBACK');
    header('Location: admin.php?erro=cancelar');
} elseif (pg_query($conn, 'COMMIT')) {
    header('Location: admin.php?msg=cancelado');
} else {
    error_log('Falha ao confirmar cancelamento: ' . pg_last_error($conn));
    pg_query($conn, 'ROLLBACK');
    header('Location: admin.php?erro=cancelar');
}
exit;
