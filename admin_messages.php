<?php
// File: admin_messages.php
ob_start();

// مدیریت session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'db_connect.php';

// بررسی دسترسی ادمین
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];
$success_message = '';
$error_message = '';
$warning_message = '';

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// ============================================
// بخش پردازش درخواست‌ها
// ============================================

// ارسال پیام جدید
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['csrf_token']) && hash_equals($csrf_token, $_POST['csrf_token'])) {
    
    // 1. ارسال پیام جدید
    if (isset($_POST['send_message'])) {
        $student_id = $_POST['student_id'] ?? '';
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        
        if (empty($subject) || empty($message)) {
            $error_message = 'لطفاً موضوع و متن پیام را وارد کنید.';
        } else {
            if ($student_id === 'all') {
                // ارسال به همه دانش‌آموزان
                $result = send_message_to_all_students($admin_id, $subject, $message);
                if ($result['success'] > 0) {
                    log_activity($admin_id, "ارسال پیام گروهی به همه دانش‌آموزان", 
                        "موضوع: $subject | تعداد: {$result['success']}/{$result['total']}");
                    $success_message = "پیام با موفقیت به {$result['success']} دانش‌آموز ارسال شد.";
                } else {
                    $error_message = 'خطا در ارسال پیام گروهی.';
                }
            } else {
                $student_id = (int)$student_id;
                if ($student_id > 0) {
                    if (send_message($admin_id, $student_id, $subject, $message)) {
                        log_activity($admin_id, "ارسال پیام به دانش‌آموز", 
                            "دانش‌آموز ID: $student_id | موضوع: $subject");
                        $success_message = 'پیام با موفقیت ارسال شد.';
                    } else {
                        $error_message = 'خطا در ارسال پیام. لطفاً مجدداً تلاش کنید.';
                    }
                } else {
                    $error_message = 'لطفاً دانش‌آموز معتبری انتخاب کنید.';
                }
            }
        }
    }
    
    // 2. حذف گروهی پیام‌ها
    if (isset($_POST['delete_selected'])) {
        $message_ids = $_POST['message_ids'] ?? [];
        $message_ids = array_map('intval', $message_ids);
        $message_ids = array_filter($message_ids, function($id) { return $id > 0; });
        
        if (!empty($message_ids)) {
            $count = count($message_ids);
            
            // استفاده از تابع admin_delete_bulk_messages
            if (function_exists('admin_delete_bulk_messages')) {
                if (admin_delete_bulk_messages($message_ids, $admin_id)) {
                    log_activity($admin_id, "حذف گروهی پیام‌ها", 
                        "تعداد: $count | IDs: " . implode(',', $message_ids));
                    $success_message = "$count پیام با موفقیت حذف شد.";
                    
                    // ریدایرکت برای جلوگیری از رفرش
                    header("Location: admin_panel.php?tab=messages&success=bulk_delete&count=$count");
                    exit;
                } else {
                    $error_message = 'خطا در حذف پیام‌ها.';
                }
            } else {
                // اگر تابع وجود نداشت، به صورت تکی حذف می‌کنیم
                $deleted_count = 0;
                foreach ($message_ids as $message_id) {
                    if (function_exists('admin_delete_message')) {
                        if (admin_delete_message($message_id, $admin_id)) {
                            $deleted_count++;
                        }
                    }
                }
                
                if ($deleted_count > 0) {
                    log_activity($admin_id, "حذف گروهی پیام‌ها", 
                        "تعداد: $deleted_count/$count | IDs: " . implode(',', $message_ids));
                    $success_message = "$deleted_count پیام با موفقیت حذف شد.";
                    
                    // ریدایرکت
                    header("Location: admin_panel.php?tab=messages&success=bulk_delete&count=$deleted_count");
                    exit;
                } else {
                    $error_message = 'هیچ پیامی حذف نشد. ممکن است پیام‌ها وجود نداشته یا شما دسترسی لازم را ندارید.';
                }
            }
        } else {
            $warning_message = 'هیچ پیامی برای حذف انتخاب نشده است.';
        }
    }
    
    // 3. حذف همه پیام‌های یک دانش‌آموز
    if (isset($_POST['delete_all_student_messages'])) {
        $student_id = (int)($_POST['delete_student_id'] ?? 0);
        $delete_type = $_POST['delete_type'] ?? '';
        
        if ($student_id > 0 && in_array($delete_type, ['sent', 'received', 'both'])) {
            $student_name = get_student_name_by_id($student_id);
            $student_name_display = $student_name ?: "ID: $student_id";
            
            $total_deleted = 0;
            $conn = get_db_connection();
            
            if ($delete_type === 'sent' || $delete_type === 'both') {
                $stmt = $conn->prepare("DELETE FROM messages WHERE sender_id = ? AND receiver_id = ?");
                $stmt->bind_param("ii", $admin_id, $student_id);
                if ($stmt->execute()) {
                    $total_deleted += $stmt->affected_rows;
                }
                $stmt->close();
            }
            
            if ($delete_type === 'received' || $delete_type === 'both') {
                $stmt = $conn->prepare("DELETE FROM messages WHERE sender_id = ? AND receiver_id = ?");
                $stmt->bind_param("ii", $student_id, $admin_id);
                if ($stmt->execute()) {
                    $total_deleted += $stmt->affected_rows;
                }
                $stmt->close();
            }
            
//             $conn->close();
            
            log_activity($admin_id, "حذف همه پیام‌های دانش‌آموز", 
                "دانش‌آموز: $student_name_display | نوع: $delete_type | تعداد: $total_deleted");
            
            $success_message = "$total_deleted پیام مربوط به $student_name_display حذف شد.";
            
            // ریدایرکت
            header("Location: admin_panel.php?tab=messages&success=student_delete&count=$total_deleted");
            exit;
        } else {
            $error_message = 'پارامترهای حذف نامعتبر است.';
        }
    }
}

