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

// Avaliar um concerto (nota de 1 a 5): só reservas ativas, do próprio cliente, de concertos já realizados e ainda sem avaliação
if (isset($_POST['avaliar_id']) && isset($_POST['nota']))
{
    $nota = $_POST['nota'];
    $comentario = "";
    if (isset($_POST['comentario']))
    {
        $comentario = trim($_POST['comentario']);
    }

    $sql = "select r.id_reserva
            from reserva r
            join concerto c on c.id_concerto = r.id_concerto
            where r.id_reserva = $1 and r.id_cliente = $2 and r.estado = 'ativa'
              and r.id_avaliacao is null
              and c.data_hora < now() and c.estado <> 'cancelado'";
    $res = pg_query_params($conn, $sql, [$_POST['avaliar_id'], $id_cliente]) or die("Erro na consulta");

    if (pg_affected_rows($res) == 0)
    {
        $mensagem = "Não é possível avaliar esta reserva.";
    }
    elseif (!is_numeric($nota) || $nota < 1 || $nota > 5)
    {
        $mensagem = "A nota deve ser um valor de 1 a 5.";
    }
    elseif (strlen($comentario) > 300)
    {
        $mensagem = "O comentário pode ter no máximo 300 caracteres.";
    }
    else
    {
        $res = pg_query_params($conn, "insert into avaliacao (nota, comentario, data_avaliacao, id_reserva)
                                       values ($1, $2, now(), $3) returning id_avaliacao",
            [$nota, $comentario, $_POST['avaliar_id']]) or die("Erro ao guardar a avaliação");
        $avaliacao = pg_fetch_assoc($res);
        pg_query_params($conn, "update reserva set id_avaliacao = $1 where id_reserva = $2",
            [$avaliacao['id_avaliacao'], $_POST['avaliar_id']]) or die("Erro ao guardar a avaliação");
        $mensagem = "Obrigado! A sua avaliação foi registada.";
    }
}

$sql = "select r.id_reserva, r.id_avaliacao, r.num_bilhetes_normais, r.num_bilhetes_estudante, r.valor_total, r.estado,
               c.nome as concerto, c.estado as estado_concerto, c.data_hora, s.nome as sala, c.data_hora > now() as futuro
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
                elseif ($r['estado'] == 'ativa' && $r['estado_concerto'] != 'cancelado' && $r['id_avaliacao'] == null)
                {
                    // Concerto já realizado e ainda sem avaliação
                    print '<form class="rating-form" method="post" action="reservas.php">';
                    print '<input type="hidden" name="avaliar_id" value="' . $r['id_reserva'] . '">';
                    print '<select name="nota">';
                    print '<option value="5">5 - Excelente</option><option value="4">4 - Muito bom</option>';
                    print '<option value="3">3 - Bom</option><option value="2">2 - Razoável</option><option value="1">1 - Fraco</option>';
                    print '</select>';
                    print '<input type="text" name="comentario" maxlength="300" placeholder="Comentário (opcional)">';
                    print '<button type="submit" class="btn btn-sm">Avaliar</button>';
                    print '</form>';
                }
                elseif ($r['estado'] == 'ativa' && $r['estado_concerto'] != 'cancelado')
                {
                    $res_av = pg_query_params($conn, "select nota from avaliacao where id_avaliacao = $1", [$r['id_avaliacao']]) or die("Erro na consulta");
                    $av = pg_fetch_assoc($res_av);
                    print '<span class="stars">';
                    for ($i = 0; $i < $av['nota']; $i++)
                    {
                        print '★';
                    }
                    print '</span> Avaliado (' . $av['nota'] . '/5)';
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
