<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin_id'])) { header('Location: admin_login.php'); exit; }
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    header('Location: admin_panel.php?tab=messages');
    exit;
}
require_once __DIR__.'/mailbox.php';
renderMailbox(true);
