<?php
include 'admin_auth.php';

$id = (int) ($_GET['id'] ?? 0);
$concerto = pg_fetch_assoc(pg_query_params($conn,
    "SELECT nome, data_hora FROM concerto WHERE id_concerto = $1 AND id_admin = $2", [$id, $id_admin]));
if (!$concerto) {
    header('Location: admin.php?erro=' . urlencode('Concerto não encontrado.'));
    exit;
}

$reservas = pg_fetch_all(pg_query_params($conn,
    "SELECT r.id_reserva, r.num_bilhetes_normais, r.num_bilhetes_estudante, r.valor_total,
            r.data_hora_reserva, r.estado, cl.nome AS cliente, cl.email
       FROM reserva r JOIN cliente cl ON cl.id_cliente = r.id_cliente
      WHERE r.id_concerto = $1
      ORDER BY r.data_hora_reserva DESC", [$id])) ?: [];

$titulo = 'Reservas';
include 'admin_cabecalho.php';
?>
    <main>
        <section class="section-head">
            <div>
                <h2>Reservas: <?= htmlspecialchars($concerto['nome']) ?></h2>
                <p><?= (new DateTime($concerto['data_hora']))->format('d/m/Y \à\s H:i') ?></p>
            </div>
            <a class="btn btn-secondary" href="admin.php">Voltar</a>
        </section>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Ref.</th>
                        <th>Cliente</th>
                        <th>Bilhetes</th>
                        <th>Total</th>
                        <th>Reservado em</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$reservas): ?>
                    <tr><td colspan="6" class="muted">Este concerto ainda não tem reservas.</td></tr>
                <?php endif; ?>
                <?php foreach ($reservas as $r): ?>
                    <tr>
                        <td class="mono muted">#RES-<?= str_pad($r['id_reserva'], 3, '0', STR_PAD_LEFT) ?></td>
                        <td><strong><?= htmlspecialchars($r['cliente']) ?></strong><br><small class="muted"><?= htmlspecialchars($r['email']) ?></small></td>
                        <td><?= (int) $r['num_bilhetes_normais'] ?> Normal + <?= (int) $r['num_bilhetes_estudante'] ?> Est.</td>
                        <td class="total"><?= number_format($r['valor_total'], 2, '.', '') ?> €</td>
                        <td><?= (new DateTime($r['data_hora_reserva']))->format('d/m/Y H:i') ?></td>
                        <td><span class="status <?= $r['estado'] === 'ativa' ? 'status-active' : 'status-cancelled' ?>"><?= $r['estado'] === 'ativa' ? 'Ativa' : 'Cancelada' ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
<?php include 'admin_rodape.php'; pg_close($conn); ?>
