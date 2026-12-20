<?php
// File: backup_restore.php
// سیستم کامل پشتیبان‌گیری و بازگردانی
ob_start();
session_start();
require 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$success_message = '';
$error_message = '';

// ===============================================
// پردازش ایجاد پشتیبان
// ===============================================
if (isset($_POST['create_backup'])) {
    if (!validate_csrf_token($_POST['csrf_token'])) die("CSRF invalid");
    
    $result = backup_database_to_file();
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'] . ' فایل: ' . $result['filename'] . 
                              ' (' . format_file_size($result['size']) . ')';
        log_activity($_SESSION['admin_id'], "Created database backup", "File: " . $result['filename']);
    } else {
        $_SESSION['error'] = 'خطا در ایجاد پشتیبان: ' . ($result['error'] ?? 'خطای نامشخص');
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ===============================================
// پردازش بازگردانی (Restore)
// ===============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['restore_file']) && $_FILES['restore_file']['error'] === 0) {
    if (!validate_csrf_token($_POST['csrf_token'])) die("CSRF invalid");
    
    $upload_dir = 'backups/restore_temp/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $file = $_FILES['restore_file'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    // بررسی فایل
    if (!in_array($file_ext, ['sql', 'zip', 'gz'])) {
        $_SESSION['error'] = 'فقط فایل‌های SQL، ZIP یا GZ مجاز هستند';
    } elseif ($file_size > 300 * 1024 * 1024) {
        $_SESSION['error'] = 'حجم فایل نباید بیشتر از 300 مگابایت باشد';
    } else {
        $new_file_name = 'restore_' . date('Y-m-d_H-i-s') . '.' . $file_ext;
        $file_path = $upload_dir . $new_file_name;
        
        if (move_uploaded_file($file_tmp, $file_path)) {
            // پردازش فایل
            if ($file_ext === 'zip') {
                // استخراج از ZIP
                $zip = new ZipArchive();
                if ($zip->open($file_path) === TRUE) {
                    $zip->extractTo($upload_dir);
                    $zip->close();
                    unlink($file_path);
                    
                    // پیدا کردن فایل SQL
                    $sql_files = glob($upload_dir . '*.sql');
                    if (!empty($sql_files)) {
                        $file_path = $sql_files[0];
                    }
                }
            } elseif ($file_ext === 'gz') {
                // استخراج از GZ
                $gz_file = $file_path;
                $file_path = str_replace('.gz', '.sql', $gz_file);
                system("gunzip -c $gz_file > $file_path");
                unlink($gz_file);
            }
            
            // خواندن و اجرای فایل SQL
            $conn = get_db_connection();
            
            // غیرفعال کردن بررسی کلید خارجی
            $conn->query("SET FOREIGN_KEY_CHECKS = 0");
            
            $sql_content = file_get_contents($file_path);
            if ($sql_content) {
                // تقسیم به دستورات SQL
                $queries = explode(';', $sql_content);
                $success_count = 0;
                $error_count = 0;
                $errors = [];
                
                foreach ($queries as $query) {
                    $query = trim($query);
                    if (!empty($query)) {
                        if ($conn->query($query) === TRUE) {
                            $success_count++;
                        } else {
                            $error_count++;
                            $errors[] = $conn->error;
                        }
                    }
                }
                
                // فعال کردن بررسی کلید خارجی
                $conn->query("SET FOREIGN_KEY_CHECKS = 1");
//                 $conn->close();
                
                // حذف فایل موقت
                unlink($file_path);
                
                // حذف پوشه خالی
                if (is_dir($upload_dir) && count(scandir($upload_dir)) == 2) {
                    rmdir($upload_dir);
                }
                
                if ($error_count == 0) {
                    $_SESSION['success'] = "بازگردانی با موفقیت انجام شد. تعداد دستورات اجرا شده: $success_count";
                    log_activity($_SESSION['admin_id'], "Restored backup", "File: $file_name, Queries: $success_count");
                } else {
                    $_SESSION['error'] = "بازگردانی با $error_count خطا مواجه شد. تعداد دستورات موفق: $success_count";
                    log_activity($_SESSION['admin_id'], "Restored backup with errors", "File: $file_name, Success: $success_count, Errors: $error_count");
                }
            } else {
                $_SESSION['error'] = 'فایل SQL خالی یا قابل خواندن نیست';
            }
        } else {
            $_SESSION['error'] = 'خطا در آپلود فایل';
        }
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ===============================================
// پردازش حذف پشتیبان
// ===============================================
if (isset($_GET['delete_backup'])) {
    if (!validate_csrf_token($_GET['csrf_token'] ?? '')) die("CSRF invalid");
    
    $filename = basename($_GET['delete_backup']);
    $filepath = 'backups/' . $filename;
    
    if (file_exists($filepath) && unlink($filepath)) {
        $_SESSION['success'] = 'پشتیبان با موفقیت حذف شد.';
        log_activity($_SESSION['admin_id'], "Deleted backup", "File: " . $filename);
    } else {
        $_SESSION['error'] = 'خطا در حذف پشتیبان.';
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ===============================================
// پردازش دانلود پشتیبان
// ===============================================
if (isset($_GET['download_backup'])) {
    if (!validate_csrf_token($_GET['csrf_token'] ?? '')) die("CSRF invalid");
    
    $filename = basename($_GET['download_backup']);
    $filepath = 'backups/' . $filename;
    
    if (file_exists($filepath)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    } else {
        $_SESSION['error'] = 'فایل پشتیبان یافت نشد.';
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// دریافت لیست پشتیبان‌های موجود
$backup_files = get_backup_files();
$total_backup_size = 0;
foreach ($backup_files as $file) {
    $total_backup_size += $file['size'];
}

// نمایش پیام‌ها
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>

<!-- HTML بخش پشتیبان‌گیری -->
<div class="container-fluid">
    <!-- هشدارها -->
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- ردیف اول: دو کارت کنار هم -->
    <div class="row mb-4">
        <!-- کارت پشتیبان‌گیری -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-success text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-database"></i> ایجاد پشتیبان کامل</h5>
                </div>
                <div class="card-body">
                    <h6>📊 اطلاعات سیستم:</h6>
                    <ul class="mb-3">
                        <li>از تمام جداول و داده‌های سیستم پشتیبان گرفته می‌شود</li>
                        <li>پشتیبان شامل: دانش‌آموزان، آزمون‌ها، نمرات، دروس، تکالیف</li>
                        <li>فایل پشتیبان به صورت SQL ایجاد می‌شود</li>
                        <li>تعداد پشتیبان‌های موجود: <strong><?php echo count($backup_files); ?></strong></li>
                        <li>کل حجم پشتیبان‌ها: <strong><?php echo format_file_size($total_backup_size); ?></strong></li>
                    </ul>
                    
                    <form method="post" class="mt-4">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <button type="submit" name="create_backup" class="btn btn-success w-100 py-3" 
                                onclick="return confirm('آیا از ایجاد پشتیبان کامل از سیستم اطمینان دارید؟')">
                            <i class="bi bi-download display-6"></i><br>
                            <span class="fs-5">ایجاد پشتیبان کامل</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- کارت بازگردانی -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-warning text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-arrow-clockwise"></i> بازگردانی پشتیبان</h5>
                </div>
                <div class="card-body">
                    <h6>⚠️ هشدار مهم:</h6>
                    <div class="alert alert-danger">
                        <strong>توجه!</strong> این عملیات تمام داده‌های فعلی سیستم را با داده‌های فایل پشتیبان جایگزین می‌کند.
                        قبل از ادامه، حتماً از داده‌های فعلی پشتیبان بگیرید.
                    </div>
                    
                    <form method="post" enctype="multipart/form-data" id="restoreForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="mb-3">
                            <label for="restore_file" class="form-label">انتخاب فایل پشتیبان</label>
                            <input type="file" name="restore_file" id="restore_file" class="form-control" 
                                   accept=".sql,.zip,.gz" required>
                            <div class="form-text">
                                فرمت‌های مجاز: SQL, ZIP, GZ | حداکثر حجم: 300MB
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-warning w-100 py-3" 
                                onclick="return confirmRestore()">
                            <i class="bi bi-upload display-6"></i><br>
                            <span class="fs-5">شروع بازگردانی</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- کارت پشتیبان‌های موجود -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-primary text-white py-3">
            <h5 class="mb-0"><i class="bi bi-archive"></i> پشتیبان‌های موجود</h5>
        </div>
        <div class="card-body">
            <?php if (count($backup_files) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>نام فایل</th>
                                <th>تاریخ ایجاد</th>
                                <th>حجم</th>
                                <th>عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backup_files as $file): ?>
                                <tr>
                                    <td>
                                        <i class="bi bi-file-<?php echo pathinfo($file['name'], PATHINFO_EXTENSION) == 'zip' ? 'zip' : 'text'; ?> me-2"></i>
                                        <?php echo htmlspecialchars($file['name']); ?>
                                    </td>
                                    <td>
                                        <?php echo date('Y/m/d H:i:s', $file['time']); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo format_file_size($file['size']); ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <!-- دانلود -->
                                            <a href="?download_backup=<?php echo urlencode($file['name']); ?>&csrf_token=<?php echo generate_csrf_token(); ?>" 
                                               class="btn btn-primary" title="دانلود">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            
                                            <!-- حذف -->
                                            <a href="?delete_backup=<?php echo urlencode($file['name']); ?>&csrf_token=<?php echo generate_csrf_token(); ?>" 
                                               class="btn btn-danger" 
                                               onclick="return confirm('آیا از حذف این پشتیبان مطمئن هستید؟')"
                                               title="حذف">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox display-1 text-muted"></i>
                    <h5 class="mt-3">هیچ پشتیبانی وجود ندارد</h5>
                    <p class="text-muted">اولین پشتیبان را ایجاد کنید.</p>
                </div>
            <?php endif; ?>
            
            <!-- نکات مهم -->
            <div class="alert alert-warning mt-4">
                <h6><i class="bi bi-exclamation-triangle"></i> نکات مهم:</h6>
                <ul class="mb-0 small">
                    <li>پشتیبان‌ها در پوشه <code>backups/</code> ذخیره می‌شوند.</li>
                    <li>پشتیبان‌های قدیمی را به صورت دوره‌ای حذف کنید تا فضای سرور پر نشود.</li>
                    <li>پشتیبان‌ها حاوی اطلاعات حساس هستند، آنها را در جای امن نگهداری کنید.</li>
                    <li>قبل از هر بازگردانی، حتماً از سیستم فعلی پشتیبان بگیرید.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
function confirmRestore() {
    const fileInput = document.getElementById('restore_file');
    
    if (!fileInput.files.length) {
        alert('لطفاً یک فایل پشتیبان انتخاب کنید.');
        return false;
    }
    
    const fileName = fileInput.files[0].name;
    const fileSize = fileInput.files[0].size;
    const maxSize = 300 * 1024 * 1024; // 300MB
    
    if (fileSize > maxSize) {
        alert('حجم فایل بیشتر از 300 مگابایت است.');
        return false;
    }
    
    return confirm('⚠️ هشدار جدی!\n\n' +
                   'آیا از بازگردانی این فایل اطمینان دارید؟\n' +
                   'این عملیات تمام داده‌های فعلی سیستم را حذف و با داده‌های فایل پشتیبان جایگزین می‌کند.\n\n' +
                   'فایل: ' + fileName + '\n' +
                   'حجم: ' + formatBytes(fileSize));
}

function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}
</script>