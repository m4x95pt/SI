<?php
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

// Só administradores com sessão iniciada
if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] != 'admin')
{
    pagina_mensagem('info', 'Acesso reservado', 'Esta área é só para administradores. Inicie sessão para continuar.',
        [['admin_login.php', 'Login de administrador', ''], ['index.php', 'Página inicial', 'btn-secondary']]);
}

$id_admin = $_SESSION['user_id'];
$mensagem = "";

// Remover concerto (só se não tiver reservas)
if (isset($_POST['remover_id']))
{
    $res = pg_query_params($conn, "select count(*) as n from reserva r join concerto c on c.id_concerto = r.id_concerto
                                   where r.id_concerto = $1 and c.id_admin = $2",
        [$_POST['remover_id'], $id_admin]) or die("Erro na consulta");
    $linha = pg_fetch_assoc($res);
    if ($linha['n'] > 0)
    {
        $mensagem = "Não é possível remover um concerto com reservas. Cancele-o.";
    }
    else
    {
        $res = pg_query_params($conn, "delete from concerto where id_concerto = $1 and id_admin = $2",
            [$_POST['remover_id'], $id_admin]) or die("Erro ao remover");
        if (pg_affected_rows($res) == 1)
        {
            $mensagem = "Concerto removido.";
        }
        else
        {
            $mensagem = "Concerto não encontrado.";
        }
    }
}

// Cancelar concerto: cancela também as reservas ativas desse concerto
if (isset($_POST['cancelar_id']))
{
    $res = pg_query_params($conn, "update concerto set estado = 'cancelado' where id_concerto = $1 and id_admin = $2",
        [$_POST['cancelar_id'], $id_admin]) or die("Erro ao cancelar");
    if (pg_affected_rows($res) == 1)
    {
        pg_query_params($conn, "update reserva set estado = 'cancelada' where id_concerto = $1 and estado = 'ativa'",
            [$_POST['cancelar_id']]) or die("Erro ao cancelar reservas");
        $mensagem = "Concerto cancelado. As reservas ativas foram canceladas.";
    }
    else
    {
        $mensagem = "Concerto não encontrado.";
    }
}

if (isset($_GET['sucesso']))
{
    $mensagem = "Concerto guardado com sucesso.";
}

$sql = "select c.id_concerto, c.nome, c.estilo_musical, c.data_hora, c.preco_normal, c.preco_estudante,
               c.estado, s.nome as sala, s.lotacao_maxima
        from concerto c
        join sala s on s.id_sala = c.id_sala
        where c.id_admin = $1
        order by c.data_hora desc";
$res = pg_query_params($conn, $sql, [$id_admin]) or die("Erro na consulta");

// Reservas de um concerto (botão "Reservas")
$reservas_concerto = "";
if (isset($_GET['ver_reservas']))
{
    $res_c = pg_query_params($conn, "select nome from concerto where id_concerto = $1 and id_admin = $2",
        [$_GET['ver_reservas'], $id_admin]) or die("Erro na consulta");
    if (pg_affected_rows($res_c) == 1)
    {
        $reservas_concerto = pg_fetch_assoc($res_c);
        $sql = "select r.id_avaliacao, r.num_bilhetes_normais, r.num_bilhetes_estudante, r.valor_total, r.data_hora_reserva, r.estado,
                       cl.nome as cliente, cl.email
                from reserva r
                join cliente cl on cl.id_cliente = r.id_cliente
                where r.id_concerto = $1
                order by r.data_hora_reserva desc";
        $res_r = pg_query_params($conn, $sql, [$_GET['ver_reservas']]) or die("Erro na consulta");
    }
}

include 'header.php';
?>

