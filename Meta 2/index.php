<?php
require_once 'bootstrap.php';

$nome   = trim($_GET['nome'] ?? '');
$estilo = trim($_GET['estilo'] ?? '');

// Lugares livres = lotação da sala - bilhetes das reservas ativas do concerto.
// Só concertos futuros; os filtros são opcionais e parciais (sem distinguir maiúsculas).
$sql = "SELECT c.id_concerto, c.nome, c.estilo_musical, c.data_hora,
               c.preco_normal, c.preco_estudante, s.nome AS sala,
               s.lotacao_maxima - COALESCE(SUM(r.num_bilhetes_normais + r.num_bilhetes_estudante), 0) AS livres
        FROM concerto c
        JOIN sala s ON s.id_sala = c.id_sala
        LEFT JOIN reserva r ON r.id_concerto = c.id_concerto AND r.estado = 'ativa'
        WHERE c.data_hora > NOW()
          AND c.estado <> 'cancelado'
          AND c.nome ILIKE $1
          AND c.estilo_musical ILIKE $2
        GROUP BY c.id_concerto, s.nome, s.lotacao_maxima
        ORDER BY c.data_hora";
$res = pg_query_params($conn, $sql, ['%' . $nome . '%', '%' . $estilo . '%']);
$concertos = $res ? pg_fetch_all($res) : [];
if (!$concertos) {
    $concertos = [];
}
?>
<?php require_once 'header.php'; ?>

<main>
        <section class="search-box">
            <h2>Pesquisar concertos:</h2>
            <form class="search-form" method="get" action="index.php">
                <div>
                    <label for="nome"><b>Critério 1:</b> Nome do Concerto/ Artista</label>
                    <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($nome) ?>">
                </div>
                <div>
                    <label for="estilo"><b>Critério 2:</b> Estilo Musical</label>
                    <input type="text" id="estilo" name="estilo" value="<?= htmlspecialchars($estilo) ?>">
                </div>
                <button type="submit" class="btn btn-danger">Pesquisar</button>
            </form>
        </section>

        <h2 class="title">Concertos com lugares disponíveis</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Concerto / Artista</th>
                        <th>Estilo</th>
                        <th>Sala</th>
                        <th>Data &amp; Hora</th>
                        <th>Preço Normal</th>
                        <th>Preço Est.</th>
                        <th>Disponibilidade</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$concertos): ?>
                    <tr><td colspan="8" class="muted">Nenhum concerto encontrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($concertos as $c):
                    $livres = (int) $c['livres'];
                    $dt = new DateTime($c['data_hora']);
                    if ($livres <= 0) {
                        $classe = 'avail-out';
                        $texto = 'Esgotado (0 livres)';
                    } elseif ($livres <= 10) {
                        $classe = 'avail-low';
                        $texto = "Últimos $livres lugares!";
                    } else {
                        $classe = 'avail-ok';
                        $texto = "$livres lugares livres";
                    }
                ?>
                    <tr<?= $livres <= 0 ? ' class="row-disabled"' : '' ?>>
                        <td class="link"><?= htmlspecialchars($c['nome']) ?></td>
                        <td><span class="badge"><?= htmlspecialchars($c['estilo_musical']) ?></span></td>
                        <td><?= htmlspecialchars($c['sala']) ?></td>
                        <td><?= $dt->format('d/m/Y') ?><br>às <?= $dt->format('H:i') ?></td>
                        <td class="price"><?= number_format($c['preco_normal'], 2, '.', '') ?> €</td>
                        <td class="<?= $livres <= 0 ? 'price' : 'price-student' ?>"><?= number_format($c['preco_estudante'], 2, '.', '') ?> €</td>
                        <td><span class="avail <?= $classe ?>"><?= $texto ?></span></td>
                        <td>
                            <?php if ($livres > 0): ?>
                                <a class="btn btn-sm" href="reservar.php?id=<?= (int) $c['id_concerto'] ?>">Reservar</a>
                            <?php else: ?>
                                <span class="btn btn-sm disabled">Esgotado</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
</main>
<?php require_once 'footer.php'; ?>
<?php pg_close($conn); ?>