<?php
// File: db_connect.php
// نسخه اصلاح‌شده برای جلوگیری از Too many connections

// بررسی اگر توابع قبلاً تعریف نشده باشند
if (!function_exists('get_db_connection')) {
    function get_db_connection() {
        // اتصال استاتیک: در طول یک اجرای PHP فقط یک بار اتصال ایجاد می‌شود
        static $conn = null;
        if ($conn === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $servername = "localhost";
            $username = "xsmdyryt_fa3";
            $password = "F]T[TJyWpWqdeXES";
            $dbname = "xsmdyryt_fa6";

            $conn = new mysqli($servername, $username, $password, $dbname);
            $conn->set_charset("utf8mb4");
        }
        return $conn;
    }
}

// ---------- سایر توابع کمکی (بدون فراخوانی close) ----------

if (!function_exists('gregorian_to_jalali')) {
    function gregorian_to_jalali($gy, $gm, $gd) {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $jy = ($gy <= 1600) ? 0 : 979;
        $gy -= ($gy <= 1600) ? 621 : 1600;
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) - 80 + $gd + (($gm != 0) ? $g_d_m[$gm - 1] : 0);
        $jy += 33 * ((int)($days / 12053));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        $jy += (int)(($days - 1) / 365);
        if ($days > 365) $days = ($days - 1) % 365;
        $jm = ($days < 186) ? 1 + (int)($days / 31) : 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return [$jy, $jm, $jd];
    }
}

