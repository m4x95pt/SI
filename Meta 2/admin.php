<?php
require_once 'bootstrap.php';

// 1. Proteção de Acesso: Apenas Administradores podem aceder
if (!isset($_SESSION['user_id']) || ($_SESSION['user_tipo'] ?? '') !== 'admin') {
    header('Location: admin_login.php');
    exit;
}

$id_admin = (int)$_SESSION['user_id'];
$mensagem = '';
$tipo_mensagem = '';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Cancelar Concerto (Ação do Administrador)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_concerto_id'])) {
    $token_recebido = $_POST['csrf_token'] ?? null;
    if (!is_string($token_recebido) || !hash_equals($csrf_token, $token_recebido)) {
        $mensagem = 'Ação inválida. Atualiza a página e tenta novamente.';
        $tipo_mensagem = 'danger';
    } elseif (!pg_query($conn, 'BEGIN')) {
        error_log('Falha ao iniciar cancelamento de concerto: ' . pg_last_error($conn));
        $mensagem = 'Erro ao cancelar o concerto e as reservas associadas.';
        $tipo_mensagem = 'danger';
    } else {
        $id_concerto_cancelar = (int)$_POST['cancelar_concerto_id'];
        $query_cancel = "UPDATE concerto SET estado = 'cancelado' WHERE id_concerto = $1";
        $res_cancel = pg_query_params($conn, $query_cancel . ' AND id_admin = $2', [$id_concerto_cancelar, $id_admin]);

        if (!$res_cancel) {
            error_log('Falha ao cancelar concerto: ' . pg_last_error($conn));
            pg_query($conn, 'ROLLBACK');
            $mensagem = 'Erro ao cancelar o concerto e as reservas associadas.';
            $tipo_mensagem = 'danger';
        } elseif (pg_affected_rows($res_cancel) !== 1) {
            pg_query($conn, 'ROLLBACK');
            $mensagem = 'Concerto não encontrado ou sem permissão para o cancelar.';
            $tipo_mensagem = 'danger';
        } else {
            $res_reservas = pg_query_params(
                $conn,
                "UPDATE reserva SET estado = 'cancelada' WHERE id_concerto = $1",
                [$id_concerto_cancelar]
            );

            if (!$res_reservas) {
                error_log('Falha ao cancelar reservas: ' . pg_last_error($conn));
                pg_query($conn, 'ROLLBACK');
                $mensagem = 'Erro ao cancelar o concerto e as reservas associadas.';
                $tipo_mensagem = 'danger';
            } elseif (pg_query($conn, 'COMMIT')) {
                $mensagem = 'Concerto cancelado com sucesso.';
                $tipo_mensagem = 'success';
            } else {
                error_log('Falha ao confirmar cancelamento: ' . pg_last_error($conn));
                pg_query($conn, 'ROLLBACK');
                $mensagem = 'Erro ao cancelar o concerto e as reservas associadas.';
                $tipo_mensagem = 'danger';
            }
        }
    }
}

if (isset($_GET['sucesso'])) {
    $mensagem = 'Concerto guardado com sucesso.';
    $tipo_mensagem = 'success';
} elseif (isset($_GET['removido'])) {
    $mensagem = 'Concerto removido com sucesso.';
    $tipo_mensagem = 'success';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'cancelado') {
    $mensagem = 'Concerto cancelado. As reservas ativas foram canceladas.';
    $tipo_mensagem = 'success';
} elseif (isset($_GET['erro'])) {
    $erros = [
        'reservas' => 'Não é possível remover um concerto com reservas associadas. Cancela-o para preservar o histórico.',
        'nao_encontrado' => 'O concerto selecionado não foi encontrado.',
        'csrf' => 'Ação inválida. Atualiza a página e tenta novamente.',
        'remover' => 'Não foi possível remover o concerto.',
        'cancelar' => 'Não foi possível cancelar o concerto e as reservas associadas.',
        'acao' => 'Ação inválida.',
    ];
    $codigo_erro = $_GET['erro'];
    $mensagem = is_string($codigo_erro) ? ($erros[$codigo_erro] ?? 'Ocorreu um erro ao processar o pedido.') : 'Ocorreu um erro ao processar o pedido.';
    $tipo_mensagem = 'danger';
}

