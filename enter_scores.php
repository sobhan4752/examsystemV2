<?php
// File: enter_scores.php - نسخه نهایی اصلاح شده
ob_start();
session_start();
require 'db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit;
}

$conn = get_db_connection();

// بررسی دسترسی
$access_check = $conn->prepare("SELECT allowed FROM access_controls WHERE user_id = ? AND page = 'enter_scores.php'");
$access_check->bind_param("i", $_SESSION['student_id']);
$access_check->execute();
$access_check->bind_result($allowed);
if ($access_check->fetch() && $allowed == 0) {
    echo "<script>alert('دسترسی به این صفحه ندارید'); window.location.href='student_login.php';</script>";
    exit;
}
$access_check->close();

$selected_exam_id = isset($_POST['exam_id']) ? intval($_POST['exam_id']) : (isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0);

// 🔴 اصلاح نهایی: بررسی هوشمندانه‌تر برای درخواست‌های ویرایش
if ($selected_exam_id) {
    $check = $conn->prepare("SELECT id FROM scores WHERE user_id = ? AND exam_id = ?");
    $check->bind_param("ii", $_SESSION['student_id'], $selected_exam_id);
    $check->execute();
    $check_result = $check->get_result();
    
    if ($check_result->num_rows > 0) {
        // بررسی وجود درخواست ویرایش تأیید شده
        $req_check = $conn->prepare("SELECT status FROM edit_requests WHERE user_id = ? AND exam_id = ? AND status = 'approved' ORDER BY requested_at DESC LIMIT 1");
        $req_check->bind_param("ii", $_SESSION['student_id'], $selected_exam_id);
        $req_check->execute();
        $req_result = $req_check->get_result();
        
        if ($req_result->num_rows == 0) {
            echo "<script>
                alert('شما قبلاً نمرات این آزمون را وارد کرده‌اید.\\\\nبرای ویرایش، به صفحه درخواست ویرایش بروید.');
                window.location.href='request_edit.php';
            </script>";
            $check->close();
            $req_check->close();
//             $conn->close();
            exit;
        }
        $req_check->close();
    }
    $check->close();
}

$exams_result = $conn->query("SELECT * FROM exams WHERE status = 'active' ORDER BY created_at DESC");

