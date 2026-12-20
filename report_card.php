<?php
session_start();
require_once __DIR__.'/scoring.php';
$admin=isset($_SESSION['admin_id']) && isset($_GET['user_id']);
$uid=$admin?(int)$_GET['user_id']:(int)($_SESSION['student_id'] ?? 0);
if (!$uid) { header('Location: index.php'); exit; }
$db=get_db_connection()->pdo();
$user=examRows($db,"SELECT name,code FROM users WHERE id=? AND role='student'",[$uid])[0] ?? null;
if (!$user) { http_response_code(404); exit('دانش‌آموز پیدا نشد.'); }
$list=array_column(examRows($db,'SELECT DISTINCT e.* FROM exams e JOIN scores s ON e.id=s.exam_id
    WHERE s.user_id=? AND s.approved=1 ORDER BY e.jalali_date DESC,e.id DESC',[$uid]),null,'id');
$eid=(int)($_GET['exam_id'] ?? array_key_first($list));
$exam=$list[$eid] ?? null;
$fmt=fn($v)=>$v===null?'—':number_format($v,2);
if ($exam) {
    $r=examReport($db,$eid);
    $student=$r['students'][$uid];
    $showT=$admin || $exam['show_traz'];
    $showRank=$admin || $exam['show_rank'];
}
?>
<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>کارنامهٔ سه‌حالته</title>
<style>
*{box-sizing:border-box}body{background:#f0f4f8;color:#18344c;font:15px/1.9 Tahoma,sans-serif;margin:0}
main{max-width:1120px;padding:24px 16px;margin:auto}header,section,article{background:white;border-radius:18px;padding:20px;margin-top:18px}
header{background:#103952;color:white}h1,h2,p{margin:4px 0 12px}h1{font-size:1.55rem}h2{font-size:1.15rem}
nav,.row,form{display:flex;align-items:center;gap:12px;flex-wrap:wrap;justify-content:space-between}
button,select,a{font:inherit;border:0;border-radius:9px;padding:6px 12px;color:#164560;background:white;max-width:100%;cursor:pointer}
.cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
article{border-top:5px solid #08786d}article:nth-child(2){border-color:#3866c1}article:nth-child(3){border-color:#8452a8}
strong{font-size:1.6rem;direction:ltr;display:inline-block}small{color:#486076}header small{color:#d7e8f4}
.scroll{overflow:auto}table{width:100%;white-space:nowrap;border-collapse:collapse;text-align:center}td,th{padding:10px;border-bottom:1px solid #dfe7ed}th{background:#f1f6fa}bdi{direction:ltr}
@media(max-width:780px){.cards{grid-template-columns:1fr}}
@media print{nav,form{display:none}header{color:black}article,section{break-inside:avoid}.cards{grid-template-columns:repeat(3,1fr)}td,th{padding:3px}}
</style></head><body><main>
<nav><a href="<?= $admin?'admin_panel.php?tab=report_cards':'student_login.php' ?>">بازگشت به پنل</a><button onclick="window.print()">چاپ کارنامه</button></nav>
<header><div class="row"><div><small>کارنامهٔ دانش‌آموز</small><h1><?= examHtml($user['name']) ?></h1></div>
<?php if ($list): ?><form method="get">
<?php if ($admin): ?><input type="hidden" name="user_id" value="<?= $uid ?>"><?php endif ?>
<select name="exam_id" aria-label="انتخاب آزمون">
<?php foreach ($list as $id=>$x): ?><option value="<?= $id ?>" <?= $id==$eid?'selected':'' ?>><?= examHtml($x['name'].' · '.$x['jalali_date']) ?></option><?php endforeach ?>
</select><button>نمایش</button></form><?php endif ?></div></header>
<?php if (!$exam): ?><section>برای این آزمون کارنامهٔ تأییدشده‌ای در دسترس نیست.</section>
<?php else: ?>
<section><h2><?= examHtml($exam['name'].' · '.$exam['jalali_date']) ?></h2>
<div class="row"><span>تحصیلی <bdi><?= $fmt($student['parts'][0]) ?>٪</bdi></span>
<span>تحلیلی <bdi><?= $fmt($student['parts'][1]) ?>٪</bdi></span>
<span>معدل از ۲۰ <bdi><?= $fmt($r['grades'][$uid] ?? null) ?></bdi></span></div>
</section>
<div class="cards">
<?php foreach (examModes() as $key=>$title):
    $v=$r['results'][$key][$uid] ?? null;
    $w=$r['weights'][$key] ?? null; ?>
<article><h2><?= $key==='school'?'آزمون داخلی مدرسه':'شبیه‌ساز '.$title ?></h2>
<small><?= $w ? "تحصیلی {$w[0]}٪ · تحلیلی {$w[1]}٪ · معدل {$w[2]}٪" : 'میانگین درصدها با ضریب هر درس' ?></small>
<?php if ($v): ?>
<div class="row">امتیاز از ۱۰۰ <strong><?= $fmt($v['score']) ?></strong></div>
<?php if ($showT): ?><div class="row">تراز داخلی <strong><?= $v['traz']===null?'—':number_format($v['traz']) ?></strong></div><?php endif ?>
<?php if ($showRank): ?><div class="row">رتبه در گروه <b><?= $v['rank'] ?? '—' ?></b></div><?php endif ?>
<small><?= $v['count'] ?> نتیجهٔ کامل <?= $v['count']<5?' · گروه کوچک، مقایسه محدود است.':'' ?></small>
<?php if ($showT && $v['traz']===null): ?><p>برای تراز، حداقل دو امتیاز متفاوت لازم است.</p><?php endif ?>
<?php else: ?><p>اطلاعات لازم برای محاسبه</p><b><?= examHtml(implode('، ',$r['missing'][$key][$uid])) ?></b><?php if ($key==='sample' && $r['missing'][$key][$uid]===['معدل']):
    $written=($w[0]*$student['parts'][0]+$w[1]*$student['parts'][1])/100; ?>
<div>سهم آزمون <bdi><?= $fmt($written) ?> از <?= 100-$w[2] ?></bdi></div>
<small>امتیاز کل و رتبه بعد از ثبت معدل توسط مدیر نمایش داده می‌شوند.</small>
<?php endif ?>
<?php endif ?>
</article><?php endforeach ?></div>
<section><h2>جزئیات درس‌ها</h2><div class="scroll"><table>
<thead><tr><th>درس</th><th>بخش</th><th>ضریب</th><th>صحیح</th><th>غلط</th><th>نزده</th><th>درصد</th><?php if ($showT): ?><th>تراز درس</th><?php endif ?></tr></thead>
<tbody><?php foreach ($r['subjects'] as $lid=>$lesson): $s=$student['lessons'][$lid] ?? null; ?>
<tr><td><?= examHtml($lesson['name'] ?? 'درس سابق') ?></td><td><?= $lesson['reasoning']?'تحلیلی':'تحصیلی' ?></td><td><?= $lesson['weight'] ?></td>
<?php if ($s): ?><td><?= $s['correct'] ?></td><td><?= $s['wrong'] ?></td><td><?= $s['unanswered'] ?></td><td><bdi><?= $fmt($s['pct']) ?>٪</bdi></td>
<?php if ($showT): ?><td><?= $r['lessonResults'][$lid][$uid]['traz'] ?? '—' ?></td><?php endif ?>
<?php else: ?><td colspan="<?= $showT?5:4 ?>">فاقد نتیجهٔ معتبر و تأییدشده</td><?php endif ?></tr>
<?php endforeach ?></tbody></table></div>
<p>هر سه نتیجه مربوط به همین آزمون و گروه مدرسه‌اند. شبیه‌سازها تراز رسمی یا پیش‌بینی قبولی نیستند.</p>
<small>هر سه پاسخ غلط اثر یک پاسخ درست را خنثی می‌کند. تراز با میانگین ۵۰۰۰ و انحراف معیار ۱۰۰۰ محاسبه می‌شود. رتبه‌های مساوی مشترک‌اند.</small>
</section><?php endif ?></main></body></html>
