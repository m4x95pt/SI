<?php
require_once 'bootstrap.php';

// Se o utilizador já tiver sessão iniciada, redireciona para a página inicial
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validações no backend
    if (empty($nome) || empty($email) || empty($password)) {
        $erro = 'Todos os campos são de preenchimento obrigatório.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Por favor, introduz um endereço de email válido.';
    } elseif (strlen($password) < 6) {
        $erro = 'A palavra-passe deve conter pelo menos 6 caracteres.';
    } else {
        // 1. Verificar se o email já existe
        $check = pg_query_params($conn, "SELECT id_cliente FROM cliente WHERE email = $1", array($email));

        if ($check && pg_num_rows($check) > 0) {
            $erro = 'Este endereço de email já se encontra registado.';
        } else {
            // 2. Criar a hash segura da password
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // 3. Inserir o novo cliente na base de dados
            $query_insert = "INSERT INTO cliente (nome, email, password) VALUES ($1, $2, $3)";
            $insert = pg_query_params($conn, $query_insert, array($nome, $email, $hash));

            if ($insert) {
                $sucesso = 'Conta criada com sucesso! Já podes iniciar sessão.';
            } else {
                $erro = 'Erro ao registar utilizador na base de dados.';
            }
        }
    }
}
?>
<?php require_once 'header.php'; ?>

<div style="max-width: 440px; margin: 3rem auto; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
    <h2 style="text-align: center; margin-bottom: 1.5rem;">Criar Conta de Cliente</h2>

    <?php if ($erro): ?>
        <div style="background: #fee2e2; color: #b91c1c; padding: 0.75rem; border-radius: 4px; margin-bottom: 1rem;">
            <?= htmlspecialchars($erro) ?>
        </div>
    <?php endif; ?>

    <?php if ($sucesso): ?>
        <div style="background: #dcfce7; color: #15803d; padding: 0.75rem; border-radius: 4px; margin-bottom: 1rem;">
            <?= htmlspecialchars($sucesso) ?>
            <p style="margin-top: 0.75rem;"><a href="login.php" style="color: #15803d; font-weight: bold; text-decoration: underline;">Ir para o Login</a></p>
        </div>
    <?php else: ?>
        <form method="POST" action="registo.php">
            <div style="margin-bottom: 1rem;">
                <label style="display: block; margin-bottom: 0.4rem; font-weight: 600;">Nome Completo:</label>
                <input type="text" name="nome" required style="width: 100%; padding: 0.6rem; border: 1px solid #ccc; border-radius: 4px;" value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; margin-bottom: 0.4rem; font-weight: 600;">Email:</label>
                <input type="email" name="email" required style="width: 100%; padding: 0.6rem; border: 1px solid #ccc; border-radius: 4px;" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 0.4rem; font-weight: 600;">Palavra-passe:</label>
                <input type="password" name="password" required style="width: 100%; padding: 0.6rem; border: 1px solid #ccc; border-radius: 4px;">
            </div>

            <button type="submit" class="btn" style="width: 100%; background: #16a34a; color: white; padding: 0.75rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem;">
                Registar Conta
            </button>
        </form>

        <p style="text-align: center; margin-top: 1.2rem; font-size: 0.9rem;">
            Já tens conta? <a href="login.php" style="color: #2563eb; text-decoration: none;">Iniciar Sessão</a>
        </p>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>