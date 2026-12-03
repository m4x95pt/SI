<?php
require_once 'bootstrap.php';

// Se já estiver logado, redireciona
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $erro = 'Preenche todos os campos.';
    } else {
        $res_cli = pg_query_params($conn, "SELECT id_cliente, nome, password FROM cliente WHERE email = $1", array($email));

        if ($res_cli && pg_num_rows($res_cli) === 1) {
            $cli = pg_fetch_assoc($res_cli);
            if (password_verify($password, $cli['password']) || $password === $cli['password']) {
                $_SESSION['user_id'] = $cli['id_cliente'];
                $_SESSION['user_nome'] = $cli['nome'];
                $_SESSION['user_tipo'] = 'cliente';

                header('Location: index.php');
                exit;
            }
        }

        // Se falhou ambas as verificações
        $erro = 'Email ou palavra-passe incorretos.';
    }
}
?>
<?php require_once 'header.php'; ?>

<div style="max-width: 440px; margin: 3rem auto; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
    <h2 style="text-align: center; margin-bottom: 1.5rem;">Iniciar Sessão</h2>

    <?php if ($erro): ?>
        <div style="background: #fee2e2; color: #b91c1c; padding: 0.75rem; border-radius: 4px; margin-bottom: 1rem;">
            <?= htmlspecialchars($erro) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div style="margin-bottom: 1rem;">
            <label style="display: block; margin-bottom: 0.4rem; font-weight: 600;">Email:</label>
            <input type="email" name="email" required style="width: 100%; padding: 0.6rem; border: 1px solid #ccc; border-radius: 4px;" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>

        <div style="margin-bottom: 1.5rem;">
            <label style="display: block; margin-bottom: 0.4rem; font-weight: 600;">Palavra-passe:</label>
            <input type="password" name="password" required style="width: 100%; padding: 0.6rem; border: 1px solid #ccc; border-radius: 4px;">
        </div>

        <button type="submit" class="btn" style="width: 100%; background: #2563eb; color: white; padding: 0.75rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem;">
            Entrar
        </button>
    </form>

    <p style="text-align: center; margin-top: 1.2rem; font-size: 0.9rem;">
        Ainda não tens conta? <a href="registo.php" style="color: #16a34a; text-decoration: none; font-weight: 600;">Regista-te aqui</a>
    </p>
    <p style="text-align: center; margin-top: 0.8rem; font-size: 0.9rem;">
        Administrador? <a href="admin_login.php" style="color: #2563eb; text-decoration: none; font-weight: 600;">Acede aqui</a>
    </p>
</div>

<?php require_once 'footer.php'; ?>