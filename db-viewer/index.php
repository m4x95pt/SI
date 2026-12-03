<?php
// Visualizador da base de dados ticketgo (só leitura). Ferramenta de apoio, não faz parte do site.
// Uso:  cd db-viewer && php -S localhost:8080   ->  http://localhost:8080
// Lê a ligação do config.php do projeto (Meta 2/config.php), ou da variável de ambiente TICKETGO_CONFIG.
$configFile = getenv('TICKETGO_CONFIG') ?: __DIR__ . '/../Meta 2/config.php';
include $configFile;
$conn = pg_connect($db_config) or die('Não foi possível ligar à base de dados (vê o config.php).');
pg_query($conn, 'SET default_transaction_read_only = on');

function h($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function q($conn, $sql, $params = []) { return pg_fetch_all(pg_query_params($conn, $sql, $params)) ?: []; }

$tabelas = array_column(q($conn,
    "SELECT table_name FROM information_schema.tables
      WHERE table_schema = 'public' AND table_type = 'BASE TABLE' ORDER BY table_name"), 'table_name');

$contagens = [];
foreach ($tabelas as $t) {
    $contagens[$t] = (int) pg_fetch_result(pg_query($conn, 'SELECT count(*) FROM ' . pg_escape_identifier($conn, $t)), 0, 0);
}

$tabela = $_GET['t'] ?? '';
if ($tabela !== '' && !in_array($tabela, $tabelas, true)) {
    $tabela = '';
}
$por_pagina = 50;
$pagina = max(1, (int) ($_GET['p'] ?? 1));

// Chaves e restrições de uma tabela
function restricoes($conn, $t) {
    return q($conn,
        "SELECT conname, contype, pg_get_constraintdef(oid) AS def
           FROM pg_constraint WHERE conrelid = ('public.' || quote_ident($1))::regclass
          ORDER BY contype DESC, conname", [$t]);
}
function marcas_colunas($conn, $t) {
    $m = [];
    $rows = q($conn,
        "SELECT a.attname, c.contype, c.confrelid::regclass AS destino
           FROM pg_constraint c JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = ANY (c.conkey)
          WHERE c.conrelid = ('public.' || quote_ident($1))::regclass AND c.contype IN ('p', 'f', 'u')", [$t]);
    foreach ($rows as $r) {
        $m[$r['attname']][] = ['p' => 'PK', 'f' => 'FK → ' . $r['destino'], 'u' => 'UNIQUE'][$r['contype']];
    }
    return $m;
}
function colunas($conn, $t) {
    return q($conn,
        "SELECT column_name, data_type, character_maximum_length, numeric_precision, numeric_scale,
                is_nullable, column_default, is_identity
           FROM information_schema.columns WHERE table_schema = 'public' AND table_name = $1
          ORDER BY ordinal_position", [$t]);
}
function tipo($c) {
    $t = $c['data_type'];
    if ($c['character_maximum_length']) return "$t({$c['character_maximum_length']})";
    if ($t === 'numeric' && $c['numeric_precision']) return "numeric({$c['numeric_precision']},{$c['numeric_scale']})";
    return $t;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ticketgo · base de dados</title>
<style>
:root { --bg:#f6f7fb; --panel:#fff; --text:#1c1e2b; --muted:#6b7080; --border:#e1e4ee; --accent:#5b4fd8; --soft:#eeecfc; --pk:#b8860b; --fk:#2a7a4b; --uq:#8a3fb0; }
@media (prefers-color-scheme: dark) { :root { --bg:#14151d; --panel:#1d1f2b; --text:#e6e8f2; --muted:#9097ad; --border:#2c2f40; --accent:#8b82ff; --soft:#2a2850; --pk:#e0b84a; --fk:#5fcf92; --uq:#c58be8; } }
* { box-sizing: border-box; }
body { margin:0; font:14px/1.45 -apple-system, "Segoe UI", sans-serif; background:var(--bg); color:var(--text); display:flex; min-height:100vh; }
a { color:inherit; text-decoration:none; }
aside { width:240px; flex:none; background:var(--panel); border-right:1px solid var(--border); padding:20px 12px; position:sticky; top:0; height:100vh; overflow-y:auto; }
aside h1 { font-size:15px; margin:0 8px 4px; }
aside .sub { margin:0 8px 18px; color:var(--muted); font-size:12px; }
aside a { display:flex; justify-content:space-between; padding:8px 10px; border-radius:6px; }
aside a:hover { background:var(--soft); }
aside a.on { background:var(--accent); color:#fff; }
aside a .n { font-family:ui-monospace, Menlo, monospace; font-size:12px; opacity:.75; }
main { flex:1; min-width:0; padding:28px 32px 60px; }
h2 { margin:0 0 4px; font-size:22px; }
h3 { margin:28px 0 10px; font-size:13px; text-transform:uppercase; letter-spacing:.5px; color:var(--muted); }
.lead { color:var(--muted); margin:0 0 20px; }
.box { background:var(--panel); border:1px solid var(--border); border-radius:8px; overflow-x:auto; }
table { border-collapse:collapse; width:100%; }
th { text-align:left; font-size:12px; text-transform:uppercase; letter-spacing:.3px; color:var(--muted); background:var(--bg); padding:10px 12px; white-space:nowrap; }
td { padding:9px 12px; border-top:1px solid var(--border); vertical-align:top; }
td.mono, .mono { font-family:ui-monospace, Menlo, monospace; font-size:13px; }
.null { color:var(--muted); font-style:italic; }
.tag { display:inline-block; font-size:11px; font-weight:600; padding:1px 7px; border-radius:4px; margin-right:4px; background:var(--soft); color:var(--accent); }
.tag.pk { color:var(--pk); } .tag.fk { color:var(--fk); } .tag.uq { color:var(--uq); }
.cards { display:grid; grid-template-columns:repeat(auto-fill, minmax(290px, 1fr)); gap:14px; }
.card { background:var(--panel); border:1px solid var(--border); border-radius:8px; padding:14px 16px; }
.card:hover { border-color:var(--accent); }
.card h4 { margin:0 0 8px; display:flex; justify-content:space-between; }
.card ul { margin:0; padding:0; list-style:none; font-size:13px; }
.card li { display:flex; justify-content:space-between; gap:8px; padding:2px 0; }
.card li span:last-child { color:var(--muted); font-family:ui-monospace, Menlo, monospace; font-size:12px; }
.pager { display:flex; gap:8px; align-items:center; margin-top:12px; color:var(--muted); }
.pager a { padding:5px 12px; border:1px solid var(--border); border-radius:6px; background:var(--panel); }
.pager a:hover { border-color:var(--accent); }
@media (max-width:760px) { body { flex-direction:column; } aside { width:100%; height:auto; position:static; } main { padding:20px 16px; } }
</style>
</head>
<body>
<aside>
    <h1>ticketgo</h1>
    <p class="sub">base de dados · só leitura</p>
    <a href="?" class="<?= $tabela === '' ? 'on' : '' ?>"><span>Visão geral</span></a>
    <?php foreach ($tabelas as $t): ?>
        <a href="?t=<?= h($t) ?>" class="<?= $tabela === $t ? 'on' : '' ?>">
            <span><?= h($t) ?></span><span class="n"><?= $contagens[$t] ?></span>
        </a>
    <?php endforeach; ?>
</aside>
<main>
<?php if ($tabela === ''): ?>
    <h2>Visão geral</h2>
    <p class="lead"><?= count($tabelas) ?> tabelas · <?= array_sum($contagens) ?> registos no total</p>
    <div class="cards">
    <?php foreach ($tabelas as $t): $marcas = marcas_colunas($conn, $t); ?>
        <a class="card" href="?t=<?= h($t) ?>">
            <h4><span><?= h($t) ?></span><span class="mono muted"><?= $contagens[$t] ?> linhas</span></h4>
            <ul>
            <?php foreach (colunas($conn, $t) as $c): ?>
                <li>
                    <span><?php foreach ($marcas[$c['column_name']] ?? [] as $m): ?><span class="tag <?= strtolower(substr($m, 0, 2)) ?>"><?= h(explode(' ', $m)[0]) ?></span><?php endforeach; ?><?= h($c['column_name']) ?></span>
                    <span><?= h(tipo($c)) ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        </a>
    <?php endforeach; ?>
    </div>

    <h3>Relações (chaves estrangeiras)</h3>
    <div class="box"><table>
        <tr><th>Tabela</th><th>Campo</th><th>Referencia</th><th>Definição</th></tr>
        <?php foreach (q($conn,
            "SELECT conrelid::regclass AS tabela, a.attname AS campo, confrelid::regclass AS destino, pg_get_constraintdef(c.oid) AS def
               FROM pg_constraint c JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = c.conkey[1]
              WHERE c.contype = 'f' AND c.connamespace = 'public'::regnamespace ORDER BY 1, 2") as $f): ?>
            <tr><td class="mono"><?= h($f['tabela']) ?></td><td class="mono"><?= h($f['campo']) ?></td>
                <td class="mono">→ <?= h($f['destino']) ?></td><td class="mono muted"><?= h($f['def']) ?></td></tr>
        <?php endforeach; ?>
    </table></div>

<?php else:
    $cols = colunas($conn, $tabela);
    $marcas = marcas_colunas($conn, $tabela);
    $total = $contagens[$tabela];
    $paginas = max(1, (int) ceil($total / $por_pagina));
    $pagina = min($pagina, $paginas);
    $ident = pg_escape_identifier($conn, $tabela);
    $linhas = pg_fetch_all(pg_query($conn, "SELECT * FROM $ident ORDER BY 1 LIMIT $por_pagina OFFSET " . (($pagina - 1) * $por_pagina))) ?: [];
?>
    <h2><?= h($tabela) ?></h2>
    <p class="lead"><?= count($cols) ?> campos · <?= $total ?> registos</p>

    <h3>Estrutura</h3>
    <div class="box"><table>
        <tr><th>Campo</th><th>Tipo</th><th>Chaves</th><th>Nulo</th><th>Por defeito</th></tr>
        <?php foreach ($cols as $c): ?>
            <tr>
                <td class="mono"><strong><?= h($c['column_name']) ?></strong></td>
                <td class="mono"><?= h(tipo($c)) ?></td>
                <td><?php foreach ($marcas[$c['column_name']] ?? [] as $m): ?><span class="tag <?= strtolower(substr($m, 0, 2)) ?>"><?= h($m) ?></span><?php endforeach; ?></td>
                <td><?= $c['is_nullable'] === 'YES' ? 'sim' : '<strong>não</strong>' ?></td>
                <td class="mono muted"><?= $c['is_identity'] === 'YES' ? 'identity' : h($c['column_default']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table></div>

    <h3>Restrições</h3>
    <div class="box"><table>
        <tr><th>Nome</th><th>Tipo</th><th>Definição</th></tr>
        <?php foreach (restricoes($conn, $tabela) as $r): ?>
            <tr><td class="mono"><?= h($r['conname']) ?></td>
                <td><?= h(['p' => 'Chave primária', 'f' => 'Chave estrangeira', 'u' => 'Único', 'c' => 'Check'][$r['contype']] ?? $r['contype']) ?></td>
                <td class="mono muted"><?= h($r['def']) ?></td></tr>
        <?php endforeach; ?>
    </table></div>

    <h3>Dados</h3>
    <?php if (!$linhas): ?>
        <p class="lead">Tabela vazia.</p>
    <?php else: ?>
        <div class="box"><table>
            <tr><?php foreach ($cols as $c): ?><th><?= h($c['column_name']) ?></th><?php endforeach; ?></tr>
            <?php foreach ($linhas as $l): ?>
                <tr><?php foreach ($cols as $c): $v = $l[$c['column_name']]; ?>
                    <td class="mono"><?= $v === null ? '<span class="null">NULL</span>' : h($v) ?></td>
                <?php endforeach; ?></tr>
            <?php endforeach; ?>
        </table></div>
        <div class="pager">
            <?php if ($pagina > 1): ?><a href="?t=<?= h($tabela) ?>&p=<?= $pagina - 1 ?>">← Anterior</a><?php endif; ?>
            <span>Página <?= $pagina ?> de <?= $paginas ?></span>
            <?php if ($pagina < $paginas): ?><a href="?t=<?= h($tabela) ?>&p=<?= $pagina + 1 ?>">Seguinte →</a><?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>
<?php pg_close($conn); ?>
