<?php
// Incluir em todas as páginas que precisam da base de dados:
//   include 'ligacao.php';   (depois usar $conn e, no fim, pg_close($conn);)
include 'config.php';
$conn = pg_connect($db_config) or die("Erro na ligacao");
?>