// Concerto selecionado para ver reservas em detalhe
$concerto_selecionado = isset($_GET['ver_reservas']) ? (int)$_GET['ver_reservas'] : 0;

// Dados de lotação e reservas agregados sem duplicar os totais por causa das avaliações.
$query_concertos = "
    SELECT c.*, s.nome AS nome_sala, s.lotacao_maxima,
           COALESCE(r.total_bilhetes_vendidos, 0) AS total_bilhetes_vendidos,
           COALESCE(r.total_reservas, 0) AS total_reservas,
           COALESCE(av.total_avaliacoes, 0) AS total_avaliacoes,
           av.media_avaliacoes
    FROM concerto c
    JOIN sala s ON s.id_sala = c.id_sala
    LEFT JOIN (
        SELECT id_concerto,
               SUM(CASE WHEN estado = 'ativa' THEN num_bilhetes_normais + num_bilhetes_estudante ELSE 0 END) AS total_bilhetes_vendidos,
               COUNT(*) AS total_reservas
        FROM reserva
        GROUP BY id_concerto
    ) r ON r.id_concerto = c.id_concerto
    LEFT JOIN (
        SELECT r.id_concerto,
               COUNT(a.nota) AS total_avaliacoes,
               ROUND(AVG(a.nota)::numeric, 1) AS media_avaliacoes
        FROM reserva r
        JOIN avaliacao a ON a.id_avaliacao = r.id_avaliacao
        GROUP BY r.id_concerto
    ) av ON av.id_concerto = c.id_concerto
    WHERE c.id_admin = $1
    ORDER BY c.data_hora DESC
";
$res_concertos = pg_query_params($conn, $query_concertos, [$id_admin]);
$concertos = ($res_concertos && pg_num_rows($res_concertos) > 0) ? pg_fetch_all($res_concertos) : [];

// Se o admin clicou em "Ver Reservas" de um concerto específico:
$reservas_detalhe = [];
$nome_concerto_detalhe = '';
if ($concerto_selecionado > 0) {
    $query_detalhe = "
        SELECT r.*, cl.nome AS nome_cliente, cl.email AS email_cliente
        FROM reserva r
        JOIN cliente cl ON r.id_cliente = cl.id_cliente
        JOIN concerto c ON c.id_concerto = r.id_concerto
        WHERE r.id_concerto = $1 AND c.id_admin = $2
        ORDER BY r.data_hora_reserva DESC
    ";
    $res_det = pg_query_params($conn, $query_detalhe, [$concerto_selecionado, $id_admin]);
    $reservas_detalhe = ($res_det && pg_num_rows($res_det) > 0) ? pg_fetch_all($res_det) : [];

    $res_nc = pg_query_params($conn, "SELECT nome FROM concerto WHERE id_concerto = $1 AND id_admin = $2", [$concerto_selecionado, $id_admin]);
    if ($res_nc && pg_num_rows($res_nc) > 0) {
        $nome_concerto_detalhe = pg_fetch_result($res_nc, 0, 'nome');
    }
}
?>
<?php require_once 'header.php'; ?>

