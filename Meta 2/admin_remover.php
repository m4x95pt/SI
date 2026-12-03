<?php
require_once 'bootstrap.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_tipo'] ?? '') !== 'admin') {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php?erro=acao');
    exit;
}

$csrf_token = $_SESSION['csrf_token'] ?? null;
$token_recebido = $_POST['csrf_token'] ?? null;
if (!is_string($csrf_token) || !is_string($token_recebido) || !hash_equals($csrf_token, $token_recebido)) {
    header('Location: admin.php?erro=csrf');
    exit;
}

$id_concerto = (int)($_POST['id_concerto'] ?? 0);
if ($id_concerto <= 0) {
    header('Location: admin.php?erro=nao_encontrado');
    exit;
}

$id_admin = (int)$_SESSION['user_id'];
$res_remover = pg_query_params(
    $conn,
    'DELETE FROM concerto c
     WHERE c.id_concerto = $1
       AND c.id_admin = $2
       AND NOT EXISTS (
           SELECT 1 FROM reserva r WHERE r.id_concerto = c.id_concerto
       )
     RETURNING c.id_concerto',
    [$id_concerto, $id_admin]
);

if (!$res_remover) {
    error_log('Falha ao remover concerto: ' . pg_last_error($conn));
    header('Location: admin.php?erro=remover');
    exit;
}

if (pg_num_rows($res_remover) === 1) {
    header('Location: admin.php?removido=1');
    exit;
}

$res_concerto = pg_query_params(
    $conn,
    'SELECT 1 FROM concerto WHERE id_concerto = $1 AND id_admin = $2',
    [$id_concerto, $id_admin]
);

if (!$res_concerto) {
    error_log('Falha ao confirmar concerto para remoção: ' . pg_last_error($conn));
    header('Location: admin.php?erro=remover');
} elseif (pg_num_rows($res_concerto) === 1) {
    header('Location: admin.php?erro=reservas');
} else {
    header('Location: admin.php?erro=nao_encontrado');
}
exit;
