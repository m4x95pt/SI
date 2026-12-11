<?php
// Formulário do administrador para adicionar um concerto ou editar um existente (?id=...).
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

exigir_admin();

$id_admin = $_SESSION['user_id'];

// Com ?id=... editamos um concerto existente; sem id adicionamos um novo
$id_concerto = "";
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id > 0 && $id <= 2147483647)
{
    $id_concerto = $id;
}

$erro = "";
$nome = "";
$estilo = "";
$data_hora = "";
$id_sala = "";
$preco_normal = "";
$preco_estudante = "";

// Salas existentes (inseridas manualmente na base de dados)
$res_salas = pg_query($conn, "select id_sala, nome from sala order by nome") or die("Erro na consulta");
$salas = pg_fetch_all($res_salas);

if ($id_concerto != "" && !isset($_POST['nome']))
{
    $res = pg_query_params($conn, "select * from concerto where id_concerto = $1 and id_admin = $2",
        [$id_concerto, $id_admin]) or die("Erro na consulta");
    if (pg_affected_rows($res) == 0)
    {
        pagina_mensagem('erro', 'Concerto não encontrado', 'Não encontrámos esse concerto entre os seus.',
        [['admin.php', 'Voltar ao painel', '']]);
    }
    $c = pg_fetch_assoc($res);
    $nome = $c['nome'];
    $estilo = $c['estilo_musical'];
    $data_hora = $c['data_hora'];
    $id_sala = $c['id_sala'];
    $preco_normal = $c['preco_normal'];
    $preco_estudante = $c['preco_estudante'];
}

if (isset($_POST['nome']))
{
    $nome = trim($_POST['nome']);
    $estilo = trim($_POST['estilo_musical']);
    $data_hora = trim($_POST['data_hora']);
    $id_sala = $_POST['id_sala'];
    $preco_normal = $_POST['preco_normal'];
    $preco_estudante = $_POST['preco_estudante'];

    if ($nome == "" || $estilo == "" || $data_hora == "" || $id_sala == "")
    {
        $erro = "Preencha todos os campos.";
    }
    // Formato AAAA-MM-DD HH:MM (os segundos são opcionais) e dia que exista no calendário
    elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2}) ([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $data_hora, $partes)
        || !checkdate($partes[2], $partes[3], $partes[1]))
    {
        $erro = "A data e hora devem estar no formato AAAA-MM-DD HH:MM.";
    }
    elseif (!is_numeric($preco_normal) || !is_numeric($preco_estudante) || $preco_normal <= 0 || $preco_estudante < 0
        || $preco_normal > 9999.99)
    {
        $erro = "Preços inválidos (use ponto nos cêntimos; máximo 9999.99).";
    }
    elseif ($preco_estudante > $preco_normal)
    {
        $erro = "O preço de estudante não pode ser superior ao preço normal.";
    }
    // Ao editar, a sala escolhida tem de ter lugares para os bilhetes já reservados
    elseif ($id_concerto != "")
    {
        $res = pg_query_params($conn, "select lotacao_maxima from sala where id_sala = $1", [$id_sala]) or die("Erro na consulta");
        $sala = pg_fetch_assoc($res);
        $ocupados = lugares_ocupados($conn, $id_concerto);
        if ($ocupados > $sala['lotacao_maxima'])
        {
            $erro = "Esta sala só tem " . $sala['lotacao_maxima'] . " lugares e este concerto já tem " . $ocupados . " bilhetes reservados.";
        }
    }

    if ($erro == "")
    {
        if ($id_concerto != "")
        {
            $sql = "update concerto set nome = $1, estilo_musical = $2, data_hora = $3, id_sala = $4,
                           preco_normal = $5, preco_estudante = $6
                    where id_concerto = $7 and id_admin = $8";
            $res = pg_query_params($conn, $sql, [$nome, $estilo, $data_hora, $id_sala, $preco_normal, $preco_estudante,
                $id_concerto, $id_admin]) or die("Erro ao atualizar o concerto");
            if (pg_affected_rows($res) == 0)
            {
                pagina_mensagem('erro', 'Concerto não encontrado', 'Não encontrámos esse concerto entre os seus.',
                    [['admin.php', 'Voltar ao painel', '']]);
            }
        }
        else
        {
            $sql = "insert into concerto (nome, estilo_musical, data_hora, id_sala, preco_normal, preco_estudante, estado, id_admin)
                    values ($1, $2, $3, $4, $5, $6, 'disponivel', $7) returning id_concerto";
            $res = pg_query_params($conn, $sql, [$nome, $estilo, $data_hora, $id_sala, $preco_normal, $preco_estudante,
                $id_admin]) or die("Erro ao adicionar o concerto");
            $novo = pg_fetch_assoc($res);
            $id_concerto = $novo['id_concerto'];
        }

        // Um concerto disponível com data anterior a agora passa a "realizado" (os clientes podem avaliá-lo)
        $res = pg_query_params($conn, "update concerto set estado = 'realizado'
                                       where id_concerto = $1 and id_admin = $2 and estado = 'disponivel' and data_hora < now()",
            [$id_concerto, $id_admin]) or die("Erro ao atualizar o estado");
        $texto = 'As alterações foram guardadas com sucesso.';
        if (pg_affected_rows($res) == 1)
        {
            $texto = 'Concerto guardado. Como a data já passou, o estado passou a "realizado" e os clientes com reserva já o podem avaliar.';
        }
        pagina_mensagem('sucesso', 'Concerto guardado', $texto,
        [['admin.php', 'Voltar ao painel', ''], ['admin_concerto.php', 'Adicionar outro', 'btn-secondary']]);
    }
}