// دریافت دروس مربوط به آزمون انتخاب شده
if ($selected_exam_id) {
    $lessons_result = $conn->query("
        SELECT l.id,l.name,el.questions AS total_questions,el.weight AS coefficient
        FROM lessons l 
        JOIN exam_subjects el ON l.id = el.lesson_id
        WHERE el.exam_id = $selected_exam_id 
        ORDER BY l.name
    ");
} else {
    $lessons_result = $conn->query("SELECT * FROM lessons WHERE 1=0");
}

// 🔴 اصلاح نهایی: پردازش فرم ارسال نمرات
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_scores'])) {
    if (!validate_csrf_token($_POST['csrf_token'])) {
        die("CSRF token invalid");
    }
    
    $exam_id = intval($_POST['exam_id']);
    $user_id = $_SESSION['student_id'];
    $errors = [];
    $success = false;

    $db = $conn->pdo();
    $expected = $db->prepare("SELECT es.lesson_id,es.questions FROM exam_subjects es
        JOIN exams e ON e.id=es.exam_id WHERE es.exam_id=? AND e.status='active'");
    $expected->execute([$exam_id]);
    $lessons = $expected->fetchAll(PDO::FETCH_KEY_PAIR);
    $batch = [];
    if (!$lessons) $errors[] = 'آزمون فعال نیست یا درسی ندارد.';
    foreach ($lessons as $lesson_id=>$total) {
        $correct = filter_var($_POST['correct'][$lesson_id] ?? '', FILTER_VALIDATE_INT);
        $wrong = filter_var($_POST['wrong'][$lesson_id] ?? '', FILTER_VALIDATE_INT);
        if ($correct === false || $wrong === false || min($correct,$wrong)<0 || $correct+$wrong>$total) {
            $errors[] = 'برای همهٔ دروس تعداد صحیح و غلط معتبر وارد کنید. برای درس بدون پاسخ دو صفر ثبت کنید.';
            break;
        }
        $percent = round(100*(3*$correct-$wrong)/(3*$total),2);
        $batch[] = [$user_id,$exam_id,$lesson_id,$correct,$wrong,$total-$correct-$wrong,$percent];
    }
    if (!$errors) {
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("INSERT INTO scores(user_id,exam_id,lesson_id,correct,wrong,unanswered,percent)
                VALUES(?,?,?,?,?,?,?) ON CONFLICT(user_id,exam_id,lesson_id) DO UPDATE SET
                correct=excluded.correct,wrong=excluded.wrong,unanswered=excluded.unanswered,
                percent=excluded.percent,approved=0,entered_at=NOW()");
            foreach ($batch as $row) $stmt->execute($row);
            log_activity($user_id, "Entered scores", "Exam: $exam_id");
            $db->commit();
            $success = true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $errors[] = 'ثبت پاسخ‌ها کامل نشد. دوباره تلاش کنید.';
        }
    }

    if ($success) {
        echo "<script>
            alert('نمرات با موفقیت ارسال شد. منتظر تأیید مدیر باشید.');
            window.location.href = 'student_login.php';
        </script>";
        exit;
    } elseif (!empty($errors)) {
        $error_message = implode('\\n', array_slice($errors, 0, 3));
        echo "<script>alert('{$error_message}');</script>";
    }
}

// $conn->close();
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود نمرات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Vazirmatn', sans-serif;
            background: #f8f9fa;
        }
        .lesson-row {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 1rem;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .lesson-row:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        .invalid-input {
            border-color: #dc3545 !important;
            background-color: #fff5f5;
        }
        .error {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }
        .coefficient-badge {
            background: linear-gradient(135deg, #ffc107, #ff8c00);
            color: #212529;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="card shadow-lg border-0">
            <div class="card-header bg-primary text-white py-3">
                <h2 class="text-center mb-0"><i class="bi bi-journal-check"></i> ورود نمرات آزمون</h2>
            </div>
            <div class="card-body p-4">
                <div class="d-flex gap-2 mb-4">
                    <a href="student_login.php" class="btn btn-primary">
                        <i class="bi bi-arrow-right"></i> بازگشت به پنل
                    </a>
                    <a href="logout.php" class="btn btn-danger">خروج از سیستم</a>
                </div>

                <?php if ($exams_result->num_rows == 0): ?>
                    <div class="alert alert-warning text-center py-4">
                        <i class="bi bi-exclamation-triangle display-4"></i>
                        <h5 class="mt-3">هیچ آزمونی ایجاد نشده است!</h5>
                        <p class="mb-0">لطفاً با مدیر سیستم تماس بگیرید تا آزمون جدیدی اضافه شود.</p>
                    </div>
                <?php else: ?>
                    <form method="post" id="examSelectForm" class="mb-4">
                        <div class="mb-3">
                            <label for="exam" class="form-label fw-bold">انتخاب آزمون</label>
                            <select name="exam_id" id="exam" class="form-select form-select-lg" required onchange="this.form.submit()">
                                <option value="">-- انتخاب کنید --</option>
                                <?php while ($exam = $exams_result->fetch_assoc()): ?>
                                    <option value="<?php echo $exam['id']; ?>" <?php echo $exam['id'] == $selected_exam_id ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($exam['name']) . ' - ' . $exam['jalali_date'] . ' (فعال)'; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </form>

                    <?php if ($selected_exam_id): ?>
                        <form method="post" id="scoresForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="exam_id" value="<?php echo $selected_exam_id; ?>">
                            
                            <div id="lessonsContainer">
                                <?php if ($lessons_result->num_rows > 0): ?>
                                    <div class="alert alert-info mb-4">
                                        <i class="bi bi-info-circle"></i>
                                        لطفاً نمرات هر درس را وارد کنید. برای درس بدون پاسخ، صحیح و غلط را صفر بگذارید.
                                    </div>
                                    
                                    <?php $lessons_result->data_seek(0); while ($lesson = $lessons_result->fetch_assoc()): ?>
                                        <div class="lesson-row" data-lesson-id="<?php echo $lesson['id']; ?>" data-total="<?php echo $lesson['total_questions']; ?>">
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <h5 class="text-dark mb-0">
                                                    <i class="bi bi-book"></i> <?php echo htmlspecialchars($lesson['name']); ?>
                                                </h5>
                                                <div>
                                                    <small class="text-muted me-3">کل سوالات: <span class="total-q fw-bold"><?php echo $lesson['total_questions']; ?></span></small>
                                                    <span class="coefficient-badge">ضریب: <?php echo $lesson['coefficient']; ?></span>
                                                </div>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label">تعداد صحیح</label>
                                                    <input required type="number" name="correct[<?php echo $lesson['id']; ?>]" min="0"
                                                           max="<?php echo $lesson['total_questions']; ?>" 
                                                           class="form-control correct-input" placeholder="0" 
                                                           oninput="calculateForLesson(<?php echo $lesson['id']; ?>)">
                                                    <small class="form-text text-muted">تعداد پاسخ‌های صحیح</small>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">تعداد غلط</label>
                                                    <input required type="number" name="wrong[<?php echo $lesson['id']; ?>]" min="0"
                                                           max="<?php echo $lesson['total_questions']; ?>" 
                                                           class="form-control wrong-input" placeholder="0" 
                                                           oninput="calculateForLesson(<?php echo $lesson['id']; ?>)">
                                                    <small class="form-text text-muted">تعداد پاسخ‌های غلط</small>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">تعداد نزده (خودکار)</label>
                                                    <input type="number" id="unanswered_<?php echo $lesson['id']; ?>" 
                                                           class="form-control bg-light" readonly placeholder="0">
                                                    <small class="form-text text-muted">محاسبه خودکار</small>
                                                </div>
                                            </div>
                                            <div id="error_<?php echo $lesson['id']; ?>" class="error mt-2" style="display: none;"></div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="alert alert-warning text-center py-5">
                                        <i class="bi bi-exclamation-triangle display-4"></i>
                                        <h5 class="mt-3">هیچ درسی برای این آزمون تعریف نشده است!</h5>
                                        <p class="mb-0">لطفاً با مدیر سیستم تماس بگیرید.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($lessons_result->num_rows > 0): ?>
                                <div class="text-center mt-4">
                                    <button type="submit" name="submit_scores" class="btn btn-success btn-lg px-5" id="submitButton">
                                        <i class="bi bi-check-circle"></i> تأیید و ارسال نمرات
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>
                        
                        <div class="text-center mt-3">
                            <a href="request_edit.php" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> درخواست ویرایش نمرات
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let hasErrors = false;

        function calculateForLesson(lessonId) {
            const lessonDiv = document.querySelector(`[data-lesson-id="${lessonId}"]`);
            const total = parseInt(lessonDiv.dataset.total);
            const correctInput = document.querySelector(`input[name="correct[${lessonId}]"]`);
            const wrongInput = document.querySelector(`input[name="wrong[${lessonId}]"]`);
            const correct = parseInt(correctInput.value) || 0;
            const wrong = parseInt(wrongInput.value) || 0;
            const unanswered = total - correct - wrong;
            const errorDiv = document.getElementById(`error_${lessonId}`);

            document.getElementById(`unanswered_${lessonId}`).value = unanswered < 0 ? 0 : unanswered;

            if (correct + wrong > total || correct < 0 || wrong < 0) {
                errorDiv.textContent = `خطا: مجموع صحیح و غلط نمی‌تواند بیش از ${total} باشد!`;
                errorDiv.style.display = 'block';
                correctInput.classList.add('invalid-input');
                wrongInput.classList.add('invalid-input');
                hasErrors = true;
            } else {
                errorDiv.style.display = 'none';
                correctInput.classList.remove('invalid-input');
                wrongInput.classList.remove('invalid-input');
                hasErrors = document.querySelectorAll('.invalid-input').length > 0;
            }
            updateSubmitButton();
        }

        function updateSubmitButton() {
            const submitButton = document.getElementById('submitButton');
            if (!submitButton) return;
            const selectedExam = document.getElementById('exam').value;
            const hasLessons = document.querySelectorAll('.lesson-row').length > 0;
            
            submitButton.disabled = !selectedExam || hasErrors || !hasLessons;
            
            if (!submitButton.disabled) {
                submitButton.classList.remove('btn-secondary');
                submitButton.classList.add('btn-success');
            } else {
                submitButton.classList.remove('btn-success');
                submitButton.classList.add('btn-secondary');
            }
        }

        document.getElementById('scoresForm')?.addEventListener('submit', function(e) {
            const selectedExam = document.getElementById('exam').value;
            if (!selectedExam) {
                alert('لطفاً آزمون را انتخاب کنید.');
                e.preventDefault();
                return;
            }
            
            let hasError = false;

            
            document.querySelectorAll('[data-lesson-id]').forEach(lesson => {
                const lessonId = lesson.dataset.lessonId;
                const correct = parseInt(document.querySelector(`input[name="correct[${lessonId}]"]`).value) || 0;
                const wrong = parseInt(document.querySelector(`input[name="wrong[${lessonId}]"]`).value) || 0;
                

                
                if (correct + wrong > parseInt(lesson.dataset.total)) {
                    hasError = true;
                }
            });
            
            if (hasError) {
                alert('لطفاً خطاهای ورودی را اصلاح کنید.');
                e.preventDefault();
            } else {
                if (!confirm('آیا از ثبت نمرات اطمینان دارید؟\nپس از ثبت، برای ویرایش نیاز به تأیید مدیر دارید.')) {
                    e.preventDefault();
                }
            }
        });

        // محاسبه اولیه برای همه دروس
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('[data-lesson-id]').forEach(lesson => {
                const lessonId = lesson.dataset.lessonId;
                calculateForLesson(lessonId);
            });
            updateSubmitButton();
        });
    </script>
</body>
</html>
