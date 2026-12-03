<?php
require_once 'bootstrap.php';

// 1. Garantir que o utilizador está autenticado e é cliente
if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'cliente') {
    header('Location: login.php');
    exit;
}

// 2. Obter o ID do concerto a partir do URL (ex: reservar.php?id=1)
$id_concerto = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_concerto <= 0) {
    require_once 'header.php';
    echo "<div class='container'><p style='color: #b91c1c; padding: 1rem; background: #fee2e2; border-radius: 4px;'>Concerto inválido.</p></div>";
    require_once 'footer.php';
    exit;
}

// 3. Obter dados do concerto e da sala (usando as colunas reais da BD: nome, preco_normal, preco_estudante)
$query_concerto = "
    SELECT c.*, s.nome AS nome_sala, s.lotacao_maxima
    FROM concerto c
    JOIN sala s ON c.id_sala = s.id_sala
    WHERE c.id_concerto = $1
";
$res_concerto = pg_query_params($conn, $query_concerto, array($id_concerto));

if (!$res_concerto || pg_num_rows($res_concerto) === 0) {
    require_once 'header.php';
    echo "<div class='container'><p style='color: #b91c1c; padding: 1rem; background: #fee2e2; border-radius: 4px;'>Concerto não encontrado.</p></div>";
    require_once 'footer.php';
    exit;
}
$concerto = pg_fetch_assoc($res_concerto);

// 4. Calcular lugares ocupados (apenas reservas 'ativa')
$query_ocupacao = "
    SELECT COALESCE(SUM(num_bilhetes_normais + num_bilhetes_estudante), 0) AS total_ocupado
    FROM reserva
    WHERE id_concerto = $1 AND estado = 'ativa'
";
$res_ocupacao = pg_query_params($conn, $query_ocupacao, array($id_concerto));
$row_ocupacao = pg_fetch_assoc($res_ocupacao);
$ocupados = (int)$row_ocupacao['total_ocupado'];

$lotacao_maxima = (int)$concerto['lotacao_maxima'];
$vagas_disponiveis = max(0, $lotacao_maxima - $ocupados);

$erro = '';

// 5. Processar submissão da reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $num_normais = isset($_POST['normais']) ? max(0, (int)$_POST['normais']) : 0;
    $num_estudante = isset($_POST['estudante']) ? max(0, (int)$_POST['estudante']) : 0;
    $total_bilhetes = $num_normais + $num_estudante;

    if ($total_bilhetes <= 0) {
        $erro = 'Tens de selecionar pelo menos 1 bilhete.';
    } elseif ($total_bilhetes > $vagas_disponiveis) {
        $erro = "Lotação insuficiente. Apenas restam {$vagas_disponiveis} lugares disponíveis.";
    } else {
        // Cálculo automático do valor total com base nas colunas preco_normal e preco_estudante
        $preco_normal = (float)$concerto['preco_normal'];
        $preco_estudante = (float)$concerto['preco_estudante'];
        $valor_total = ($num_normais * $preco_normal) + ($num_estudante * $preco_estudante);

        // Inserir na BD usando data_hora_reserva (nome real da coluna)
        $query_insert = "
            INSERT INTO reserva (id_cliente, id_concerto, data_hora_reserva, num_bilhetes_normais, num_bilhetes_estudante, valor_total, estado)
            VALUES ($1, $2, NOW(), $3, $4, $5, 'ativa')
        ";
        $params_insert = array(
            $_SESSION['user_id'],
            $id_concerto,
            $num_normais,
            $num_estudante,
            $valor_total
        );
        $res_insert = pg_query_params($conn, $query_insert, $params_insert);

        if ($res_insert) {
            header('Location: reservas.php?sucesso=1');
            exit;
        } else {
            $erro = 'Erro ao registar a reserva na base de dados. Tenta novamente.';
        }
    }
}
?>
<?php require_once 'header.php'; ?>

<div style="max-width: 580px; margin: 2rem auto; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
    <h2 style="margin-bottom: 0.5rem;">Reservar Bilhetes</h2>
    <h3 style="color: #2563eb; margin-bottom: 1rem;"><?= htmlspecialchars($concerto['nome']) ?></h3>

    <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; line-height: 1.6;">
        <p><strong>Sala:</strong> <?= htmlspecialchars($concerto['nome_sala']) ?></p>
        <p><strong>Data e Hora:</strong> <?= date('d/m/Y H:i', strtotime($concerto['data_hora'])) ?></p>
        <p>
            <strong>Disponibilidade:</strong>
            <span style="font-weight: bold; color: <?= $vagas_disponiveis > 0 ? '#16a34a' : '#dc2626' ?>;">
                <?= $vagas_disponiveis ?> lugares livres (Lotação: <?= $lotacao_maxima ?>)
            </span>
        </p>
    </div>

    <?php if ($erro): ?>
        <div style="background: #fee2e2; color: #b91c1c; padding: 0.75rem; border-radius: 4px; margin-bottom: 1.2rem;">
            <?= htmlspecialchars($erro) ?>
        </div>
    <?php endif; ?>

    <?php if ($vagas_disponiveis <= 0): ?>
        <div style="background: #fee2e2; color: #b91c1c; padding: 1rem; border-radius: 4px; text-align: center; font-weight: bold;">
            Concerto Esgotado! Não existem lugares disponíveis de momento.
        </div>
    <?php else: ?>
        <form method="POST" action="reservar.php?id=<?= $id_concerto ?>" id="formReserva">
            <div style="margin-bottom: 1.2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.8rem;">
                <div>
                    <label style="font-weight: 600; display: block;">Bilhete Normal</label>
                    <small style="color: #64748b;"><?= number_format($concerto['preco_normal'], 2, ',', '.') ?> € / cada</small>
                </div>
                <input type="number" id="normais" name="normais" min="0" max="<?= $vagas_disponiveis ?>" value="0" style="width: 80px; padding: 0.5rem; border: 1px solid #ccc; border-radius: 4px; text-align: center;" oninput="atualizarTotal()">
            </div>

            <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.8rem;">
                <div>
                    <label style="font-weight: 600; display: block;">Bilhete Estudante</label>
                    <small style="color: #64748b;"><?= number_format($concerto['preco_estudante'], 2, ',', '.') ?> € / cada</small>
                </div>
                <input type="number" id="estudante" name="estudante" min="0" max="<?= $vagas_disponiveis ?>" value="0" style="width: 80px; padding: 0.5rem; border: 1px solid #ccc; border-radius: 4px; text-align: center;" oninput="atualizarTotal()">
            </div>

            <div style="background: #eff6ff; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <span style="font-weight: 600; color: #1e3a8a;">Total a Pagar:</span>
                <span id="valorTotal" style="font-size: 1.3rem; font-weight: bold; color: #2563eb;">0,00 €</span>
            </div>

            <button type="submit" class="btn" style="width: 100%; background: #2563eb; color: white; padding: 0.85rem; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; font-weight: 600;">
                Confirmar Reserva
            </button>
        </form>

        <script>
        const precoNormal = <?= (float)$concerto['preco_normal'] ?>;
        const precoEstudante = <?= (float)$concerto['preco_estudante'] ?>;

        function atualizarTotal() {
            const nNormais = parseInt(document.getElementById('normais').value) || 0;
            const nEstudante = parseInt(document.getElementById('estudante').value) || 0;
            const total = (nNormais * precoNormal) + (nEstudante * precoEstudante);
            document.getElementById('valorTotal').innerText = total.toFixed(2).replace('.', ',') + ' €';
        }
        </script>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>