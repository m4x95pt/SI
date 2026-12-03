<?php
require_once 'bootstrap.php';

// 1. Garantir que o utilizador está autenticado e é cliente
if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'cliente') {
    header('Location: login.php');
    exit;
}

$id_cliente = (int)$_SESSION['user_id'];
$mensagem = '';
$tipo_mensagem = '';

// 2. Processar o cancelamento de uma reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_id'])) {
    $id_reserva_cancelar = (int)$_POST['cancelar_id'];

    $query_valida = "
        SELECT r.id_reserva, c.data_hora
        FROM reserva r
        JOIN concerto c ON r.id_concerto = c.id_concerto
        WHERE r.id_reserva = $1 AND r.id_cliente = $2 AND r.estado = 'ativa'
    ";
    $res_valida = pg_query_params($conn, $query_valida, array($id_reserva_cancelar, $id_cliente));

    if ($res_valida && pg_num_rows($res_valida) === 1) {
        $row_valida = pg_fetch_assoc($res_valida);
        $data_concerto = strtotime($row_valida['data_hora']);

        if ($data_concerto > time()) {
            $query_cancel = "UPDATE reserva SET estado = 'cancelada' WHERE id_reserva = $1";
            pg_query_params($conn, $query_cancel, array($id_reserva_cancelar));
            $mensagem = 'Reserva cancelada com sucesso! Os lugares foram libertados.';
            $tipo_mensagem = 'success';
        } else {
            $mensagem = 'Não é possível cancelar reservas de concertos passados.';
            $tipo_mensagem = 'danger';
        }
    } else {
        $mensagem = 'Reserva inválida ou já cancelada.';
        $tipo_mensagem = 'danger';
    }
}

// 3. Obter todas as reservas deste cliente (usando c.nome)
$query_reservas = "
    SELECT r.*, c.nome AS nome_concerto, c.data_hora, s.nome AS nome_sala
    FROM reserva r
    JOIN concerto c ON r.id_concerto = c.id_concerto
    JOIN sala s ON c.id_sala = s.id_sala
    WHERE r.id_cliente = $1
    ORDER BY c.data_hora DESC
";
$res_reservas = pg_query_params($conn, $query_reservas, array($id_cliente));
$reservas = pg_fetch_all($res_reservas) ?: [];
?>
<?php require_once 'header.php'; ?>

<div style="max-width: 950px; margin: 2rem auto;">
    <h2 style="margin-bottom: 1.5rem;">As Minhas Reservas</h2>

    <?php if (isset($_GET['sucesso'])): ?>
        <div style="background: #dcfce7; color: #15803d; padding: 0.85rem; border-radius: 4px; margin-bottom: 1.5rem;">
            Reserva efetuada com sucesso! Podes consultar aqui os detalhes.
        </div>
    <?php endif; ?>

    <?php if ($mensagem): ?>
        <div style="background: <?= $tipo_mensagem === 'success' ? '#dcfce7' : '#fee2e2' ?>; color: <?= $tipo_mensagem === 'success' ? '#15803d' : '#b91c1c' ?>; padding: 0.85rem; border-radius: 4px; margin-bottom: 1.5rem;">
            <?= htmlspecialchars($mensagem) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($reservas)): ?>
        <div style="background: white; padding: 2rem; border-radius: 8px; text-align: center; color: #64748b;">
            <p>Ainda não tens nenhuma reserva efetuada.</p>
            <p style="margin-top: 0.5rem;"><a href="index.php" style="color: #2563eb; text-decoration: underline;">Ver concertos disponíveis</a></p>
        </div>
    <?php else: ?>
        <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <thead>
                <tr style="background: #f8fafc; text-align: left; font-size: 0.9rem; color: #475569; border-bottom: 1px solid #e2e8f0;">
                    <th style="padding: 1rem;">Concerto</th>
                    <th style="padding: 1rem;">Sala</th>
                    <th style="padding: 1rem;">Data/Hora</th>
                    <th style="padding: 1rem;">Bilhetes</th>
                    <th style="padding: 1rem;">Total Pago</th>
                    <th style="padding: 1rem;">Estado</th>
                    <th style="padding: 1rem; text-align: center;">Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservas as $r):
                    $data_concerto = strtotime($r['data_hora']);
                    $eh_futuro = $data_concerto > time();
                ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 1rem; font-weight: 600; color: #1e293b;">
                            <?= htmlspecialchars($r['nome_concerto']) ?>
                        </td>
                        <td style="padding: 1rem; color: #475569;">
                            <?= htmlspecialchars($r['nome_sala']) ?>
                        </td>
                        <td style="padding: 1rem; color: #475569;">
                            <?= date('d/m/Y H:i', $data_concerto) ?>
                        </td>
                        <td style="padding: 1rem; font-size: 0.9rem;">
                            <?= (int)$r['num_bilhetes_normais'] ?> normais<br>
                            <?= (int)$r['num_bilhetes_estudante'] ?> estudantes
                        </td>
                        <td style="padding: 1rem; font-weight: bold; color: #2563eb;">
                            <?= number_format($r['valor_total'], 2, ',', '.') ?> €
                        </td>
                        <td style="padding: 1rem;">
                            <?php if ($r['estado'] === 'ativa'): ?>
                                <span style="background: #dcfce7; color: #166534; padding: 0.25rem 0.6rem; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">Ativa</span>
                            <?php else: ?>
                                <span style="background: #fee2e2; color: #991b1b; padding: 0.25rem 0.6rem; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">Cancelada</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 1rem; text-align: center;">
                            <?php if ($r['estado'] === 'ativa' && $eh_futuro): ?>
                                <form method="POST" action="reservas.php" onsubmit="return confirm('Tens a certeza que pretendes cancelar esta reserva? Os lugares serão libertados.');">
                                    <input type="hidden" name="cancelar_id" value="<?= $r['id_reserva'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" style="cursor: pointer; padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                                        Cancelar
                                    </button>
                                </form>
                            <?php elseif (!$eh_futuro): ?>
                                <span style="color: #94a3b8; font-size: 0.8rem;">Concluído</span>
                            <?php else: ?>
                                <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>