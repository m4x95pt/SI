<?php
session_start();
include 'ligacao.php';

$erro = "";
$sucesso = false;

if (isset($_POST['nome']) && isset($_POST['password']))
{
    $nome = trim($_POST['nome']);
    $password = $_POST['password'];

    $res = pg_query_params($conn, "select id_admin, nome from administrador where nome = $1 and password = $2",
        [$nome, $password]) or die("Erro na consulta");

    if (pg_affected_rows($res) == 1)
    {
        $admin = pg_fetch_assoc($res);
        $_SESSION['user_id'] = $admin['id_admin'];
        $_SESSION['user_nome'] = $admin['nome'];
        $_SESSION['user_tipo'] = 'admin';
        $sucesso = true;
    }
    else
    {
        $erro = "Nome ou palavra-passe incorretos.";
    }
}

include 'header.php';
?>

<main>
    <h2>Login de Administrador</h2>

    <?php
    if ($erro != "")
    {
        print '<div class="alert alert-error">' . htmlspecialchars($erro) . '</div>';
    }

    if ($sucesso)
    {
        print '<div class="alert alert-success">Login efetuado com sucesso! <a href="admin.php">Ir para o painel de administração</a></div>';
    }
    elseif (isset($_SESSION['user_id']))
    {
        print '<p>Já tem sessão iniciada.</p>';
    }
    else
    {
    ?>
    <form class="card" method="post" action="admin_login.php">
        <div class="form-group">
            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome">
        </div>
        <div class="form-group">
            <label for="password">Palavra-passe:</label>
            <input type="password" id="password" name="password">
        </div>
        <button type="submit" class="btn">Entrar</button>
    </form>
    <?php
    }
    ?>
</main>

<?php include 'footer.php'; pg_close($conn); ?>
