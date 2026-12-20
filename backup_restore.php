<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin_id'])) { http_response_code(403); exit; }
require_once __DIR__.'/db_connect.php';
$dbBackup=get_db_connection()->pdo();
$private=dirname($dbBackup->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file']);
$backupNote='';
if (isset($_POST['snapshot'])) {
    if (!is_string($_POST['csrf_token'] ?? null) || !validate_csrf_token($_POST['csrf_token'])) {
        http_response_code(403);
        exit('درخواست معتبر نیست.');
    }
    $name='backup-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sqlite';
    $mask=umask(0077);
    try {
        $dbBackup->exec('VACUUM INTO '.$dbBackup->quote($private.'/'.$name));
        $_SESSION['backup_note']=$name;
        header('Location: admin_panel.php?tab=backup_restore',true,303);
        exit;
    } catch (PDOException $e) {
        $backupNote='تهیهٔ نسخهٔ پشتیبان ممکن نشد. فضای آزاد و مجوز نوشتن را بررسی کنید.';
    } finally { umask($mask); }
}
if (isset($_SESSION['backup_note'])) {
    $backupNote='فایل در پوشهٔ خصوصی دیتابیس ساخته شد. '.$_SESSION['backup_note'];
    unset($_SESSION['backup_note']);
}
?>
<section class="card p-3"><h4>پشتیبان SQLite</h4>
<p><?= htmlspecialchars($backupNote) ?></p>
<p>نسخهٔ پشتیبان کنار دیتابیس، خارج از پوشهٔ عمومی سایت ذخیره می‌شود. از فایل‌های بارگذاری‌شده جداگانه پشتیبان بگیرید. برای بازگردانی ابتدا سایت را متوقف و راهنمای بازیابی را دنبال کنید.</p>
<form method="post"><input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
<button class="btn btn-primary" name="snapshot" value="1">ساخت پشتیبان خصوصی</button></form></section>
