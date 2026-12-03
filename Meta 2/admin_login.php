<?php
require_once 'bootstrap.php';

if (isset($_SESSION['user_id'])) {
    $destino = ($_SESSION['user_tipo'] ?? '') === 'admin' ? 'admin.php' : 'index.php';
    header("Location: $destino");
    exit;
}

$erro = '';
$nome = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nome === '' || $password === '') {
        $erro = 'Preenche o nome e a palavra-passe.';
    } else {
        $res_admin = pg_query_params(
            $conn,
            'SELECT id_admin, nome, password FROM administrador WHERE nome = $1',
            [$nome]
        );

        if ($res_admin && pg_num_rows($res_admin) === 1) {
            $admin = pg_fetch_assoc($res_admin);

            if (password_verify($password, $admin['password']) || $password === $admin['password']) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $admin['id_admin'];
                $_SESSION['user_nome'] = $admin['nome'];
                $_SESSION['user_tipo'] = 'admin';

                header('Location: admin.php');
                exit;
            }
        }

        $erro = 'Nome de utilizador ou palavra-passe incorretos.';
    }
}
?>
<?php require_once 'header.php'; ?>

<div style="max-width: 440px; margin: 3rem auto; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
    <h2 style="text-align: center; margin-bottom: 1.5rem;">Acesso de Administrador</h2>

    <?php if ($erro): ?>
        <div style="background: #fee2e2; color: #b91c1c; padding: 0.75rem; border-radius: 4px; margin-bottom: 1rem;">
            <?= htmlspecialchars($erro) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="admin_login.php">
        <div style="margin-bottom: 1rem;">
            <label for="nome" style="display: block; margin-bottom: 0.4rem; font-weight: 600;">Nome:</label>
            <input id="nome" type="text" name="nome" required autocomplete="username" style="width: 100%; padding: 0.6rem; border: 1px solid #ccc; border-radius: 4px;" value="<?= htmlspecialchars($nome) ?>">
        </div>

        <div style="margin-bottom: 1.5rem;">
            <label for="password" style="display: block; margin-bottom: 0.4rem; font-weight: 600;">Palavra-passe:</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" style="width: 100%; padding: 0.6rem; border: 1px solid #ccc; border-radius: 4px;">
        </div>

        <button type="submit" class="btn" style="width: 100%; background: #2563eb; color: white; padding: 0.75rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem;">
            Entrar como administrador
        </button>
    </form>
</div>

<?php require_once 'footer.php'; ?>