<main>
    <section class="section-head">
        <div>
            <h2>Gestão dos meus concertos</h2>
            <p>Visualiza, atualiza e gere as reservas dos concertos criados por ti.</p>
        </div>
        <a class="btn btn-danger" href="admin_concerto.php">Adicionar novo Concerto</a>
    </section>

    <?php if ($mensagem): ?>
        <div class="alert <?= $tipo_mensagem === 'success' ? 'alert-success' : 'alert-error' ?>" role="status">
            <?= htmlspecialchars($mensagem) ?>
        </div>
    <?php endif; ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Concerto</th>
                    <th>Sala</th>
                    <th>Data &amp; Hora</th>
                    <th>Preços (N / E)</th>
                    <th>Lotação &amp; Ocupação</th>
                    <th>Média Avaliações</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$concertos): ?>
                    <tr><td colspan="7" class="muted">Nenhum concerto registado.</td></tr>
                <?php else: ?>
                    <?php foreach ($concertos as $c):
                        $lotacao = (int)$c['lotacao_maxima'];
                        $vendidos = (int)$c['total_bilhetes_vendidos'];
                        $taxa = $lotacao > 0 ? min(100, round(($vendidos / $lotacao) * 100)) : 0;
                    ?>
                        <tr<?= $c['estado'] === 'cancelado' ? ' class="row-disabled"' : '' ?>>
                            <td>
                                <strong><?= htmlspecialchars($c['nome']) ?></strong><br>
                                <small class="muted">Estilo: <?= htmlspecialchars($c['estilo_musical']) ?></small>
                                <?php if ($c['estado'] === 'cancelado'): ?>
                                    <br><span class="status status-cancelled">Cancelado</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($c['nome_sala']) ?></td>
                            <td><?= date('d/m/Y', strtotime($c['data_hora'])) ?><br><?= date('H:i', strtotime($c['data_hora'])) ?></td>
                            <td class="mono"><?= number_format((float)$c['preco_normal'], 2, ',', '.') ?> € / <?= number_format((float)$c['preco_estudante'], 2, ',', '.') ?> €</td>
                            <td>
                                <?= $vendidos ?> / <?= $lotacao ?> vendidos
                                <div class="progress"><span style="width: <?= $taxa ?>%"></span></div>
                            </td>
                            <td>
                                <?php if ((int)$c['total_avaliacoes'] > 0): ?>
                                    <span class="stars">★</span>
                                    <strong class="stars"><?= number_format((float)$c['media_avaliacoes'], 1, ',', '.') ?></strong>
                                    <span class="muted">(<?= (int)$c['total_avaliacoes'] ?> notas)</span>
                                <?php else: ?>
                                    <span class="muted">Sem avaliações</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <a class="btn btn-sm btn-outline" href="admin.php?ver_reservas=<?= (int)$c['id_concerto'] ?>">Reservas</a>
                                <a class="btn btn-sm btn-outline-primary" href="admin_concerto.php?id=<?= (int)$c['id_concerto'] ?>">Editar</a>
                                <?php if ($c['estado'] !== 'cancelado'): ?>
                                    <form method="POST" action="admin.php" style="display: inline;" onsubmit="return confirm('Cancelar este concerto e todas as reservas associadas?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                        <input type="hidden" name="cancelar_concerto_id" value="<?= (int)$c['id_concerto'] ?>">
                                        <button type="submit" class="btn btn-sm btn-warning">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ((int)$c['total_reservas'] === 0): ?>
                                    <form method="POST" action="admin_remover.php" style="display: inline;" onsubmit="return confirm('Remover definitivamente este concerto?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                        <input type="hidden" name="id_concerto" value="<?= (int)$c['id_concerto'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remover</button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" disabled title="Cancele o concerto para preservar as reservas">Remover</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($concerto_selecionado > 0): ?>
        <section class="card" style="max-width: none; margin-top: 2rem;">
            <div class="section-head">
                <div>
                    <h2>Reservas: <?= htmlspecialchars($nome_concerto_detalhe) ?></h2>
                </div>
                <a class="btn btn-secondary" href="admin.php">Fechar reservas</a>
            </div>

            <?php if (!$reservas_detalhe): ?>
                <p class="muted">Ainda não existem reservas para este concerto.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Email</th>
                                <th>Bilhetes (N / E)</th>
                                <th>Total</th>
                                <th>Data da Reserva</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservas_detalhe as $rd): ?>
                                <tr>
                                    <td><?= htmlspecialchars($rd['nome_cliente']) ?></td>
                                    <td><?= htmlspecialchars($rd['email_cliente']) ?></td>
                                    <td><?= (int)$rd['num_bilhetes_normais'] ?> / <?= (int)$rd['num_bilhetes_estudante'] ?></td>
                                    <td class="mono"><?= number_format((float)$rd['valor_total'], 2, ',', '.') ?> €</td>
                                    <td><?= date('d/m/Y H:i', strtotime($rd['data_hora_reserva'])) ?></td>
                                    <td><span class="status <?= $rd['estado'] === 'ativa' ? 'status-active' : 'status-cancelled' ?>"><?= ucfirst($rd['estado']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<?php require_once 'footer.php'; ?>