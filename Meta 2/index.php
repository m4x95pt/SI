<?php
// Página principal: lista os concertos futuros e disponíveis, com pesquisa por nome e por estilo musical.
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

$nome = "";
$estilo = "";
if (isset($_GET['nome']))
{
    $nome = trim($_GET['nome']);
}
if (isset($_GET['estilo']))
{
    $estilo = trim($_GET['estilo']);
}

// Só concertos futuros e disponíveis; os dois critérios de pesquisa são opcionais
$sql = "select c.id_concerto, c.nome, c.estilo_musical, c.data_hora,
               c.preco_normal, c.preco_estudante, s.nome as sala, s.lotacao_maxima
        from concerto c
        join sala s on s.id_sala = c.id_sala
        where c.data_hora > now()
          and c.estado = 'disponivel'
          and c.nome ilike $1
          and c.estilo_musical ilike $2
        order by c.data_hora";
$res = pg_query_params($conn, $sql, ['%' . $nome . '%', '%' . $estilo . '%']) or die("Erro na consulta");

include 'header.php';
?>

<main>
    <section class="search-box">
        <h2>Pesquisar concertos:</h2>
        <form class="search-form" method="get" action="index.php">
            <div>
                <label for="nome"><b>Critério 1:</b> Nome do Concerto/ Artista</label>
                <input type="text" id="nome" name="nome" value="<?php print htmlspecialchars($nome); ?>">
            </div>
            <div>
                <label for="estilo"><b>Critério 2:</b> Estilo Musical</label>
                <input type="text" id="estilo" name="estilo" value="<?php print htmlspecialchars($estilo); ?>">
            </div>
            <button type="submit" class="btn btn-danger">Pesquisar</button>
        </form>
    </section>

    <h2>Concertos disponíveis para reserva</h2>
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
                    <th>Lugares livres</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if (pg_affected_rows($res) == 0)
            {
                print '<tr><td colspan="8">Nenhum concerto encontrado.</td></tr>';
            }
            else
            {
                $concertos = pg_fetch_all($res);
                foreach ($concertos as $c)
                {
                    $livres = $c['lotacao_maxima'] - lugares_ocupados($conn, $c['id_concerto']);
                    print '<tr>';
                    print '<td>' . htmlspecialchars($c['nome']) . '</td>';
                    print '<td>' . htmlspecialchars($c['estilo_musical']) . '</td>';
                    print '<td>' . htmlspecialchars($c['sala']) . '</td>';
                    print '<td>' . $c['data_hora'] . '</td>';
                    print '<td>' . number_format($c['preco_normal'], 2) . ' €</td>';
                    print '<td>' . number_format($c['preco_estudante'], 2) . ' €</td>';
                    if ($livres > 0)
                    {
                        print '<td>' . $livres . '</td>';
                        print '<td><a class="btn btn-sm" href="reservar.php?id=' . $c['id_concerto'] . '">Reservar</a></td>';
                    }
                    else
                    {
                        print '<td>Esgotado</td>';
                        print '<td>-</td>';
                    }
                    print '</tr>';
                }
            }
            ?>
            </tbody>
        </table>
    </div>
</main>

</div> <!-- Fecha a div .container -->
</body>
</html>
<?php pg_close($conn); ?>
