<?php
// Funções partilhadas (incluídas com require_once 'funcoes.php';)

// Número de lugares ocupados num concerto (soma dos bilhetes das reservas ativas)
function lugares_ocupados($conn, $id_concerto)
{
    $sql = "select sum(num_bilhetes_normais + num_bilhetes_estudante) as total
            from reserva
            where id_concerto = $1 and estado = 'ativa'";
    $res = pg_query_params($conn, $sql, [$id_concerto]) or die("Erro na consulta");
    $linha = pg_fetch_assoc($res);
    if ($linha['total'] == null)
    {
        return 0;
    }
    return $linha['total'];
}

// Só deixa continuar se houver um cliente com sessão iniciada
function exigir_cliente()
{
    if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] != 'cliente')
    {
        pagina_mensagem('info', 'Inicie sessão', 'Tem de iniciar sessão como cliente para ver esta página.',
            [['login.php', 'Login', ''], ['registo.php', 'Criar conta', 'btn-secondary']]);
    }
}

// Só deixa continuar se houver um administrador com sessão iniciada
function exigir_admin()
{
    if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] != 'admin')
    {
        pagina_mensagem('info', 'Acesso reservado', 'Esta área é só para administradores. Inicie sessão para continuar.',
            [['admin_login.php', 'Login de administrador', ''], ['index.php', 'Página inicial', 'btn-secondary']]);
    }
}

// Nota (1 a 5) de uma avaliação
function nota_avaliacao($conn, $id_avaliacao)
{
    $res = pg_query_params($conn, "select nota from avaliacao where id_avaliacao = $1", [$id_avaliacao]) or die("Erro na consulta");
    $linha = pg_fetch_assoc($res);
    return $linha['nota'];
}

// Uma estrela por cada ponto da nota
function estrelas($nota)
{
    $texto = '<span class="stars">';
    for ($i = 0; $i < $nota; $i++)
    {
        $texto = $texto . '★';
    }
    return $texto . '</span>';
}

// Mostra uma página de mensagem (com header e footer) e termina o script.
// $tipo: 'sucesso', 'erro' ou 'info'. $links: lista de [endereço, texto, classe do botão].
function pagina_mensagem($tipo, $titulo, $texto, $links)
{
    include 'header.php';
    $icones = ['sucesso' => '✓', 'erro' => '!', 'info' => 'i'];
    print '<main><div class="msg-card">';
    print '<div class="msg-icon ' . $tipo . '">' . $icones[$tipo] . '</div>';
    print '<h2>' . htmlspecialchars($titulo) . '</h2>';
    print '<p>' . htmlspecialchars($texto) . '</p>';
    print '<div class="msg-actions">';
    foreach ($links as $l)
    {
        print '<a class="btn ' . $l[2] . '" href="' . $l[0] . '">' . $l[1] . '</a>';
    }
    print '</div></div></main>';
    include 'footer.php';
    die();
}
?>
