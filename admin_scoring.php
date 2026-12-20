<?php
require_once __DIR__.'/scoring.php';

function saveExamRules(PDO $db,int $eid,array $report): void {
    if (!is_string($_POST['csrf_token'] ?? null) || !validate_csrf_token($_POST['csrf_token'])) {
        http_response_code(403);
        exit('درخواست معتبر نیست.');
    }
    $number=static function($raw,float $low,float $high) {
        $raw=persian_to_english((string)$raw);
        if (!is_numeric($raw) || !is_finite((float)$raw) || $raw<$low || $raw>$high) {
            throw new InvalidArgumentException('عدد واردشده خارج از محدوده است.');
        }
        return round((float)$raw,2);
    };
    $a=$number($_POST['sample_reasoning'] ?? '',0,100);
    $b=$number($_POST['sample_grade'] ?? '',0,100);
    $c=$number($_POST['gifted_reasoning'] ?? '',0,100);
    if ($a+$b>100) throw new InvalidArgumentException('مجموع سهم تحلیلی و معدل نباید از ۱۰۰ بیشتر شود.');
    $db->beginTransaction();
    try {
        $db->prepare('INSERT OR REPLACE INTO exam_rules(exam_id,sample_reasoning,sample_grade,gifted_reasoning) VALUES(?,?,?,?)')->execute([$eid,$a,$b,$c]);
        $stmt=$db->prepare('UPDATE exam_subjects SET weight=?, reasoning=? WHERE exam_id=? AND lesson_id=?');
        foreach ($report['subjects'] as $lid=>$row) {
            $stmt->execute([$number($_POST['weight'][$lid] ?? '',0.01,100),isset($_POST['reasoning'][$lid])?1:0,$eid,$lid]);
        }
        foreach ($report['students'] as $uid=>$row) {
            if (!isset($_POST['grade'][$uid])) continue;
            $value=trim($_POST['grade'][$uid]);
            if ($value==='') {
                $db->prepare('DELETE FROM exam_grades WHERE exam_id=? AND user_id=?')->execute([$eid,$uid]);
            } else {
                $db->prepare('INSERT OR REPLACE INTO exam_grades(exam_id,user_id,grade) VALUES(?,?,?)')->execute([$eid,$uid,$number($value,0,20)]);
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function adminScoring(): void {
    if (!isset($_SESSION['admin_id'])) return;
    $db=get_db_connection()->pdo();
    $list=array_column(examRows($db,'SELECT id,name,jalali_date FROM exams ORDER BY jalali_date DESC,id DESC'),null,'id');
    $eid=(int)($_GET['exam_id'] ?? array_key_first($list));
    if (!isset($list[$eid])) { echo 'آزمونی انتخاب نشده است.'; return; }
    $report=examReport($db,$eid);
    if (isset($_POST['save_rules'])) {
        try {
            saveExamRules($db,$eid,$report);
            header("Location: admin_panel.php?tab=overview&exam_id=$eid&saved=1",true,303);
            exit;
        } catch (InvalidArgumentException $e) {
            echo '<p class="alert alert-danger">'.examHtml($e->getMessage()).'</p>';
        }
    }
?>
<div class="card p-3">
<h4>کارنامه‌های سه‌حالته</h4>
<form method="get" class="d-flex gap-2 my-3"><input type="hidden" name="tab" value="overview">
<select name="exam_id" class="form-select" aria-label="آزمون">
<?php foreach ($list as $id=>$x): ?><option value="<?= $id ?>" <?= $id==$eid?'selected':'' ?>><?= examHtml($x['name'].' · '.$x['jalali_date']) ?></option><?php endforeach ?>
</select><button class="btn btn-primary">نمایش</button></form>
<?php if (isset($_GET['saved'])): ?><p class="alert alert-success">قواعد این آزمون ذخیره شد.</p><?php endif ?>
<form method="post" action="?tab=overview&amp;exam_id=<?= $eid ?>">
<input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
<p>وزن‌های شبیه‌سازها تمرینی‌اند. سهم تحصیلی برابر با باقیمانده تا ۱۰۰ درصد است. تغییر ضریب فقط روی همین آزمون اثر دارد.</p>
<div class="row">
<?php foreach (['sample_reasoning'=>'نمونه · سهم تحلیلی','sample_grade'=>'نمونه · سهم معدل','gifted_reasoning'=>'تیزهوشان · سهم تحلیلی'] as $key=>$name): ?>
<label class="col-md-4"><?= $name ?> (٪)<input type="number" step=".01" min="0" max="100" required class="form-control" name="<?= $key ?>" value="<?= $report['rule'][$key] ?>"></label>
<?php endforeach ?></div>
<details class="my-3"><summary>ضریب و گروه درس‌ها</summary>
<p>درس‌هایی که تیک تحلیلی ندارند تحصیلی محسوب می‌شوند. دسته‌بندی اولیهٔ هوش و ضرایب آزمون‌های قدیمی را بررسی کنید.</p>
<?php foreach ($report['subjects'] as $lid=>$s): ?>
<div class="d-flex gap-3 flex-wrap my-2">
<label><?= examHtml($s['name']) ?> · <?= $s['questions'] ?> سؤال · ضریب
<input type="number" min=".01" max="100" step=".01" name="weight[<?= $lid ?>]" value="<?= $s['weight'] ?>" required></label>
<label><input type="checkbox" name="reasoning[<?= $lid ?>]" <?= $s['reasoning']?'checked':'' ?>> تحلیلی</label>
</div><?php endforeach ?></details>
<p>هر خانه تراز و رتبه را نشان می‌دهد. خط تیره یعنی داده یا گروه مقایسه کافی نیست. معدل خالی یعنی ثبت نشده است.</p>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>دانش‌آموز</th><th>معدل از ۲۰</th>
<?php foreach (examModes() as $name): ?><th><?= $name ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach (array_keys($report['results']['school']+$report['students']) as $uid): ?>
<tr><td><a href="report_card.php?user_id=<?= $uid ?>&amp;exam_id=<?= $eid ?>"><?= examHtml($report['students'][$uid]['name']) ?></a></td>
<td><input aria-label="معدل" type="number" min="0" max="20" step=".01" name="grade[<?= $uid ?>]" value="<?= $report['grades'][$uid] ?? '' ?>"></td>
<?php foreach (examModes() as $mode=>$name): $v=$report['results'][$mode][$uid] ?? []; ?>
<td><?= $v['traz'] ?? '—' ?> · رتبه <?= $v['rank'] ?? '—' ?></td>
<?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<button name="save_rules" class="btn btn-primary" value="1">ذخیرهٔ ضرایب و معدل‌ها</button>
</form></div>
<?php } ?>
