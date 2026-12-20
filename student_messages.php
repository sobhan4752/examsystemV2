<?php
session_start();
if (empty($_SESSION['student_id'])) { header('Location: student_login.php'); exit; }
require_once __DIR__.'/mailbox.php';
ob_start();
renderMailbox(false);
$content = ob_get_clean();
?>
<!doctype html>
<html lang="fa" dir="rtl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>پیام‌های من</title>
<style>body{background:#f3f6fa;font:16px/1.8 Tahoma,sans-serif;margin:0}main{max-width:1060px;margin:3vw auto;padding:16px}a{color:#145589}</style>
</head><body><main><a href="student_login.php">بازگشت به پنل دانش‌آموز</a><?= $content ?></main></body></html>
