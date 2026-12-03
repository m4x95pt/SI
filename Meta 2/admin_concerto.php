<?php
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] != 'admin')
{
    pagina_mensagem('info', 'Acesso reservado', 'Esta área é só para administradores. Inicie sessão para continuar.',
        [['admin_login.php', 'Login de administrador', ''], ['index.php', 'Página inicial', 'btn-secondary']]);
}

$id_admin = $_SESSION['user_id'];

// Com ?id=... editamos um concerto existente; sem id adicionamos um novo
$id_concerto = "";
if (isset($_GET['id']) && is_numeric($_GET['id']))
{
    $id_concerto = $_GET['id'];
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
    elseif (strlen($data_hora) < 16)
    {
        $erro = "A data e hora devem estar no formato AAAA-MM-DD HH:MM.";
    }
    elseif (!is_numeric($preco_normal) || !is_numeric($preco_estudante) || $preco_normal <= 0 || $preco_estudante < 0)
    {
        $erro = "Preços inválidos.";
    }
    elseif ($preco_estudante > $preco_normal)
    {
        $erro = "O preço de estudante não pode ser superior ao preço normal.";
    }
    else
    {
        if ($id_concerto != "")
        {
            $sql = "update concerto set nome = $1, estilo_musical = $2, data_hora = $3, id_sala = $4,
                           preco_normal = $5, preco_estudante = $6
                    where id_concerto = $7 and id_admin = $8";
            pg_query_params($conn, $sql, [$nome, $estilo, $data_hora, $id_sala, $preco_normal, $preco_estudante,
                $id_concerto, $id_admin]) or die("Erro ao atualizar o concerto");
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
                                       where id_concerto = $1 and estado = 'disponivel' and data_hora < now()",
            [$id_concerto]) or die("Erro ao atualizar o estado");
        $texto = 'As alterações foram guardadas com sucesso.';
        if (pg_affected_rows($res) == 1)
        {
            $texto = 'Concerto guardado. Como a data já passou, o estado passou a "realizado" e os clientes com reserva já o podem avaliar.';
        }
        pagina_mensagem('sucesso', 'Concerto guardado', $texto,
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
    elseif (strlen($data_hora) < 16)
    {
        $erro = "A data e hora devem estar no formato AAAA-MM-DD HH:MM.";
    }
    elseif (!is_numeric($preco_normal) || !is_numeric($preco_estudante) || $preco_normal <= 0 || $preco_estudante < 0)
    {
        $erro = "Preços inválidos.";
    }
    elseif ($preco_estudante > $preco_normal)
    {
        $erro = "O preço de estudante não pode ser superior ao preço normal.";
    }
    else
    {
        if ($id_concerto != "")
        {
            $sql = "update concerto set nome = $1, estilo_musical = $2, data_hora = $3, id_sala = $4,
                           preco_normal = $5, preco_estudante = $6
                    where id_concerto = $7 and id_admin = $8";
            pg_query_params($conn, $sql, [$nome, $estilo, $data_hora, $id_sala, $preco_normal, $preco_estudante,
                $id_concerto, $id_admin]) or die("Erro ao atualizar o concerto");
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
        // Um concerto disponível com data anterior a agora passa a "realizado" (permite avaliações)
        $res = pg_query_params($conn, "update concerto set estado = 'realizado'
                                       where id_concerto = (select max(id_concerto) from concerto where id_admin = $1)
                                         and estado = 'disponivel' and data_hora < now()", [$id_admin]) or die("Erro ao atualizar o estado");
        pagina_mensagem('sucesso', 'Concerto guardado', 'As alterações foram guardadas com sucesso.',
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

<?php include 'footer.php'; pg_close($conn); ?>
