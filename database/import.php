<?php
// Offline, read-only on the MySQL side. Never replace a live SQLite file.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$dir = realpath($argv[1] ?? '');
$web = realpath($argv[2] ?? '');
if ($argc !== 3 || !$dir || !$web || !is_dir($dir) || !is_dir($web)
    || (fileperms($dir) & 0077) || strpos($dir.'/', $web.'/') === 0) {
    fwrite(STDERR, "Use a private 0700 directory outside the web root.\n");
    exit(1);
}
umask(0077);
foreach (['EXAM_MYSQL_USER','EXAM_MYSQL_PASSWORD','EXAM_MYSQL_DB'] as $name) {
    if (getenv($name) === false) throw new RuntimeException("Missing $name");
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$source = new mysqli(getenv('EXAM_MYSQL_HOST') ?: 'localhost', getenv('EXAM_MYSQL_USER'),
    getenv('EXAM_MYSQL_PASSWORD'), getenv('EXAM_MYSQL_DB'));
$source->set_charset('utf8mb4');
$file = $dir.'/exams.sqlite';
$tmp = tempnam($dir, 'import-');
if (!$tmp || dirname($tmp) !== $dir || file_exists($file)) {
    if ($tmp) unlink($tmp);
    throw new RuntimeException('Cannot create private target or target already exists.');
}
try {
    $db = new PDO('sqlite:'.$tmp, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->beginTransaction();
    $db->exec(file_get_contents(__DIR__.'/schema.sql'));
    $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $columns = $db->query("PRAGMA table_info($table)")->fetchAll(PDO::FETCH_COLUMN, 1);
        $fields = $source->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC);
        $names = array_column($fields, 'Field');
        $optional = $table === 'messages' ? ['sender_hidden','receiver_hidden'] : [];
        if (array_diff($names, $columns) || array_diff($columns, $names, $optional)) {
            throw new RuntimeException("Unexpected schema in $table");
        }
        $sql = "INSERT INTO $table (".implode(',', $names).") VALUES (".implode(',',array_fill(0,count($names),'?')).")";
        $insert = $db->prepare($sql);
        $rows = $source->query("SELECT * FROM `$table` ORDER BY id DESC");
        $reassigned = 0;
        while ($row = $rows->fetch_assoc()) {
            // Only independent legacy rows may have zero IDs. Positive duplicates fail.
            if ($row['id'] == 0 && in_array($table,['messages','logs','exam_lessons','edit_requests','access_controls'],true)) {
                $row['id'] = null;
                ++$reassigned;
            }
            $insert->execute(array_values($row));
        }
        if ((int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== $rows->num_rows) {
            throw new RuntimeException("Row count mismatch in $table");
        }
        echo "$table: {$rows->num_rows}, new IDs: $reassigned\n";
    }
    $db->exec(file_get_contents(__DIR__.'/scoring.sql'));
    if ($db->query('PRAGMA foreign_key_check')->fetch() || $db->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
        throw new RuntimeException('Integrity check failed');
    }
    // Do not reuse IDs of previously deleted records after switching engines.
    $sequences = $source->query("SELECT TABLE_NAME, AUTO_INCREMENT FROM information_schema.tables
        WHERE table_schema=DATABASE() AND AUTO_INCREMENT IS NOT NULL");
    $raise = $db->prepare('UPDATE sqlite_sequence SET seq=max(seq,?) WHERE name=?');
    $add = $db->prepare('INSERT INTO sqlite_sequence(name,seq) SELECT ?,? WHERE NOT EXISTS (SELECT 1 FROM sqlite_sequence WHERE name=?)');
    while ($seq = $sequences->fetch_row()) {
        if (!in_array($seq[0], $tables, true)) continue;
        $last = max(0, (int)$seq[1]-1);
        $raise->bindValue(1, $last, PDO::PARAM_INT);
        $raise->bindValue(2, $seq[0]);
        $raise->execute();
        $add->bindValue(1, $seq[0]);
        $add->bindValue(2, $last, PDO::PARAM_INT);
        $add->bindValue(3, $seq[0]);
        $add->execute();
    }
    unset($raise, $add);
    $db->commit();
    unset($insert, $db);
    if (!link($tmp, $file)) throw new RuntimeException('Cannot publish file');
} finally {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    unlink($tmp);
}
