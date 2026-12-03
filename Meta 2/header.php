<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>TicketGo - Bilheteira</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <header class="topbar">
        <a class="logo" href="index.php">TicketGo</a>
        <nav class="nav">
            <a href="index.php">Concertos</a>
            <?php
            if (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] == 'cliente')
            {
                print '<a href="reservas.php">Minhas Reservas</a>';
            }
            if (isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] == 'admin')
            {
                print '<a href="admin.php">Painel Admin</a>';
            }
            ?>
        </nav>
        <div class="topbar-user">
            <?php
            if (isset($_SESSION['user_id']))
            {
                print 'Olá, <strong>' . htmlspecialchars($_SESSION['user_nome']) . '</strong> ';
                print '<a class="btn btn-danger btn-sm" href="logout.php">Logout</a>';
            }
            else
            {
                print '<a class="btn btn-sm" href="login.php">Login</a> ';
                print '<a class="btn btn-sm" href="registo.php">Registar</a>';
            }
            ?>
        </div>
    </header>
