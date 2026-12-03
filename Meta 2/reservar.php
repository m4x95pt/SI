<?php
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

// Só clientes com sessão iniciada podem reservar
if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] != 'cliente')
{
    pagina_mensagem('info', 'Inicie sessão', 'Tem de iniciar sessão como cliente para ver esta página.',
        [['login.php', 'Login', ''], ['registo.php', 'Criar conta', 'btn-secondary']]);
}

if (!isset($_GET['id']) || !is_numeric($_GET['id']))
{
    pagina_mensagem('erro', 'Concerto inválido', 'O concerto que procura não existe.',
        [['index.php', 'Ver concertos', '']]);
}
$id_concerto = $_GET['id'];

$sql = "select c.nome, c.data_hora, c.preco_normal, c.preco_estudante, s.nome as sala, s.lotacao_maxima
        from concerto c
        join sala s on s.id_sala = c.id_sala
        where c.id_concerto = $1 and c.estado = 'disponivel' and c.data_hora > now()";
$res = pg_query_params($conn, $sql, [$id_concerto]) or die("Erro na consulta");
if (pg_affected_rows($res) == 0)
{
    pagina_mensagem('erro', 'Concerto indisponível', 'Este concerto não foi encontrado ou já não está disponível.',
        [['index.php', 'Ver concertos', '']]);
}
$concerto = pg_fetch_assoc($res);

$livres = $concerto['lotacao_maxima'] - lugares_ocupados($conn, $id_concerto);

$erro = "";

if (isset($_POST['normais']) && isset($_POST['estudante']))
{
    $normais = $_POST['normais'];
    $estudante = $_POST['estudante'];

    if (!is_numeric($normais) || !is_numeric($estudante) || $normais < 0 || $estudante < 0)
    {
        $erro = "Quantidades inválidas.";
    }
    elseif ($normais + $estudante == 0)
    {
        $erro = "Tem de escolher pelo menos 1 bilhete.";
    }
    elseif ($normais + $estudante > $livres)
    {
        $erro = "Não há lugares suficientes. Apenas restam " . $livres . " lugares.";
    }
    else
    {
        // O valor total é calculado pelo sistema e guardado com a reserva
        $total = $normais * $concerto['preco_normal'] + $estudante * $concerto['preco_estudante'];

        $sql = "insert into reserva (num_bilhetes_normais, num_bilhetes_estudante, valor_total, data_hora_reserva, estado, id_cliente, id_concerto)
                values ($1, $2, $3, now(), 'ativa', $4, $5)";
        pg_query_params($conn, $sql, [$normais, $estudante, $total, $_SESSION['user_id'], $id_concerto]) or die("Erro ao guardar a reserva");

        pagina_mensagem('sucesso', 'Reserva efetuada', 'Total a pagar: ' . number_format($total, 2) . ' €. Obrigado!',
            [['reservas.php', 'Ver as minhas reservas', ''], ['index.php', 'Ver mais concertos', 'btn-secondary']]);
    }
}

include 'header.php';
?>

<main>
    <h2>Efetuar Reserva</h2>

    <div class="card">
        <h3><?php print htmlspecialchars($concerto['nome']); ?></h3>
        <p><strong>Sala:</strong> <?php print htmlspecialchars($concerto['sala']); ?></p>
        <p><strong>Data &amp; Hora:</strong> <?php print $concerto['data_hora']; ?></p>
        <p><strong>Preço Normal:</strong> <?php print number_format($concerto['preco_normal'], 2); ?> €</p>
        <p><strong>Preço Estudante:</strong> <?php print number_format($concerto['preco_estudante'], 2); ?> €</p>
        <p><strong>Lugares disponíveis:</strong> <?php print $livres; ?></p>
    </div>

    <?php
    if ($erro != "")
    {
        print '<div class="alert alert-error">' . htmlspecialchars($erro) . '</div>';
    }

    if ($livres <= 0)
    {
        print '<div class="alert alert-error">Concerto esgotado.</div>';
    }
    else
    {
    ?>
    <form class="card" method="post" action="reservar.php?id=<?php print $id_concerto; ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="normais">Bilhetes Normais (<?php print number_format($concerto['preco_normal'], 2); ?> € cada)</label>
                <input type="number" id="normais" name="normais" min="0" max="<?php print $livres; ?>" value="0" oninput="atualizarTotal()">
                <small class="muted" id="sub_normais">0.00 €</small>
            </div>
            <div class="form-group">
                <label for="estudante">Bilhetes Estudante (<?php print number_format($concerto['preco_estudante'], 2); ?> € cada)</label>
                <input type="number" id="estudante" name="estudante" min="0" max="<?php print $livres; ?>" value="0" oninput="atualizarTotal()">
                <small class="muted" id="sub_estudante">0.00 €</small>
            </div>
        </div>

        <div class="total-box">
            <div>
                <div class="label">Total a pagar</div>
                <small>(normais × preço) + (estudante × preço)</small>
            </div>
            <div class="value" id="total">0.00 €</div>
        </div>

        <script>
        var precoNormal = <?php print $concerto['preco_normal']; ?>;
        var precoEstudante = <?php print $concerto['preco_estudante']; ?>;

        function atualizarTotal()
        {
            var normais = parseInt(document.getElementById("normais").value);
            var estudante = parseInt(document.getElementById("estudante").value);
            if (isNaN(normais) || normais < 0) { normais = 0; }
            if (isNaN(estudante) || estudante < 0) { estudante = 0; }

            var subNormais = normais * precoNormal;
            var subEstudante = estudante * precoEstudante;
            document.getElementById("sub_normais").innerHTML = normais + " × " + precoNormal.toFixed(2) + " = " + subNormais.toFixed(2) + " €";
            document.getElementById("sub_estudante").innerHTML = estudante + " × " + precoEstudante.toFixed(2) + " = " + subEstudante.toFixed(2) + " €";
            document.getElementById("total").innerHTML = (subNormais + subEstudante).toFixed(2) + " €";
        }
        </script>

        <button type="submit" class="btn btn-success">Confirmar Reserva</button>
        <a class="btn btn-secondary" href="index.php">Cancelar</a>
    </form>
    <?php
    }
    ?>
</main>

<?php include 'footer.php'; pg_close($conn); ?>
