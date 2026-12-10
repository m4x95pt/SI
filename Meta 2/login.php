<?php
// Login de clientes. Guarda o id, o nome e o tipo do utilizador na sessão.
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

$erro = "";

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
        pagina_mensagem('sucesso', 'Login efetuado', 'Bem-vindo, ' . $cliente['nome'] . '!',
            [['index.php', 'Ver concertos', ''], ['reservas.php', 'As minhas reservas', 'btn-secondary']]);
    }
    else
    {
        $erro = "Email ou palavra-passe incorretos.";
    }
}

if (isset($_SESSION['user_id']))
{
    pagina_mensagem('info', 'Já tem sessão iniciada', 'Olá, ' . $_SESSION['user_nome'] . '!',
        [['index.php', 'Ver concertos', '']]);
}

include 'header.php';
?>

<main>
    <div class="card auth-card">
        <h2>Entrar</h2>

        <?php
        if ($erro != "")
        {
            print '<div class="alert alert-error">' . htmlspecialchars($erro) . '</div>';
        }
        ?>

        <form method="post" action="login.php">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email">
            </div>
            <div class="form-group">
                <label for="password">Palavra-passe</label>
                <input type="password" id="password" name="password">
            </div>
            <button type="submit" class="btn btn-block">Entrar</button>
        </form>

        <div class="auth-sep">Ainda não tem conta?</div>
        <div class="auth-links">
            <a class="btn btn-secondary btn-block" href="registo.php">Criar conta de cliente</a>
            <a class="btn btn-outline btn-block" href="admin_login.php">Sou administrador</a>
        </div>
    </div>
</main>

</div> <!-- Fecha a div .container -->
</body>
</html>
<?php pg_close($conn); ?>
