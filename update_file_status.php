<?php
session_start();
require_once __DIR__.'/db_connect.php';
if (empty($_SESSION['admin_id']) && empty($_SESSION['student_id'])) {
    http_response_code(403);
    exit;
}
// Time windows affect visibility without overwriting the administrator's activation flag.
$visible=get_db_connection()->pdo()->query('SELECT id FROM exam_files WHERE is_active=1
    AND (download_schedule IS NULL OR download_schedule<=NOW())
    AND (download_end_date IS NULL OR download_end_date>=NOW()) ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$updated=isset($_SESSION['visible_files']) && $_SESSION['visible_files']!==$visible;
$_SESSION['visible_files']=$visible;
header('Content-Type: application/json');
echo json_encode(['updated'=>$updated]);