include 'header.php';
?>

<main>
    <?php
    if ($id_concerto != "")
    {
        print '<h2>Editar Concerto</h2>';
    }
    else
    {
        print '<h2>Adicionar Concerto</h2>';
    }

    if ($erro != "")
    {
        print '<div class="alert alert-error">' . htmlspecialchars($erro) . '</div>';
    }
    ?>

    <form class="card" method="post" action="admin_concerto.php<?php if ($id_concerto != "") { print '?id=' . $id_concerto; } ?>">
        <div class="form-group">
            <label for="nome">Nome do Concerto / Artista</label>
            <input type="text" id="nome" name="nome" value="<?php print htmlspecialchars($nome); ?>">
        </div>
        <div class="form-group">
            <label for="estilo_musical">Estilo Musical</label>
            <input type="text" id="estilo_musical" name="estilo_musical" value="<?php print htmlspecialchars($estilo); ?>">
        </div>
        <div class="form-group">
            <label for="id_sala">Sala</label>
            <select id="id_sala" name="id_sala">
                <?php
                foreach ($salas as $s)
                {
                    print '<option value="' . $s['id_sala'] . '"';
                    if ($id_sala == $s['id_sala'])
                    {
                        print ' selected';
                    }
                    print '>' . htmlspecialchars($s['nome']) . '</option>';
                }
                ?>
            </select>
        </div>
        <div class="form-group">
            <label for="data_hora">Data e Hora (AAAA-MM-DD HH:MM)</label>
            <input type="text" id="data_hora" name="data_hora" value="<?php print htmlspecialchars($data_hora); ?>">
        </div>
        <div class="form-group">
            <label for="preco_normal">Preço Bilhete Normal (€)</label>
            <input type="text" id="preco_normal" name="preco_normal" value="<?php print htmlspecialchars($preco_normal); ?>">
        </div>
        <div class="form-group">
            <label for="preco_estudante">Preço Bilhete Estudante (€)</label>
            <input type="text" id="preco_estudante" name="preco_estudante" value="<?php print htmlspecialchars($preco_estudante); ?>">
        </div>
        <button type="submit" class="btn">Guardar</button>
        <a class="btn btn-secondary" href="admin.php">Cancelar</a>
    </form>
</main>

</div> <!-- Fecha a div .container -->
</body>
</html>
<?php pg_close($conn); ?>
