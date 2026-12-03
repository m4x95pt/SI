<?php
require_once 'bootstrap.php';

if (($_SESSION['user_tipo'] ?? '') !== 'admin' || !isset($_SESSION['user_id'])) {
    header('Location: admin_login.php');
    exit;
}

$id_admin = (int)$_SESSION['user_id'];