// 4. علامت‌گذاری پیام به عنوان خوانده شده
if (isset($_GET['mark_read'])) {
    $message_id = (int)$_GET['mark_read'];
    if ($message_id > 0 && mark_message_as_read($message_id)) {
        $success_message = 'پیام به عنوان خوانده شده علامت‌گذاری شد.';
    }
}

// پردازش حذف تک پیام با GET
if (isset($_GET['delete_single'])) {
    $message_id = (int)$_GET['delete_single'];
    if ($message_id > 0) {
        // استفاده از تابع delete_message از db_connect.php
        if (delete_message($message_id, $admin_id)) {
            $success_message = 'پیام با موفقیت حذف شد.';
            log_activity($admin_id, "حذف تک پیام", "پیام ID: $message_id");
            
            // ریدایرکت با حفظ فیلترها
            $redirect_url = "admin_panel.php?tab=messages&success=single_delete";
            if (isset($_GET['student_filter']) && $_GET['student_filter'] > 0) {
                $redirect_url .= "&student_filter=" . (int)$_GET['student_filter'];
            }
            if (isset($_GET['type']) && $_GET['type'] != 'all') {
                $redirect_url .= "&type=" . urlencode($_GET['type']);
            }
            if (isset($_GET['search']) && !empty($_GET['search'])) {
                $redirect_url .= "&search=" . urlencode($_GET['search']);
            }
            
            header("Location: $redirect_url");
            exit;
        } else {
            $error_message = 'پیام یافت نشد یا شما مجوز حذف آن را ندارید.';
        }
    }
}

// ============================================
// بخش دریافت داده‌ها
// ============================================

// دریافت فیلترها
$student_filter = isset($_GET['student_filter']) ? (int)$_GET['student_filter'] : 0;
$message_type = isset($_GET['type']) ? $_GET['type'] : 'all';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// دریافت پیام‌ها با فیلترها
$messages = get_filtered_messages_for_admin($admin_id, $student_filter, $message_type, $search_query);
$unread_count = count_unread_messages($admin_id);