<main>
    <section class="section-head">
        <h2>Gestão dos meus concertos</h2>
        <a class="btn btn-danger" href="admin_concerto.php">Adicionar novo Concerto</a>
    </section>

    <?php
    if ($mensagem != "")
    {
        print '<div class="alert alert-success">' . htmlspecialchars($mensagem) . '</div>';
    }
    ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Concerto</th>
                    <th>Sala</th>
                    <th>Data &amp; Hora</th>
                    <th>Preços (N / E)</th>
                    <th>Ocupação</th>
                    <th>Média Avaliações</th>
                    <th>Estado</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if (pg_affected_rows($res) == 0)
            {
                print '<tr><td colspan="8">Nenhum concerto registado.</td></tr>';
            }
            else
            {
                $concertos = pg_fetch_all($res);
                foreach ($concertos as $c)
                {
                    $id = $c['id_concerto'];
                    $vendidos = lugares_ocupados($conn, $id);

                    // Média das avaliações (extra)
                    $res_av = pg_query_params($conn, "select avg(a.nota) as media, count(a.nota) as n
                                                      from avaliacao a
                                                      join reserva r on r.id_reserva = a.id_reserva
                                                      where r.id_concerto = $1", [$id]) or die("Erro na consulta");
                    $av = pg_fetch_assoc($res_av);

                    print '<tr>';
                    print '<td>' . htmlspecialchars($c['nome']) . '<br>Estilo: ' . htmlspecialchars($c['estilo_musical']) . '</td>';
                    print '<td>' . htmlspecialchars($c['sala']) . '</td>';
                    print '<td>' . $c['data_hora'] . '</td>';
                    print '<td>' . number_format($c['preco_normal'], 2) . ' € / ' . number_format($c['preco_estudante'], 2) . ' €</td>';
                    print '<td>' . $vendidos . ' / ' . $c['lotacao_maxima'] . '</td>';
                    if ($av['n'] > 0)
                    {
                        print '<td>' . number_format($av['media'], 1) . ' (' . $av['n'] . ' notas)</td>';
                    }
                    else
                    {
                        print '<td>Sem avaliações</td>';
                    }
                    print '<td>' . $c['estado'] . '</td>';
                    print '<td>';
                    print '<a class="btn btn-sm" href="admin.php?ver_reservas=' . $id . '">Reservas</a> ';
                    print '<a class="btn btn-sm" href="admin_concerto.php?id=' . $id . '">Editar</a> ';
                    if ($c['estado'] == 'disponivel')
                    {
                        print '<form method="post" action="admin.php" style="display: inline;">';
                        print '<input type="hidden" name="cancelar_id" value="' . $id . '">';
                        print '<button type="submit" class="btn btn-sm btn-warning">Cancelar</button>';
                        print '</form> ';
                    }
                    print '<form method="post" action="admin.php" style="display: inline;">';
                    print '<input type="hidden" name="remover_id" value="' . $id . '">';
                    print '<button type="submit" class="btn btn-sm btn-danger">Remover</button>';
                    print '</form>';
                    print '</td>';
                    print '</tr>';
                }
            }
            ?>
            </tbody>
        </table>
    </div>

    <?php
    if ($reservas_concerto != "")
    {
        print '<h2>Reservas: ' . htmlspecialchars($reservas_concerto['nome']) . '</h2>';
        if (pg_affected_rows($res_r) == 0)
        {
            print '<p>Este concerto ainda não tem reservas.</p>';
        }
        else
        {
            $reservas = pg_fetch_all($res_r);
    ?>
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
                    <th>Avaliação</th>
                </tr>
            </thead>
            <tbody>
            <?php
            foreach ($reservas as $r)
            {
                print '<tr>';
                print '<td>' . htmlspecialchars($r['cliente']) . '</td>';
                print '<td>' . htmlspecialchars($r['email']) . '</td>';
                print '<td>' . $r['num_bilhetes_normais'] . ' / ' . $r['num_bilhetes_estudante'] . '</td>';
                print '<td>' . number_format($r['valor_total'], 2) . ' €</td>';
                print '<td>' . $r['data_hora_reserva'] . '</td>';
                print '<td>' . $r['estado'] . '</td>';
                if ($r['id_avaliacao'] == null)
                {
                    print '<td>-</td>';
                }
                else
                {
                    $res_av = pg_query_params($conn, "select nota from avaliacao where id_avaliacao = $1", [$r['id_avaliacao']]) or die("Erro na consulta");
                    $av = pg_fetch_assoc($res_av);
                    print '<td><span class="stars">';
                    for ($i = 0; $i < $av['nota']; $i++)
                    {
                        print '★';
                    }
                    print '</span> ' . $av['nota'] . '/5</td>';
                }
                print '</tr>';
            }
            ?>
            </tbody>
        </table>
    </div>
    <?php
        }
    }
    ?>
</main>

<?php include 'footer.php'; pg_close($conn); ?>
