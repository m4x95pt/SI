<?php
require_once 'bootstrap.php';

// Proteção de Acesso: Apenas Administradores
if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'admin') {
    header('Location: admin_login.php');
    exit;
}

$id_admin = (int)$_SESSION['user_id'];
$id_concerto = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$modo_edicao = $id_concerto > 0;

$erro = '';

// Buscar salas disponíveis na BD para preencher o select dropdown
$res_salas = pg_query($conn, "SELECT id_sala, nome, lotacao_maxima FROM sala ORDER BY nome ASC");
$salas = ($res_salas && pg_num_rows($res_salas) > 0) ? pg_fetch_all($res_salas) : [];

// Valores por omissão do formulário
$nome = '';
$estilo = '';
$data_hora = '';
$id_sala = '';
$preco_normal = '';
$preco_estudante = '';

// Se estiver em modo de edição, carregar os dados atuais do concerto
if ($modo_edicao) {
    $res_c = pg_query_params(
        $conn,
        "SELECT * FROM concerto WHERE id_concerto = $1 AND id_admin = $2",
        [$id_concerto, $id_admin]
    );
    if ($res_c && pg_num_rows($res_c) === 1) {
        $concerto = pg_fetch_assoc($res_c);
        $nome = $concerto['nome'];
        $estilo = $concerto['estilo_musical'];
        $data_hora = date('Y-m-d\TH:i', strtotime($concerto['data_hora']));
        $id_sala = $concerto['id_sala'];
        $preco_normal = $concerto['preco_normal'];
        $preco_estudante = $concerto['preco_estudante'];
    } else {
        require_once 'header.php';
        echo "<main><div class='alert alert-error' role='alert'>Concerto não encontrado.</div></main>";
        require_once 'footer.php';
        exit;
    }
}

// Processar submissão do formulário (Criar ou Atualizar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $estilo = trim($_POST['estilo_musical'] ?? '');
    $data_hora = $_POST['data_hora'] ?? '';
    $id_sala = (int)($_POST['id_sala'] ?? 0);
    $preco_normal = (float)($_POST['preco_normal'] ?? 0);
    $preco_estudante = (float)($_POST['preco_estudante'] ?? 0);

    if (empty($nome) || empty($estilo) || empty($data_hora) || $id_sala <= 0 || $preco_normal <= 0) {
        $erro = 'Por favor, preencha todos os campos obrigatórios com valores válidos.';
    } elseif ($preco_estudante > $preco_normal) {
        $erro = 'O preço de estudante não pode ser superior ao preço normal.';
    } else {
        if ($modo_edicao) {
            // Atualizar concerto existente
            $query_update = "
                UPDATE concerto
                SET nome = $1, estilo_musical = $2, data_hora = $3, id_sala = $4, preco_normal = $5, preco_estudante = $6
                WHERE id_concerto = $7 AND id_admin = $8
            ";
            $res_save = pg_query_params($conn, $query_update, [$nome, $estilo, $data_hora, $id_sala, $preco_normal, $preco_estudante, $id_concerto, $id_admin]);
        } else {
            // Inserir novo concerto associado a este administrador
            $query_insert = "
                INSERT INTO concerto (nome, estilo_musical, data_hora, id_sala, preco_normal, preco_estudante, id_admin, estado)
                VALUES ($1, $2, $3, $4, $5, $6, $7, 'disponivel')
            ";
            $res_save = pg_query_params($conn, $query_insert, array($nome, $estilo, $data_hora, $id_sala, $preco_normal, $preco_estudante, $id_admin));
        }

        if ($res_save && pg_affected_rows($res_save) === 1) {
            header('Location: admin.php?sucesso=1');
            exit;
        } else {
            $erro = 'Erro ao guardar concerto na base de dados.';
        }
    }
}
?>
<?php require_once 'header.php'; ?>

<main>
    <section class="section-head">
        <h2><?= $modo_edicao ? 'Editar Concerto' : 'Adicionar novo Concerto' ?></h2>
    </section>

    <?php if ($erro): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form class="card" method="POST" action="admin_concerto.php<?= $modo_edicao ? '?id=' . $id_concerto : '' ?>">
        <div class="form-group">
            <label for="nome">Nome do Concerto / Artista *</label>
            <input type="text" id="nome" name="nome" required value="<?= htmlspecialchars($nome) ?>" placeholder="Ex: Festival de Inverno">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="estilo_musical">Estilo Musical *</label>
                <input type="text" id="estilo_musical" name="estilo_musical" required value="<?= htmlspecialchars($estilo) ?>" placeholder="Ex: Rock, Jazz, Fado...">
            </div>
            <div class="form-group">
                <label for="id_sala">Sala do Concerto *</label>
                <select id="id_sala" name="id_sala" required>
                    <option value="">Selecione uma sala inserida na BD</option>
                    <?php foreach ($salas as $s): ?>
                        <option value="<?= (int)$s['id_sala'] ?>" <?= ($id_sala == $s['id_sala']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="data_hora">Data e Hora de Início *</label>
            <input type="datetime-local" id="data_hora" name="data_hora" required value="<?= htmlspecialchars($data_hora) ?>">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="preco_normal">Preço Bilhete Normal (€) *</label>
                <input type="number" id="preco_normal" name="preco_normal" class="mono" step="0.01" min="0" required value="<?= htmlspecialchars((string)$preco_normal) ?>" placeholder="15.00">
            </div>
            <div class="form-group">
                <label for="preco_estudante">Preço Bilhete Estudante (€) *</label>
                <input type="number" id="preco_estudante" name="preco_estudante" class="mono" step="0.01" min="0" required value="<?= htmlspecialchars((string)$preco_estudante) ?>" placeholder="10.00">
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-secondary" href="admin.php">Cancelar</a>
            <button type="submit" class="btn"><?= $modo_edicao ? 'Atualizar Concerto' : 'Gravar Concerto' ?></button>
        </div>
    </form>
</main>

<?php require_once 'footer.php'; ?>