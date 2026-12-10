<?php
// Registo de um novo cliente (nome, email e password).
session_start();
include 'ligacao.php';
require_once 'funcoes.php';

$erro = "";
$sucesso = "";
$nome = "";
$email = "";

if (isset($_POST['nome']) && isset($_POST['email']) && isset($_POST['password']))
{
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($nome == "" || $email == "" || $password == "")
    {
        $erro = "Todos os campos são de preenchimento obrigatório.";
    }
    elseif (strlen($password) < 6)
    {
        $erro = "A palavra-passe deve ter pelo menos 6 caracteres.";
    }
    else
    {
        $res = pg_query_params($conn, "select id_cliente from cliente where email = $1", [$email]) or die("Erro na consulta");
        if (pg_affected_rows($res) > 0)
        {
            $erro = "Este email já se encontra registado.";
        }
        else
        {
            $res = pg_query_params($conn, "insert into cliente (nome, email, password) values ($1, $2, $3)",
                [$nome, $email, $password]) or die("Erro ao registar cliente");
            $sucesso = "Conta criada com sucesso!";
        }
    }
}

if ($sucesso != "")
{
    pagina_mensagem('sucesso', 'Conta criada', 'A sua conta foi criada com sucesso. Já pode iniciar sessão.',
        [['login.php', 'Ir para o login', ''], ['index.php', 'Ver concertos', 'btn-secondary']]);
}

include 'header.php';
?>

<main>
    <div class="card auth-card">
        <h2>Criar conta de cliente</h2>

        <?php
        if ($erro != "")
        {
            print '<div class="alert alert-error">' . htmlspecialchars($erro) . '</div>';
        }
        ?>

        <form method="post" action="registo.php">
            <div class="form-group">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" value="<?php print htmlspecialchars($nome); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php print htmlspecialchars($email); ?>">
            </div>
            <div class="form-group">
                <label for="password">Palavra-passe (mínimo 6 caracteres)</label>
                <input type="password" id="password" name="password">
            </div>
            <button type="submit" class="btn btn-block">Registar</button>
        </form>

        <div class="auth-sep">Já tem conta?</div>
        <div class="auth-links">
            <a class="btn btn-secondary btn-block" href="login.php">Entrar</a>
        </div>
    </div>
</main>

</div> <!-- Fecha a div .container -->
</body>
</html>
<?php pg_close($conn); ?>
