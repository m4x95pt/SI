<?php
// Login de administradores. Guarda o id, o nome e o tipo do utilizador na sessão.
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

$erro = "";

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
        pagina_mensagem('sucesso', 'Login efetuado', 'Bem-vindo, ' . $admin['nome'] . '!',
            [['admin.php', 'Ir para o painel', '']]);
    }
    else
    {
        $erro = "Nome ou palavra-passe incorretos.";
    }
}

if (isset($_SESSION['user_id']))
{
    pagina_mensagem('info', 'Já tem sessão iniciada', 'Olá, ' . $_SESSION['user_nome'] . '!',
        [['index.php', 'Página inicial', ''], ['logout.php', 'Terminar sessão', 'btn-secondary']]);
}

include 'header.php';
?>

<main>
    <div class="card auth-card">
        <h2>Acesso de administrador</h2>

        <?php
        if ($erro != "")
        {
            print '<div class="alert alert-error">' . htmlspecialchars($erro) . '</div>';
        }
        ?>

        <form method="post" action="admin_login.php">
            <div class="form-group">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome">
            </div>
            <div class="form-group">
                <label for="password">Palavra-passe</label>
                <input type="password" id="password" name="password">
            </div>
            <button type="submit" class="btn btn-block">Entrar</button>
        </form>

        <div class="auth-sep">Não é administrador?</div>
        <div class="auth-links">
            <a class="btn btn-secondary btn-block" href="login.php">Login de cliente</a>
        </div>
    </div>
</main>

</div> <!-- Fecha a div .container -->
</body>
</html>
<?php pg_close($conn); ?>
