<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../scoring.php';
$dir = sys_get_temp_dir().'/exam-'.bin2hex(random_bytes(8));
mkdir($dir, 0700);
$file = $dir.'/test.sqlite';
try {
    $fixture = new PDO('sqlite:'.$file);
    $fixture->exec(file_get_contents(__DIR__.'/../database/schema.sql'));
    putenv('EXAM_SQLITE_PATH='.$file);
    $conn = get_db_connection();
    $stmt = $conn->prepare('INSERT INTO access_controls (user_id, page, allowed) VALUES (?, ?, ?) ON CONFLICT(user_id,page) DO UPDATE SET allowed = ?');
    $user = 4;
    $page = 'report_card.php';
    $allowed = 0;
    $stmt->bind_param('isii', $user, $page, $allowed, $allowed);
    $stmt->execute();
    $allowed = 1;
    $stmt->execute();
    $stmt = $conn->prepare('SELECT count(*), max(allowed) FROM access_controls WHERE user_id = ?');
    $stmt->bind_param('i', $user);
    $stmt->execute();
    $stmt->bind_result($n, $flag);
    if (!$stmt->fetch() || $n !== 1 || $flag !== 1) throw new Exception('Access upsert');
    $stmt = $conn->prepare('INSERT INTO scores (user_id, exam_id, lesson_id, correct, wrong, unanswered, percent, traz) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT(user_id,exam_id,lesson_id) DO UPDATE SET correct = excluded.correct, wrong = excluded.wrong, unanswered = excluded.unanswered, percent = excluded.percent, traz = excluded.traz');
    $exam = 3;
    $lesson = 2;
    $correct = 4;
    $wrong = 1;
    $blank = 5;
    $percent = 36.67;
    $score = 3667;
    $stmt->bind_param('iiiiiddd', $user, $exam, $lesson, $correct, $wrong, $blank, $percent, $score);
    $stmt->execute();
    $percent = 46.67;
    $correct = 5;
    $blank = 4;
    $score = 4667;
    $stmt->execute();
    if ($conn->query('SELECT count(*),max(percent),max(correct) FROM scores')->fetch_row() !== [1,46.67,5]) {
        throw new Exception('Score upsert');
    }
    $tie=examDistribution([1=>70,2=>70,3=>55]);
    if ($tie[1]['rank']!==1 || $tie[2]['rank']!==1 || $tie[3]['rank']!==3
        || examDistribution([1=>75])[1]['rank']!==null
        || examDistribution([1=>2,2=>2])[1]['traz']!==null) {
        throw new Exception('Ties and small groups');
    }
    echo "SQLite upserts passed\n";
} finally {
    unset($fixture, $conn, $stmt);
    unlink($file);
    rmdir($dir);
}
