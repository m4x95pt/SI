<?php
include 'ligacao.php';
echo "Ligacao estabelecida!";
pg_close($conn);
?>