if (!function_exists('jalali_to_gregorian')) {
    function jalali_to_gregorian($jy, $jm, $jd) {
        $jy = (int)$jy;
        $jm = (int)$jm;
        $jd = (int)$jd;
        if ($jy < 0 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) return false;
        $gy = ($jy <= 979) ? 621 : 1600;
        $jy -= ($jy <= 979) ? 0 : 979;
        $days = (365 * $jy) + (intval($jy / 33) * 8) + (intval(($jy % 33) + 3) / 4) + 78 + $jd;
        $days += ($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186;
        $gy += 400 * intval($days / 146097);
        $days %= 146097;
        if ($days > 36524) {
            $gy += 100 * intval(--$days / 36524);
            $days %= 36524;
            if ($days >= 365) $days++;
        }
        $gy += 4 * intval($days / 1461);
        $days %= 1461;
        $gy += intval(($days - 1) / 365);
        if ($days > 365) $days = ($days - 1) % 365;
        $gd = $days + 1;
        $sal_a = [0, 31, (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        for ($gm = 0; $gm < 13; $gm++) {
            $v = $sal_a[$gm];
            if ($gd <= $v) break;
            $gd -= $v;
        }
        return [$gy, $gm, $gd];
    }
}

if (!function_exists('get_jalali_date')) {
    function get_jalali_date() {
        $now = getdate();
        $jalali = gregorian_to_jalali($now['year'], $now['mon'], $now['mday']);
        return sprintf("%04d/%02d/%02d", $jalali[0], $jalali[1], $jalali[2]);
    }
}

if (!function_exists('log_activity')) {
    function log_activity($user_id, $action, $details = '') {
        $conn = get_db_connection();
        $ip = $_SERVER['REMOTE_ADDR'];
        $stmt = $conn->prepare("INSERT INTO logs (user_id, action, details, ip) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $action, $details, $ip);
        $stmt->execute();
        $stmt->close();
        // اتصال بسته نمی‌شود (static)
    }
}

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('validate_csrf_token')) {
    function validate_csrf_token($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('calculate_traz_with_coefficient')) {
    function calculate_traz_with_coefficient($percent, $coefficient) {
        $base_traz = $percent * 100;
        $weighted_traz = $base_traz * $coefficient;
        return max(0, min(10000, $weighted_traz));
    }
}

if (!function_exists('calculate_overall_traz')) {
    function calculate_overall_traz($scores) {
        if (empty($scores)) return 0;
        $total_weighted_traz = 0;
        $total_coefficient = 0;
        foreach ($scores as $score) {
            $total_weighted_traz += $score['traz'];
            $total_coefficient += $score['coefficient'];
        }
        return $total_coefficient > 0 ? round($total_weighted_traz / $total_coefficient, 0) : 0;
    }
}

// سیستم پیام‌رسانی
if (!function_exists('send_message')) {
    function send_message($sender_id, $receiver_id, $subject, $message) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $sender_id, $receiver_id, $subject, $message);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}

if (!function_exists('get_user_messages')) {
    function get_user_messages($user_id, $limit = 50) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("
            SELECT m.*, u_sender.name as sender_name, u_receiver.name as receiver_name
            FROM messages m
            LEFT JOIN users u_sender ON m.sender_id = u_sender.id
            LEFT JOIN users u_receiver ON m.receiver_id = u_receiver.id
            WHERE m.sender_id = ? OR m.receiver_id = ?
            ORDER BY m.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("iii", $user_id, $user_id, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
        $stmt->close();
        return $messages;
    }
}

if (!function_exists('mark_message_as_read')) {
    function mark_message_as_read($message_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("UPDATE messages SET is_read = TRUE WHERE id = ?");
        $stmt->bind_param("i", $message_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}

if (!function_exists('count_unread_messages')) {
    function count_unread_messages($user_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = FALSE");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['unread_count'];
        $stmt->close();
        return $count;
    }
}

// توابع تکالیف
if (!function_exists('get_student_homeworks')) {
    function get_student_homeworks($student_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("
            SELECT h.*, u.name as teacher_name
            FROM homeworks h 
            JOIN users u ON h.created_by = u.id 
            WHERE h.student_id = ? 
            ORDER BY h.deadline ASC
        ");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $homeworks = [];
        while ($row = $result->fetch_assoc()) {
            $homeworks[] = $row;
        }
        $stmt->close();
        return $homeworks;
    }
}

if (!function_exists('get_teacher_homeworks')) {
    function get_teacher_homeworks($teacher_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("
            SELECT h.*, u.name as student_name, u.code as student_code
            FROM homeworks h 
            JOIN users u ON h.student_id = u.id 
            WHERE h.created_by = ? 
            ORDER BY h.created_at DESC
        ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $homeworks = [];
        while ($row = $result->fetch_assoc()) {
            $homeworks[] = $row;
        }
        $stmt->close();
        return $homeworks;
    }
}

if (!function_exists('update_homework_progress')) {
    function update_homework_progress($homework_id, $student_id, $progress) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("SELECT progress_updates FROM homeworks WHERE id = ? AND student_id = ?");
        $stmt->bind_param("ii", $homework_id, $student_id);
        $stmt->execute();
        $stmt->bind_result($existing_progress);
        $stmt->fetch();
        $stmt->close();
        
        $progress_data = [];
        if (!empty($existing_progress)) {
            $progress_data = json_decode($existing_progress, true);
        }
        $progress_data[] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'progress' => $progress
        ];
        $progress_json = json_encode($progress_data, JSON_UNESCAPED_UNICODE);
        
        $update_stmt = $conn->prepare("UPDATE homeworks SET progress_updates = ? WHERE id = ? AND student_id = ?");
        $update_stmt->bind_param("sii", $progress_json, $homework_id, $student_id);
        $result = $update_stmt->execute();
        $update_stmt->close();
        return $result;
    }
}

if (!function_exists('can_edit_homework')) {
    function can_edit_homework($homework_id, $student_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("SELECT edit_requested, progress_updates FROM homeworks WHERE id = ? AND student_id = ?");
        $stmt->bind_param("ii", $homework_id, $student_id);
        $stmt->execute();
        $stmt->bind_result($edit_requested, $progress_updates);
        $stmt->fetch();
        $stmt->close();
        return $edit_requested || empty($progress_updates);
    }
}

if (!function_exists('request_homework_edit')) {
    function request_homework_edit($homework_id, $student_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("UPDATE homeworks SET edit_requested = 1 WHERE id = ? AND student_id = ?");
        $stmt->bind_param("ii", $homework_id, $student_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}

if (!function_exists('analyze_progress_trend')) {
    function analyze_progress_trend($percentages) {
        $valid_percentages = array_filter($percentages, function($p) { return !is_null($p); });
        if (count($valid_percentages) < 2) {
            return ['type' => 'not_enough_data', 'message' => 'داده کافی برای تحلیل موجود نیست'];
        }
        $changes = [];
        $prev = null;
        foreach ($percentages as $p) {
            if (!is_null($p)) {
                if (!is_null($prev)) $changes[] = $p - $prev;
                $prev = $p;
            }
        }
        $total_change = end($valid_percentages) - reset($valid_percentages);
        if ($total_change > 5) {
            return ['type' => 'improving', 'message' => '🎉 پیشرفت عالی دارید! روند صعودی ادامه دار باشد.', 'change' => $total_change];
        } elseif ($total_change > 2) {
            return ['type' => 'slightly_improving', 'message' => '📈 خوبه! کمی پیشرفت داشتید.', 'change' => $total_change];
        } elseif ($total_change >= -2) {
            return ['type' => 'stable', 'message' => '⚖️ وضعیت پایدار است. نیاز به تلاش بیشتر.', 'change' => $total_change];
        } elseif ($total_change >= -5) {
            return ['type' => 'slightly_declining', 'message' => '📉 کمی افت داشتید. نیاز به بررسی دارد.', 'change' => $total_change];
        } else {
            return ['type' => 'declining', 'message' => '⚠️ افت محسوس! نیاز به تمرین و پیگیری فوری.', 'change' => $total_change];
        }
    }
}

// توابع فایل آزمون
if (!function_exists('format_file_size')) {
    function format_file_size($bytes) {
        if ($bytes == 0) return "0 بایت";
        $k = 1024;
        $sizes = ["بایت", "کیلوبایت", "مگابایت", "گیگابایت"];
        $i = floor(log($bytes) / log($k));
        return number_format($bytes / pow($k, $i), 2) . " " . $sizes[$i];
    }
}

if (!function_exists('validate_exam_file')) {
    function validate_exam_file($file_path) {
        if (!file_exists($file_path)) return false;
        $allowed_mimes = [
            'application/pdf', 'application/zip', 'application/x-rar-compressed',
            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/plain', 'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_path);
        finfo_close($finfo);
        return in_array($mime_type, $allowed_mimes);
    }
}

if (!function_exists('gregorian_to_jalali_string')) {
    function gregorian_to_jalali_string($gregorian_date, $format = 'Y/m/d H:i:s') {
        if (empty($gregorian_date) || $gregorian_date == '0000-00-00 00:00:00') return '';
        $timestamp = strtotime($gregorian_date);
        if ($timestamp === false) return '';
        $g_year = date('Y', $timestamp);
        $g_month = date('m', $timestamp);
        $g_day = date('d', $timestamp);
        $g_hour = date('H', $timestamp);
        $g_minute = date('i', $timestamp);
        $g_second = date('s', $timestamp);
        $j_date = gregorian_to_jalali($g_year, $g_month, $g_day);
        if (!$j_date) return '';
        list($j_year, $j_month, $j_day) = $j_date;
        return str_replace(
            ['Y', 'm', 'd', 'H', 'i', 's'],
            [sprintf('%04d', $j_year), sprintf('%02d', $j_month), sprintf('%02d', $j_day), $g_hour, $g_minute, $g_second],
            $format
        );
    }
}

if (!function_exists('english_to_persian')) {
    function english_to_persian($string) {
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($english, $persian, $string);
    }
}

if (!function_exists('persian_to_english')) {
    function persian_to_english($string) {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($persian, $english, $string);
    }
}

// پشتیبان‌گیری
if (!function_exists('create_database_backup')) {
    function create_database_backup($tables = '*') {
        $conn = get_db_connection();
        $return = '';
        $return .= "-- --------------------------------------------------------\n";
        $return .= "-- پشتیبان گیری از سیستم آزمون دبیرستان فرهنگ جیرفت\n";
        $return .= "-- تاریخ ایجاد: " . date('Y/m/d H:i:s') . "\n";
        $return .= "-- --------------------------------------------------------\n\n";
        $return .= "SET FOREIGN_KEY_CHECKS=0;\n";
        $return .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
        $return .= "SET AUTOCOMMIT = 0;\n";
        $return .= "START TRANSACTION;\n";
        $return .= "SET time_zone = \"+00:00\";\n\n";
        
        if ($tables == '*') {
            $tables = array();
            $result = $conn->query("SHOW TABLES");
            while ($row = $result->fetch_row()) {
                $tables[] = $row[0];
            }
        } else {
            $tables = is_array($tables) ? $tables : explode(',', $tables);
        }
        
        foreach ($tables as $table) {
            $result = $conn->query("SHOW CREATE TABLE `$table`");
            $row = $result->fetch_row();
            $return .= "\n-- --------------------------------------------------------\n\n";
            $return .= "--\n-- ساختار جدول `$table`\n--\n\n";
            $return .= "DROP TABLE IF EXISTS `$table`;\n";
            $return .= $row[1] . ";\n\n";
            
            $result = $conn->query("SELECT * FROM `$table`");
            $num_fields = $result->field_count;
            if ($result->num_rows > 0) {
                $return .= "--\n-- دیتای جدول `$table`\n--\n\n";
                while ($row = $result->fetch_row()) {
                    $return .= "INSERT INTO `$table` VALUES(";
                    for ($j = 0; $j < $num_fields; $j++) {
                        if (isset($row[$j])) {
                            $row[$j] = addslashes($row[$j]);
                            $row[$j] = str_replace("\n", "\\n", $row[$j]);
                            $row[$j] = str_replace("\r", "\\r", $row[$j]);
                            $return .= '"' . $row[$j] . '"';
                        } else {
                            $return .= 'NULL';
                        }
                        if ($j < ($num_fields - 1)) $return .= ',';
                    }
                    $return .= ");\n";
                }
                $return .= "\n";
            }
        }
        $return .= "SET FOREIGN_KEY_CHECKS=1;\n";
        $return .= "COMMIT;\n";
        return $return;
    }
}

if (!function_exists('backup_database_to_file')) {
    function backup_database_to_file() {
        $backup_dir = 'backups/';
        if (!is_dir($backup_dir)) mkdir($backup_dir, 0755, true);
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $filepath = $backup_dir . $filename;
        $backup_content = create_database_backup();
        if (file_put_contents($filepath, $backup_content) !== false) {
            if (class_exists('ZipArchive')) {
                $zip = new ZipArchive();
                $zip_filename = $backup_dir . 'backup_' . date('Y-m-d_H-i-s') . '.zip';
                if ($zip->open($zip_filename, ZipArchive::CREATE) === TRUE) {
                    $zip->addFile($filepath, $filename);
                    $zip->close();
                    unlink($filepath);
                    return ['success' => true, 'filename' => basename($zip_filename), 'filepath' => $zip_filename, 'size' => filesize($zip_filename), 'message' => 'پشتیبان با موفقیت ایجاد و فشرده شد.'];
                }
            }
            return ['success' => true, 'filename' => $filename, 'filepath' => $filepath, 'size' => filesize($filepath), 'message' => 'پشتیبان با موفقیت ایجاد شد. (فشرده نشد)'];
        } else {
            return ['success' => false, 'error' => 'خطا در ایجاد فایل پشتیبان'];
        }
    }
}

if (!function_exists('get_backup_files')) {
    function get_backup_files() {
        $backup_dir = 'backups/';
        $backup_files = [];
        if (is_dir($backup_dir)) {
            $files = glob($backup_dir . 'backup_*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    $backup_files[] = ['name' => basename($file), 'path' => $file, 'size' => filesize($file), 'time' => filemtime($file)];
                }
            }
            usort($backup_files, function($a, $b) { return $b['time'] - $a['time']; });
        }
        return $backup_files;
    }
}

// توابع حذف پیام
if (!function_exists('delete_message')) {
    function delete_message($message_id, $user_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("DELETE FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
        $stmt->bind_param("iii", $message_id, $user_id, $user_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}

if (!function_exists('delete_all_messages_to_student')) {
    function delete_all_messages_to_student($admin_id, $student_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("DELETE FROM messages WHERE sender_id = ? AND receiver_id = ?");
        $stmt->bind_param("ii", $admin_id, $student_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}

if (!function_exists('delete_all_messages_from_student')) {
    function delete_all_messages_from_student($admin_id, $student_id) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("DELETE FROM messages WHERE sender_id = ? AND receiver_id = ?");
        $stmt->bind_param("ii", $student_id, $admin_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}

if (!function_exists('delete_bulk_messages')) {
    function delete_bulk_messages($message_ids, $admin_id) {
        if (empty($message_ids)) return false;
        $conn = get_db_connection();
        $placeholders = implode(',', array_fill(0, count($message_ids), '?'));
        $types = str_repeat('i', count($message_ids)) . 'ii';
        $params = $message_ids;
        $params[] = $admin_id;
        $params[] = $admin_id;
        $sql = "DELETE FROM messages WHERE id IN ($placeholders) AND (sender_id = ? OR receiver_id = ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("خطا در آماده‌سازی query: " . $conn->error);
            return false;
        }
        $stmt->bind_param($types, ...$params);
        $result = $stmt->execute();
        if (!$result) error_log("خطا در اجرای query: " . $stmt->error);
        $stmt->close();
        return $result;
    }
}

if (!function_exists('get_user_messages_with_filter')) {
    function get_user_messages_with_filter($user_id, $student_id = null, $limit = 100) {
        $conn = get_db_connection();
        $query = "
            SELECT m.*, u_sender.name as sender_name, u_receiver.name as receiver_name
            FROM messages m
            LEFT JOIN users u_sender ON m.sender_id = u_sender.id
            LEFT JOIN users u_receiver ON m.receiver_id = u_receiver.id
            WHERE (m.sender_id = ? OR m.receiver_id = ?)
        ";
        $params = [$user_id, $user_id];
        $types = "ii";
        if ($student_id) {
            $query .= " AND (m.sender_id = ? OR m.receiver_id = ?)";
            $params[] = $student_id;
            $params[] = $student_id;
            $types .= "ii";
        }
        $query .= " ORDER BY m.created_at DESC LIMIT ?";
        $params[] = $limit;
        $types .= "i";
        
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            error_log("خطا در آماده‌سازی query: " . $conn->error);
            return [];
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
        $stmt->close();
        return $messages;
    }
}

if (!function_exists('send_message_to_all_students')) {
    function send_message_to_all_students($admin_id, $subject, $message) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("SELECT id FROM users WHERE role = 'student'");
        $stmt->execute();
        $result = $stmt->get_result();
        $success_count = 0;
        $total_count = 0;
        while ($student = $result->fetch_assoc()) {
            $total_count++;
            $send_stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
            $send_stmt->bind_param("iiss", $admin_id, $student['id'], $subject, $message);
            if ($send_stmt->execute()) $success_count++;
            $send_stmt->close();
        }
        $stmt->close();
        return ['success' => $success_count, 'total' => $total_count, 'all_success' => ($success_count === $total_count)];
    }
}
?>