<?php
session_start();
include 'ligacao.php';

$erro = "";
$sucesso = false;

if (isset($_POST['email']) && isset($_POST['password']))
{
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $res = pg_query_params($conn, "select id_cliente, nome from cliente where email = $1 and password = $2",
        [$email, $password]) or die("Erro na consulta");

    if (pg_affected_rows($res) == 1)
    {
        $cliente = pg_fetch_assoc($res);
        $_SESSION['user_id'] = $cliente['id_cliente'];
        $_SESSION['user_nome'] = $cliente['nome'];
        $_SESSION['user_tipo'] = 'cliente';
        $sucesso = true;
    }
    else
    {
        $erro = "Email ou palavra-passe incorretos.";
    }
}

include 'header.php';
?>

<main>
    <h2>Login de Cliente</h2>

    <?php
    if ($erro != "")
    {
        print '<div class="alert alert-error">' . htmlspecialchars($erro) . '</div>';
    }

    if ($sucesso)
    {
        print '<div class="alert alert-success">Login efetuado com sucesso! <a href="index.php">Ver concertos</a></div>';
    }
    elseif (isset($_SESSION['user_id']))
    {
        print '<p>Já tem sessão iniciada.</p>';
    }
    else
    {
    ?>
    <form class="card" method="post" action="login.php">
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email">
        </div>
        <div class="form-group">
            <label for="password">Palavra-passe:</label>
            <input type="password" id="password" name="password">
        </div>
        <button type="submit" class="btn">Entrar</button>
    </form>
    <p>Ainda não tem conta? <a href="registo.php">Registe-se aqui</a></p>
    <p>Administrador? <a href="admin_login.php">Entre aqui</a></p>
    <?php
    }
    ?>
</main>

<?php include 'footer.php'; pg_close($conn); ?>
