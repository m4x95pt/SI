<?php
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] != 'cliente')
{
    pagina_mensagem('info', 'Inicie sessão', 'Tem de iniciar sessão como cliente para ver esta página.',
        [['login.php', 'Login', ''], ['registo.php', 'Criar conta', 'btn-secondary']]);
}

$id_cliente = $_SESSION['user_id'];
$mensagem = "";

// Cancelar uma reserva (só reservas ativas, do próprio cliente e de concertos futuros)
if (isset($_POST['cancelar_id']))
{
    $sql = "update reserva set estado = 'cancelada'
            where id_reserva = $1 and id_cliente = $2 and estado = 'ativa'
              and id_concerto in (select id_concerto from concerto where data_hora > now())";
    $res = pg_query_params($conn, $sql, [$_POST['cancelar_id'], $id_cliente]) or die("Erro ao cancelar");
    if (pg_affected_rows($res) == 1)
    {
        $mensagem = "Reserva cancelada. Os lugares ficaram novamente disponíveis.";
    }
    else
    {
        $mensagem = "Não foi possível cancelar esta reserva.";
    }
}

$sql = "select r.id_reserva, r.num_bilhetes_normais, r.num_bilhetes_estudante, r.valor_total, r.estado,
               c.nome as concerto, c.data_hora, s.nome as sala, c.data_hora > now() as futuro
        from reserva r
        join concerto c on c.id_concerto = r.id_concerto
        join sala s on s.id_sala = c.id_sala
        where r.id_cliente = $1
        order by c.data_hora desc";
$res = pg_query_params($conn, $sql, [$id_cliente]) or die("Erro na consulta");

include 'header.php';
?>

<main>
    <h2>As Minhas Reservas</h2>

    <?php
    if ($mensagem != "")
    {
        print '<div class="alert alert-success">' . htmlspecialchars($mensagem) . '</div>';
    }

    if (pg_affected_rows($res) == 0)
    {
        print '<p>Ainda não tem reservas. <a href="index.php">Ver concertos</a></p>';
    }
    else
    {
        $reservas = pg_fetch_all($res);
    ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Concerto</th>
                    <th>Sala</th>
                    <th>Data &amp; Hora</th>
                    <th>Bilhetes (N / E)</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
            <?php
            foreach ($reservas as $r)
            {
                print '<tr>';
                print '<td>' . htmlspecialchars($r['concerto']) . '</td>';
                print '<td>' . htmlspecialchars($r['sala']) . '</td>';
                print '<td>' . $r['data_hora'] . '</td>';
                print '<td>' . $r['num_bilhetes_normais'] . ' / ' . $r['num_bilhetes_estudante'] . '</td>';
                print '<td>' . number_format($r['valor_total'], 2) . ' €</td>';
                print '<td>' . $r['estado'] . '</td>';
                print '<td>';
                if ($r['estado'] == 'ativa' && $r['futuro'] == 't')
                {
                    print '<form method="post" action="reservas.php">';
                    print '<input type="hidden" name="cancelar_id" value="' . $r['id_reserva'] . '">';
                    print '<button type="submit" class="btn btn-danger btn-sm">Cancelar</button>';
                    print '</form>';
                }
                elseif ($r['futuro'] == 'f')
                {
                    print 'Concluído';
                }
                else
                {
                    print '-';
                }
                print '</td>';
                print '</tr>';
            }
            ?>
            </tbody>
        </table>
    </div>
    <?php
    }
    ?>
</main>

<?php include 'footer.php'; pg_close($conn); ?>
