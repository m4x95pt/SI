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
?>
