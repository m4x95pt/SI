<?php
require_once __DIR__ . '/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo ?? 'TicketGo - Bilheteira') ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <header class="topbar">
        <a class="logo" href="index.php">TicketGo</a>
        <nav class="nav">
            <a href="index.php">Concertos</a>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_tipo'] === 'cliente'): ?>
                <a href="reservas.php">Minhas Reservas</a>
            <?php endif; ?>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_tipo'] === 'admin'): ?>
                <a href="admin.php">Painel Admin</a>
            <?php endif; ?>
        </nav>
        <div class="topbar-user">
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Se tiver sessão iniciada: mostra o nome e botão Logout -->
                <span>Olá, <strong><?= htmlspecialchars($_SESSION['user_nome']) ?></strong></span>
                <a class="btn btn-danger btn-sm" href="logout.php">Logout</a>
            <?php else: ?>
                <!-- Se for visitante: mostra Login e Registo -->
                <a class="btn btn-sm" href="login.php" style="background: #2563eb; color: white; margin-right: 5px;">Login</a>
                <a class="btn btn-sm" href="registo.php" style="background: #16a34a; color: white;">Registar</a>
            <?php endif; ?>
        </div>
    </header>