// دریافت لیست دانش‌آموزان
$conn = get_db_connection();
$stmt = $conn->prepare("
    SELECT u.id, u.name, u.code, 
           (SELECT COUNT(*) FROM messages m WHERE m.receiver_id = u.id AND m.sender_id = ? AND m.is_read = 0) as unread_from_admin,
           (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id AND m.receiver_id = ? AND m.is_read = 0) as unread_to_admin
    FROM users u
    WHERE u.role = 'student' 
    ORDER BY u.name
");
$stmt->bind_param("ii", $admin_id, $admin_id);
$stmt->execute();
$students_result = $stmt->get_result();
$students = [];
$student_stats = ['total' => 0, 'with_unread' => 0];
while ($student = $students_result->fetch_assoc()) {
    $students[] = $student;
    $student_stats['total']++;
    if ($student['unread_to_admin'] > 0) {
        $student_stats['with_unread']++;
    }
}
$stmt->close();
// $conn->close();

// آماده‌سازی برای پاسخ مستقیم
$reply_data = null;
if (isset($_GET['reply_to'])) {
    $reply_id = (int)$_GET['reply_to'];
    foreach ($messages as $msg) {
        if ($msg['id'] == $reply_id && $msg['sender_id'] != $admin_id) {
            $reply_data = $msg;
            break;
        }
    }
}

// ============================================
// توابع کمکی اختصاصی این صفحه
// ============================================

/**
 * دریافت نام دانش‌آموز بر اساس ID
 */
function get_student_name_by_id($student_id) {
    $conn = get_db_connection();
    $stmt = $conn->prepare("SELECT name FROM users WHERE id = ? AND role = 'student'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $stmt->bind_result($name);
    $stmt->fetch();
    $stmt->close();
//     $conn->close();
    return $name ?: null;
}

/**
 * دریافت پیام‌های فیلتر شده
 */
function get_filtered_messages_for_admin($admin_id, $student_id = 0, $type = 'all', $search = '', $limit = 200) {
    $conn = get_db_connection();
    
    $query = "
        SELECT m.*, 
               u_sender.name as sender_name,
               u_receiver.name as receiver_name,
               CASE 
                   WHEN m.sender_id = ? THEN 'sent'
                   ELSE 'received'
               END as message_direction
        FROM messages m
        LEFT JOIN users u_sender ON m.sender_id = u_sender.id
        LEFT JOIN users u_receiver ON m.receiver_id = u_receiver.id
        WHERE (m.sender_id = ? OR m.receiver_id = ?)
    ";
    
    $params = [$admin_id, $admin_id, $admin_id];
    $types = "iii";
    
    // فیلتر دانش‌آموز
    if ($student_id > 0) {
        $query .= " AND (m.sender_id = ? OR m.receiver_id = ?)";
        $params[] = $student_id;
        $params[] = $student_id;
        $types .= "ii";
    }
    
    // فیلتر نوع پیام
    if ($type === 'sent') {
        $query .= " AND m.sender_id = ?";
        $params[] = $admin_id;
        $types .= "i";
    } elseif ($type === 'received') {
        $query .= " AND m.receiver_id = ?";
        $params[] = $admin_id;
        $types .= "i";
    }
    
    // جستجو
    if (!empty($search)) {
        $search_term = "%$search%";
        $query .= " AND (m.subject LIKE ? OR m.message LIKE ? OR u_sender.name LIKE ? OR u_receiver.name LIKE ?)";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "ssss";
    }
    
    $query .= " ORDER BY m.created_at DESC LIMIT ?";
    $params[] = $limit;
    $types .= "i";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log("Error preparing query: " . $conn->error);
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
//     $conn->close();
    return $messages;
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سیستم پیام‌رسانی - پنل ادمین</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --success-color: #4cc9f0;
            --danger-color: #f72585;
            --warning-color: #f8961e;
            --info-color: #7209b7;
        }
        
        body {
            font-family: 'Vazirmatn', sans-serif;
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .main-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .header-gradient {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.5rem;
            border-radius: 0 0 15px 15px;
        }
        
        .message-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            margin-bottom: 1rem;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid transparent;
            position: relative;
        }
        
        .message-card.unread {
            border-left-color: var(--danger-color);
            background-color: rgba(247, 37, 133, 0.02);
        }
        
        .message-card.sent {
            border-left-color: var(--success-color);
        }
        
        .message-card.received {
            border-left-color: var(--primary-color);
        }
        
        .message-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .message-header {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            color: #495057;
            padding: 0.75rem 1rem;
            border-radius: 10px 10px 0 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .badge-custom {
            padding: 0.25em 0.75em;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.75rem;
        }
        
        .btn-custom {
            padding: 0.375rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
            border: none;
            font-size: 0.875rem;
        }
        
        .btn-custom:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(0,0,0,0.15);
        }
        
        .btn-custom-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        .btn-custom-danger {
            background: linear-gradient(135deg, var(--danger-color), #b5179e);
            color: white;
        }
        
        .btn-custom-success {
            background: linear-gradient(135deg, var(--success-color), #4895ef);
            color: white;
        }
        
        .form-control-custom {
            border-radius: 8px;
            border: 1px solid #ced4da;
            padding: 0.5rem 0.75rem;
            transition: all 0.2s;
        }
        
        .form-control-custom:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
        }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 1.25rem;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            transition: all 0.2s;
            border-top: 3px solid var(--primary-color);
            height: 100%;
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
        }
        
        .stats-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 0.75rem;
        }
        
        .filter-badge {
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .filter-badge:hover {
            transform: scale(1.05);
        }
        
        .message-content {
            max-height: 120px;
            overflow: hidden;
            position: relative;
        }
        
        .message-content.expanded {
            max-height: none;
        }
        
        .read-more-btn {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, white);
            padding: 1.5rem 0 0.25rem;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .header-gradient {
                padding: 1rem;
            }
            
            .stats-card {
                margin-bottom: 1rem;
            }
            
            .btn-custom {
                padding: 0.25rem 0.75rem;
                font-size: 0.75rem;
            }
        }
        
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(247, 37, 133, 0.7); }
            70% { box-shadow: 0 0 0 6px rgba(247, 37, 133, 0); }
            100% { box-shadow: 0 0 0 0 rgba(247, 37, 133, 0); }
        }
        
        .message-actions {
            position: absolute;
            top: 0.5rem;
            left: 0.5rem;
            opacity: 0;
            transition: opacity 0.2s;
        }
        
        .message-card:hover .message-actions {
            opacity: 1;
        }
        
        .select-checkbox {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            z-index: 10;
        }
        
        .message-subject {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.5rem;
        }
        
        .message-time {
            font-size: 0.75rem;
            color: #718096;
        }
        
        .message-preview {
            color: #4a5568;
            line-height: 1.5;
            font-size: 0.875rem;
        }
        
        .delete-btn-container {
            position: relative;
        }
        
        .delete-confirm {
            display: none;
            position: absolute;
            top: 0;
            left: 0;
            background: white;
            border: 1px solid #dc3545;
            border-radius: 8px;
            padding: 0.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 100;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-3">
        <div class="row justify-content-center">
            <div class="col-xxl-10">
                <div class="main-container">
                    <!-- هدر اصلی -->
                    <div class="header-gradient">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <h1 class="h3 mb-2">
                                    <i class="bi bi-chat-dots-fill me-2"></i>
                                    سیستم پیام‌رسانی
                                </h1>
                                <p class="mb-0 opacity-75">مدیریت ارتباط با دانش‌آموزان</p>
                            </div>
                            
                            <div class="d-flex align-items-center mt-2 mt-md-0">
                                <?php if ($unread_count > 0): ?>
                                    <div class="badge bg-danger badge-custom pulse-animation me-3">
                                        <i class="bi bi-envelope me-1"></i>
                                        <?php echo $unread_count; ?> پیام خوانده نشده
                                    </div>
                                <?php endif; ?>
                                
                                <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#deleteStudentModal">
                                    <i class="bi bi-trash"></i>
                                    مدیریت حذف
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- پیام‌های سیستم -->
                    <div class="container-fluid p-3">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i>
                                <div><?php echo $success_message; ?></div>
                                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <div><?php echo $error_message; ?></div>
                                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($warning_message): ?>
                            <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center" role="alert">
                                <i class="bi bi-info-circle-fill me-2"></i>
                                <div><?php echo $warning_message; ?></div>
                                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="row g-3">
                            <!-- سایدبار سمت چپ -->
                            <div class="col-lg-4">
                                <!-- کارت ارسال پیام -->
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-header bg-success text-white py-2">
                                        <h5 class="mb-0">
                                            <i class="bi bi-send-plus me-2"></i>
                                            ارسال پیام جدید
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="post" id="messageForm">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">
                                                    <i class="bi bi-person me-1"></i> دانش‌آموز مقصد
                                                </label>
                                                <select name="student_id" class="form-select form-control-custom" required>
                                                    <option value="">-- انتخاب کنید --</option>
                                                    <option value="all" data-icon="🎯">🎯 همه دانش‌آموزان</option>
                                                    <?php foreach ($students as $student): 
                                                        $has_unread = $student['unread_to_admin'] > 0;
                                                    ?>
                                                        <option value="<?php echo $student['id']; ?>" 
                                                            <?php echo ($reply_data && $reply_data['sender_id'] == $student['id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($student['name']); ?> 
                                                            (<?php echo htmlspecialchars($student['code']); ?>)
                                                            <?php if ($has_unread): ?> <span class="text-danger">🔔</span><?php endif; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">
                                                    <i class="bi bi-chat-square-text me-1"></i> موضوع پیام
                                                </label>
                                                <input type="text" name="subject" class="form-control form-control-custom" required
                                                       placeholder="مثال: اطلاعیه مهم"
                                                       value="<?php echo $reply_data ? 'پاسخ: ' . htmlspecialchars($reply_data['subject']) : ''; ?>">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">
                                                    <i class="bi bi-pencil me-1"></i> متن پیام
                                                </label>
                                                <textarea name="message" class="form-control form-control-custom" rows="5" required
                                                          placeholder="متن پیام خود را اینجا بنویسید..."
                                                          id="messageTextarea"><?php if ($reply_data): ?><?php echo "\n\n--- پیام قبلی ---\n" . htmlspecialchars($reply_data['message']); ?><?php endif; ?></textarea>
                                                <div class="form-text">
                                                    <i class="bi bi-info-circle me-1"></i>
                                                    <?php if ($reply_data): ?>
                                                        در حال پاسخ به پیام از <strong><?php echo htmlspecialchars($reply_data['sender_name']); ?></strong>
                                                    <?php else: ?>
                                                        پیام شما برای دانش‌آموز انتخاب شده ارسال خواهد شد
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="d-grid gap-2">
                                                <button type="submit" name="send_message" class="btn btn-custom-success btn-custom">
                                                    <i class="bi bi-send-check me-1"></i>
                                                    <?php echo $reply_data ? 'ارسال پاسخ' : 'ارسال پیام'; ?>
                                                </button>
                                                
                                                <?php if ($reply_data): ?>
                                                    <a href="?tab=messages" class="btn btn-secondary btn-sm">
                                                        <i class="bi bi-x-circle me-1"></i> لغو پاسخ
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <!-- آمار و گزارش -->
                                <div class="row g-2">
                                    <div class="col-md-6 col-lg-12">
                                        <div class="stats-card">
                                            <div class="stats-icon">
                                                <i class="bi bi-chat-left-text"></i>
                                            </div>
                                            <h6 class="text-muted mb-1">کل پیام‌ها</h6>
                                            <h4 class="mb-0 text-primary"><?php echo number_format(count($messages)); ?></h4>
                                            <small class="text-muted">در این صفحه</small>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 col-lg-12">
                                        <div class="stats-card" style="border-top-color: var(--danger-color);">
                                            <div class="stats-icon" style="color: var(--danger-color);">
                                                <i class="bi bi-envelope-exclamation"></i>
                                            </div>
                                            <h6 class="text-muted mb-1">خوانده نشده</h6>
                                            <h4 class="mb-0 text-danger"><?php echo $unread_count; ?></h4>
                                            <small class="text-muted">نیاز به بررسی</small>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 col-lg-12">
                                        <div class="stats-card" style="border-top-color: var(--success-color);">
                                            <div class="stats-icon" style="color: var(--success-color);">
                                                <i class="bi bi-people"></i>
                                            </div>
                                            <h6 class="text-muted mb-1">دانش‌آموزان</h6>
                                            <h4 class="mb-0 text-success"><?php echo $student_stats['total']; ?></h4>
                                            <small class="text-muted"><?php echo $student_stats['with_unread']; ?> نفر پیام خوانده نشده دارند</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- بخش اصلی پیام‌ها -->
                            <div class="col-lg-8">
                                <!-- هدر و فیلترها -->
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-body p-2">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <h5 class="mb-0">
                                                <i class="bi bi-chat-left-text text-primary me-2"></i>
                                                تاریخچه پیام‌ها
                                                <small class="text-muted ms-2">(<?php echo count($messages); ?> پیام)</small>
                                            </h5>
                                            
                                            <div class="d-flex flex-wrap gap-1">
                                                <!-- فیلتر نوع -->
                                                <div class="dropdown">
                                                    <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                        <i class="bi bi-filter me-1"></i>
                                                        <?php 
                                                        $type_labels = [
                                                            'all' => 'همه پیام‌ها',
                                                            'sent' => 'پیام‌های ارسالی',
                                                            'received' => 'پیام‌های دریافتی'
                                                        ];
                                                        echo $type_labels[$message_type] ?? 'نوع پیام';
                                                        ?>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <a class="dropdown-item <?php echo $message_type === 'all' ? 'active' : ''; ?>" 
                                                               href="?tab=messages&type=all<?php echo $student_filter ? "&student_filter=$student_filter" : ''; ?><?php echo $search_query ? "&search=" . urlencode($search_query) : ''; ?>">
                                                                همه پیام‌ها
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item <?php echo $message_type === 'sent' ? 'active' : ''; ?>" 
                                                               href="?tab=messages&type=sent<?php echo $student_filter ? "&student_filter=$student_filter" : ''; ?><?php echo $search_query ? "&search=" . urlencode($search_query) : ''; ?>">
                                                                پیام‌های ارسالی
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item <?php echo $message_type === 'received' ? 'active' : ''; ?>" 
                                                               href="?tab=messages&type=received<?php echo $student_filter ? "&student_filter=$student_filter" : ''; ?><?php echo $search_query ? "&search=" . urlencode($search_query) : ''; ?>">
                                                                پیام‌های دریافتی
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                                
                                                <!-- فیلتر دانش‌آموز -->
                                                <?php if ($students): ?>
                                                    <div class="dropdown">
                                                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                            <i class="bi bi-person me-1"></i>
                                                            <?php 
                                                            if ($student_filter) {
                                                                $student_name = 'دانش‌آموز';
                                                                foreach ($students as $s) {
                                                                    if ($s['id'] == $student_filter) {
                                                                        $student_name = $s['name'];
                                                                        break;
                                                                    }
                                                                }
                                                                echo mb_strlen($student_name) > 15 ? mb_substr($student_name, 0, 15) . '...' : $student_name;
                                                            } else {
                                                                echo 'همه دانش‌آموزان';
                                                            }
                                                            ?>
                                                        </button>
                                                        <ul class="dropdown-menu" style="max-height: 300px; overflow-y: auto;">
                                                            <li>
                                                                <a class="dropdown-item <?php echo !$student_filter ? 'active' : ''; ?>" 
                                                                   href="?tab=messages&type=<?php echo $message_type; ?><?php echo $search_query ? "&search=" . urlencode($search_query) : ''; ?>">
                                                                    همه دانش‌آموزان
                                                                </a>
                                                            </li>
                                                            <?php foreach ($students as $student): ?>
                                                                <li>
                                                                    <a class="dropdown-item <?php echo $student_filter == $student['id'] ? 'active' : ''; ?>" 
                                                                       href="?tab=messages&type=<?php echo $message_type; ?>&student_filter=<?php echo $student['id']; ?><?php echo $search_query ? "&search=" . urlencode($search_query) : ''; ?>">
                                                                        <?php echo htmlspecialchars($student['name']); ?>
                                                                        <?php if ($student['unread_to_admin'] > 0): ?>
                                                                            <span class="badge bg-danger float-end ms-2"><?php echo $student['unread_to_admin']; ?></span>
                                                                        <?php endif; ?>
                                                                    </a>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- جستجو -->
                                                <form method="get" class="d-flex">
                                                    <input type="hidden" name="tab" value="messages">
                                                    <input type="hidden" name="type" value="<?php echo $message_type; ?>">
                                                    <?php if ($student_filter): ?>
                                                        <input type="hidden" name="student_filter" value="<?php echo $student_filter; ?>">
                                                    <?php endif; ?>
                                                    <div class="input-group input-group-sm" style="width: 200px;">
                                                        <input type="text" name="search" class="form-control" 
                                                               placeholder="جستجو..." value="<?php echo htmlspecialchars($search_query); ?>">
                                                        <button class="btn btn-outline-primary" type="submit">
                                                            <i class="bi bi-search"></i>
                                                        </button>
                                                        <?php if ($search_query): ?>
                                                            <a href="?tab=messages&type=<?php echo $message_type; ?><?php echo $student_filter ? "&student_filter=$student_filter" : ''; ?>" 
                                                               class="btn btn-outline-danger">
                                                                <i class="bi bi-x"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- لیست پیام‌ها -->
                                <div class="card border-0 shadow-sm">
                                    <div class="card-body p-2">
                                        <?php if (empty($messages)): ?>
                                            <div class="text-center py-4">
                                                <i class="bi bi-chat-square-text display-4 text-muted"></i>
                                                <h5 class="text-muted mt-3">هیچ پیامی یافت نشد</h5>
                                                <p class="text-muted mb-0">با استفاده از فیلترها یا جستجو می‌توانید پیام‌ها را بیابید.</p>
                                            </div>
                                        <?php else: ?>
                                            <form method="post" id="bulkActionsForm" onsubmit="return confirmBulkDelete()">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                
                                                <!-- هدر حذف گروهی -->
                                                <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-light rounded">
                                                    <div class="form-check mb-0">
                                                        <input class="form-check-input" type="checkbox" id="selectAllMessages">
                                                        <label class="form-check-label" for="selectAllMessages">
                                                            انتخاب همه
                                                        </label>
                                                        <span class="text-muted ms-2">
                                                            (<span id="selectedCount">0</span> مورد انتخاب شده)
                                                        </span>
                                                    </div>
                                                    
                                                    <div class="d-flex gap-1">
                                                        <button type="button" class="btn btn-outline-success btn-sm" 
                                                                onclick="markSelectedAsRead()">
                                                            <i class="bi bi-check-lg me-1"></i> علامت خوانده شده
                                                        </button>
                                                        <button type="submit" name="delete_selected" class="btn btn-danger btn-sm">
                                                            <i class="bi bi-trash me-1"></i> حذف انتخاب شده‌ها
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <!-- لیست پیام‌ها -->
                                                <div class="messages-list" id="messagesContainer">
                                                    <?php foreach ($messages as $message): 
                                                        $is_sent = $message['sender_id'] == $admin_id;
                                                        $is_unread = !$message['is_read'] && !$is_sent;
                                                        $other_person = $is_sent ? $message['receiver_name'] : $message['sender_name'];
                                                        $other_id = $is_sent ? $message['receiver_id'] : $message['sender_id'];
                                                        $message_class = $is_sent ? 'sent' : 'received';
                                                        if ($is_unread) $message_class .= ' unread';
                                                        $message_preview = mb_strlen($message['message']) > 150 ? 
                                                            mb_substr($message['message'], 0, 150) . '...' : $message['message'];
                                                        
                                                        // ساخت لینک حذف ساده و واضح
                                                        $delete_url = "?tab=messages&delete_single=" . $message['id'];
                                                        if ($student_filter) {
                                                            $delete_url .= "&student_filter=" . $student_filter;
                                                        }
                                                        if ($message_type && $message_type != 'all') {
                                                            $delete_url .= "&type=" . $message_type;
                                                        }
                                                        if ($search_query) {
                                                            $delete_url .= "&search=" . urlencode($search_query);
                                                        }
                                                    ?>
                                                        <div class="message-card <?php echo $message_class; ?>" 
                                                             id="message-<?php echo $message['id']; ?>"
                                                             data-message-id="<?php echo $message['id']; ?>">
                                                            
                                                            <!-- چک‌باکس انتخاب -->
                                                            <div class="select-checkbox">
                                                                <input class="form-check-input message-checkbox" 
                                                                       type="checkbox" 
                                                                       name="message_ids[]" 
                                                                       value="<?php echo $message['id']; ?>"
                                                                       id="check_<?php echo $message['id']; ?>">
                                                            </div>
                                                            
                                                            <div class="message-header">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <?php if ($is_sent): ?>
                                                                        <i class="bi bi-send-check text-success"></i>
                                                                        <strong class="text-success">ارسال به:</strong>
                                                                    <?php else: ?>
                                                                        <i class="bi bi-envelope text-primary"></i>
                                                                        <strong class="text-primary">دریافت از:</strong>
                                                                    <?php endif; ?>
                                                                    <span class="fw-bold"><?php echo htmlspecialchars($other_person); ?></span>
                                                                    
                                                                    <?php if ($is_unread): ?>
                                                                        <span class="badge bg-danger badge-custom ms-2">
                                                                            <i class="bi bi-star me-1"></i> جدید
                                                                        </span>
                                                                    <?php endif; ?>
                                                                </div>
                                                                
                                                                <small class="opacity-75">
                                                                    <i class="bi bi-clock me-1"></i>
                                                                    <?php echo date('Y/m/d H:i', strtotime($message['created_at'])); ?>
                                                                </small>
                                                            </div>
                                                            
                                                            <div class="card-body">
                                                                <h6 class="message-subject">
                                                                    <i class="bi bi-chat-square-quote text-primary me-2"></i>
                                                                    <?php echo htmlspecialchars($message['subject']); ?>
                                                                </h6>
                                                                
                                                                <div class="message-content" id="content-<?php echo $message['id']; ?>">
                                                                    <p class="message-preview mb-0">
                                                                        <?php echo nl2br(htmlspecialchars($message_preview)); ?>
                                                                    </p>
                                                                    
                                                                    <?php if (strlen($message['message']) > 150): ?>
                                                                        <div class="read-more-btn">
                                                                            <button type="button" class="btn btn-sm btn-link text-primary p-0" 
                                                                                    onclick="toggleMessageContent(<?php echo $message['id']; ?>)">
                                                                                <i class="bi bi-chevron-down"></i> نمایش بیشتر
                                                                            </button>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                                
                                                                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                                                                    <div class="d-flex gap-1">
                                                                        <?php if (!$is_sent && $is_unread): ?>
                                                                            <a href="?tab=messages&mark_read=<?php echo $message['id']; ?>&type=<?php echo $message_type; ?><?php echo $student_filter ? "&student_filter=$student_filter" : ''; ?><?php echo $search_query ? "&search=" . urlencode($search_query) : ''; ?>" 
                                                                               class="btn btn-success btn-sm">
                                                                                <i class="bi bi-check-lg me-1"></i> خوانده شده
                                                                            </a>
                                                                        <?php endif; ?>
                                                                        
                                                                        <?php if (!$is_sent): ?>
                                                                            <a href="?tab=messages&reply_to=<?php echo $message['id']; ?>" 
                                                                               class="btn btn-info btn-sm">
                                                                                <i class="bi bi-reply me-1"></i> پاسخ
                                                                            </a>
                                                                        <?php endif; ?>
                                                                        
                                                                        <!-- دکمه حذف اصلاح شده -->
                                                                        <div class="delete-btn-container">
                                                                            <a href="<?php echo $delete_url; ?>"
                                                                               class="btn btn-danger btn-sm delete-single-btn"
                                                                               onclick="return confirmDeleteSingle(<?php echo $message['id']; ?>, '<?php echo htmlspecialchars($message['subject']); ?>')">
                                                                                <i class="bi bi-trash me-1"></i> حذف
                                                                            </a>
                                                                        </div>
                                                                    </div>
                                                                    
                                                                    <div>
                                                                        <a href="?tab=messages&student_filter=<?php echo $other_id; ?>&type=<?php echo $message_type; ?><?php echo $search_query ? "&search=" . urlencode($search_query) : ''; ?>" 
                                                                           class="btn btn-outline-secondary btn-sm">
                                                                            <i class="bi bi-filter me-1"></i> فیلتر <?php echo htmlspecialchars($other_person); ?>
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                
                                                <!-- پاگیشن -->
                                                <?php if (count($messages) >= 200): ?>
                                                    <div class="text-center mt-3">
                                                        <div class="alert alert-info py-2">
                                                            <i class="bi bi-info-circle me-2"></i>
                                                            تنها ۲۰۰ پیام آخر نمایش داده می‌شود. از فیلترها برای جستجوی دقیق‌تر استفاده کنید.
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal حذف دانش‌آموز -->
    <div class="modal fade" id="deleteStudentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-trash me-2"></i> مدیریت حذف پیام‌ها
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" onsubmit="return confirm('⚠️ آیا مطمئن هستید؟\nاین عمل تمام پیام‌های انتخاب شده را حذف می‌کند.')">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">دانش‌آموز</label>
                            <select name="delete_student_id" class="form-select" required>
                                <option value="">-- انتخاب دانش‌آموز --</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['name'] . ' (' . $student['code'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">نوع پیام‌ها برای حذف</label>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="delete_type" 
                                       id="delete_sent" value="sent" checked>
                                <label class="form-check-label" for="delete_sent">
                                    <i class="bi bi-send text-success me-1"></i>
                                    پیام‌های ارسالی من به این دانش‌آموز
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="delete_type" 
                                       id="delete_received" value="received">
                                <label class="form-check-label" for="delete_received">
                                    <i class="bi bi-envelope text-primary me-1"></i>
                                    پیام‌های دریافتی من از این دانش‌آموز
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="delete_type" 
                                       id="delete_both" value="both">
                                <label class="form-check-label" for="delete_both">
                                    <i class="bi bi-arrow-left-right text-warning me-1"></i>
                                    تمام پیام‌های مبادله شده با این دانش‌آموز
                                </label>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            این عملیات غیرقابل بازگشت است! قبل از تأیید مطمئن شوید.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">لغو</button>
                        <button type="submit" name="delete_all_student_messages" class="btn btn-danger">
                            <i class="bi bi-trash-fill me-1"></i> حذف پیام‌ها
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // مدیریت انتخاب گروهی
        const selectAllCheckbox = document.getElementById('selectAllMessages');
        const messageCheckboxes = document.querySelectorAll('.message-checkbox');
        const selectedCountSpan = document.getElementById('selectedCount');
        
        function updateSelectedCount() {
            const checkedCount = document.querySelectorAll('.message-checkbox:checked').length;
            selectedCountSpan.textContent = checkedCount;
        }
        
        selectAllCheckbox.addEventListener('change', function() {
            const isChecked = this.checked;
            messageCheckboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
            updateSelectedCount();
        });
        
        messageCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', updateSelectedCount);
        });
        
        // اتورایز textarea
        const textarea = document.getElementById('messageTextarea');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            // تنظیم ارتفاع اولیه
            setTimeout(() => {
                textarea.style.height = (textarea.scrollHeight) + 'px';
            }, 100);
        }
        
        // نمایش/مخفی کردن متن کامل پیام
        function toggleMessageContent(messageId) {
            const content = document.getElementById('content-' + messageId);
            const btn = content.querySelector('.read-more-btn button');
            
            if (content.classList.contains('expanded')) {
                content.classList.remove('expanded');
                btn.innerHTML = '<i class="bi bi-chevron-down"></i> نمایش بیشتر';
            } else {
                content.classList.add('expanded');
                btn.innerHTML = '<i class="bi bi-chevron-up"></i> نمایش کمتر';
            }
        }
        
        // تأیید حذف تک پیام
        function confirmDeleteSingle(messageId, subject) {
            return confirm(`آیا از حذف این پیام مطمئن هستید؟\n\nموضوع: "${subject}"\n\nاین عمل غیرقابل بازگشت است.`);
        }
        
        // علامت‌گذاری انتخاب شده‌ها به عنوان خوانده شده
        function markSelectedAsRead() {
            const checkedBoxes = document.querySelectorAll('.message-checkbox:checked');
            if (checkedBoxes.length === 0) {
                alert('لطفاً حداقل یک پیام را انتخاب کنید.');
                return;
            }
            
            const messageIds = Array.from(checkedBoxes).map(cb => cb.value);
            
            // ایجاد یک فرم موقت برای ارسال درخواست
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '?tab=messages';
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo $csrf_token; ?>';
            form.appendChild(csrfInput);
            
            messageIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'mark_read_ids[]';
                input.value = id;
                form.appendChild(input);
            });
            
            const submitInput = document.createElement('input');
            submitInput.type = 'hidden';
            submitInput.name = 'mark_read_selected';
            submitInput.value = '1';
            form.appendChild(submitInput);
            
            document.body.appendChild(form);
            form.submit();
        }
        
        // تأیید حذف گروهی
        function confirmBulkDelete() {
            const checkedBoxes = document.querySelectorAll('.message-checkbox:checked');
            if (checkedBoxes.length === 0) {
                alert('لطفاً حداقل یک پیام را انتخاب کنید.');
                return false;
            }
            
            return confirm(`آیا از حذف ${checkedBoxes.length} پیام انتخاب شده مطمئن هستید؟\nاین عمل غیرقابل بازگشت است.`);
        }
        
        // اسکرول به پیام‌های خوانده نشده
        document.addEventListener('DOMContentLoaded', function() {
            const unreadMessages = document.querySelectorAll('.message-card.unread');
            if (unreadMessages.length > 0) {
                setTimeout(() => {
                    unreadMessages[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 500);
            }
            
            // اگر در حال پاسخ هستیم، به فرم اسکرول کنیم
            <?php if ($reply_data): ?>
                document.getElementById('messageForm').scrollIntoView({ behavior: 'smooth' });
            <?php endif; ?>
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>