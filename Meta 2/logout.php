<?php
// Logout: destrói a sessão.
session_start();
require_once 'funcoes.php';
session_destroy();
$_SESSION = [];

pagina_mensagem('sucesso', 'Sessão terminada', 'Até breve! Terminou a sessão com sucesso.',
    [['index.php', 'Página inicial', ''], ['login.php', 'Entrar novamente', 'btn-secondary']]);
?>
