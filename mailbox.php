<?php
require_once __DIR__.'/db_connect.php';

function renderMailbox(bool $admin): void {
    $db = get_db_connection()->pdo();
    $me = (int)$_SESSION[$admin ? 'admin_id' : 'student_id'];
    $base = $admin ? 'admin_panel.php?tab=messages' : 'student_messages.php?tab=messages';
    $h = static fn($text) => htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $people = $db->query($admin
        ? "SELECT id,name FROM users WHERE role='student' ORDER BY name,id"
        : "SELECT id,name FROM users WHERE role='admin' ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
    $token = generate_csrf_token();
    $csrf = '<input type="hidden" name="csrf_token" value="'.$token.'">';
    $flashKey = 'mail_'.$me;
    $notice = $_SESSION[$flashKey] ?? '';
    unset($_SESSION[$flashKey]);
    $page = max(1,min(1000000,(int)($_GET['page'] ?? 1)));
    $peer = (int)($_GET['peer'] ?? 0);
    $search = trim((string)filter_input(INPUT_GET,'search'));
    $box = filter_input(INPUT_GET,'box') ?: 'all';
    $subject = $body = $error = '';
    $params = ['box'=>$box,'search'=>$search,'peer'=>$peer];
    $url = static fn($p) => $base.'&'.http_build_query($params+['page'=>$p]);
    $visible = '((sender_id=:me AND sender_hidden=0) OR (receiver_id=:me AND receiver_hidden=0))';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['csrf_token'] ?? null) || !validate_csrf_token($_POST['csrf_token'])) {
            http_response_code(403);
            exit('درخواست معتبر نیست. صفحه را دوباره باز کنید.');
        }
        $action = $_POST['action'] ?? '';
        $target = (int)($_POST['target'] ?? array_key_first($people));
        $id = (int)($_POST['message_id'] ?? 0);
        if ($action === 'send') {
            $subject = trim((string)filter_input(INPUT_POST,'subject'));
            $body = trim((string)filter_input(INPUT_POST,'message'));
            $broadcast = $admin && ($_POST['target'] ?? null) === 'all';
            if (!$people || (!$broadcast && !isset($people[$target]))) {
                $error = 'گیرنده را انتخاب کنید.';
            } elseif ($subject === '' || $body === '' || mb_strlen($subject)>255 || mb_strlen($body)>10000) {
                $error = 'موضوع و متن الزامی هستند. حداکثر طول موضوع ۲۵۵ و متن ۱۰ هزار نویسه است.';
            } else {
                $db->beginTransaction();
                try {
                    foreach ($broadcast ? array_keys($people) : [$target] as $recipient) {
                        send_message($me,$recipient,$subject,$body);
                    }
                    log_activity($me, 'Message sent', $broadcast ? 'group' : 'single');
                    $db->commit();
                    $_SESSION[$flashKey] = 'پیام ارسال شد.';
                    header('Location: '.$base,true,303);
                    exit;
                } catch (Throwable $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    $error = 'پیام ارسال نشد. دوباره تلاش کنید.';
                }
            }
        } elseif ($action === 'read' && $id>0 && mark_message_as_read($id,$me)) {
            $notice = 'پیام خوانده شد.';
        } elseif (in_array($action,['hide','bulk','conversation'],true)) {
            $args = ['me'=>$me];
            if ($action === 'conversation' && $peer>0 && isset($people[$peer])) {
                $condition = '(sender_id=:peer OR receiver_id=:peer)';
                $args['peer'] = $peer;
            } else {
                $ids = $action === 'hide' ? [$id] : (array)($_POST['ids'] ?? []);
                $ids = array_filter(array_map('intval',array_slice($ids,0,25)),fn($v)=>$v>0);
                $condition = 'id IN ('.implode(',', $ids ?: [0]).')';
            }
            $stmt = $db->prepare("UPDATE messages SET
                sender_hidden=CASE WHEN sender_id=:me THEN 1 ELSE sender_hidden END,
                receiver_hidden=CASE WHEN receiver_id=:me THEN 1 ELSE receiver_hidden END
                WHERE $visible AND $condition");
            $stmt->execute($args);
            $notice = $stmt->rowCount() ? 'پیام‌ها فقط از صندوق شما حذف شدند.' : 'پیامی برای حذف پیدا نشد.';
        } else {
            $error = 'پیام در دسترس نیست یا قبلاً خوانده شده است.';
        }
        if (!$error) {
            $_SESSION[$flashKey] = $notice;
            header('Location: '.$url($page),true,303);
            exit;
        }
    }
    $where = $visible;
    $args = ['me'=>$me];
    if ($peer) {
        $where .= ' AND (sender_id=:peer OR receiver_id=:peer)';
        $args['peer']=$peer;
    }
    if ($box==='sent') $where.=' AND sender_id=:me';
    if ($box==='received') $where.=' AND receiver_id=:me';
    if ($box==='unread') $where.=' AND receiver_id=:me AND is_read=0';
    if ($search!=='') {
        $where.=' AND (instr(subject,:term)>0 OR instr(message,:term)>0)';
        $args['term']=$search;
    }
    $stmt=$db->prepare("SELECT * FROM messages WHERE $where ORDER BY created_at DESC,id DESC LIMIT 26 OFFSET ".(($page-1)*25));
    $stmt->execute($args);
    $messages=$stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$messages && $page>1) { header('Location: '.$url(1)); exit; }
    $unread=count_unread_messages($me);
?>
<style>
.mail{color:#19344b;text-align:right;line-height:1.9;direction:rtl}
.mail .layout{display:grid;grid-template-columns:minmax(230px,1fr) minmax(0,2fr);gap:18px}
.mail article,.mail .compose{padding:16px;background:white;border:1px solid #d6e0ea;border-radius:16px;margin-bottom:12px;overflow-wrap:anywhere;align-self:start}
.mail .new{border-right:5px solid #087c72;background:#f1fffa}
.mail input:not([type=checkbox]),.mail textarea,.mail select,.mail button,.mail a{font:inherit;padding:6px 10px;border:1px solid #cbd9e6;border-radius:9px;max-width:100%;background:white;color:#184666;box-sizing:border-box}
.mail .compose :is(input,textarea,select){width:100%;margin-bottom:10px}
.mail .primary{background:#155486;color:white}.mail .danger{color:#ab253c}
.mail .line{display:flex;flex-wrap:wrap;gap:7px;align-items:center;margin:10px 0}
.mail button{cursor:pointer}.mail small{color:#476274}.mail h3{font-size:1.1rem}
@media(max-width:760px){.mail .layout{grid-template-columns:1fr}}
</style>
<section class="mail">
<h2>پیام‌ها</h2>
<?php if ($unread): ?><p><?= $unread ?> پیام خوانده نشده</p><?php endif ?>
<?php if ($error || $notice): ?><p role="status"><?= $h($error ?: $notice) ?></p><?php endif ?>
<div class="layout">
<form class="compose" method="post" id="compose">
<h3>پیام جدید</h3><?= $csrf ?>
<label>گیرنده<select name="target" required>
<?php if ($admin): ?><option value="">انتخاب دانش‌آموز</option><option value="all">همهٔ دانش‌آموزان</option><?php endif ?>
<?php foreach ($people as $key=>$name): ?><option value="<?= $key ?>" <?= (($target ?? $peer)===$key)?'selected':'' ?>><?= $h($name) ?></option><?php endforeach ?>
</select></label>
<label>موضوع<input name="subject" required maxlength="255" value="<?= $h($subject) ?>"></label>
<label>متن پیام<textarea name="message" rows="6" required maxlength="10000"><?= $h($body) ?></textarea></label>
<button name="action" value="send" class="primary">ارسال پیام</button>
</form>
<div>
<form class="line" method="get">
<input type="hidden" name="tab" value="messages">
<select name="box" aria-label="نوع پیام">
<?php foreach (['all'=>'همه','unread'=>'خوانده‌نشده','sent'=>'ارسالی','received'=>'دریافتی'] as $k=>$label): ?>
<option value="<?= $k ?>" <?= $box===$k?'selected':'' ?>><?= $label ?></option><?php endforeach ?>
</select>
<select name="peer" aria-label="مخاطب"><option value="0">همهٔ مخاطبان</option>
<?php foreach ($people as $key=>$name): ?><option value="<?= $key ?>" <?= $peer===$key?'selected':'' ?>><?= $h($name) ?></option><?php endforeach ?>
</select>
<input name="search" aria-label="جستجو در پیام‌ها" placeholder="جستجوی متن یا موضوع" value="<?= $h($search) ?>">
<button class="primary">جستجو</button><a href="<?= $h($base) ?>">پاک کردن فیلتر</a>
</form>
<?php if (!$messages): ?><p>پیامی برای نمایش وجود ندارد.</p><?php else: ?>
<form id="mailBulk" class="line" method="post" onsubmit="return confirm('حذف فقط از صندوق شما انجام می‌شود. ادامه می‌دهید؟')">
<?= $csrf ?><button name="action" value="bulk" class="danger">حذف انتخاب‌شده‌ها</button>
<?php if (isset($people[$peer])): ?><button name="action" value="conversation" class="danger">حذف کل گفت‌وگو با <?= $h($people[$peer]) ?></button><?php endif ?>
</form>
<?php foreach (array_slice($messages,0,25) as $m):
    $sent=(int)$m['sender_id']===$me;
    $other=$sent?$m['receiver_id']:$m['sender_id'];
    $new=!$sent && !$m['is_read']; ?>
<article class="<?= $new?'new':'' ?>">
<label><input type="checkbox" form="mailBulk" name="ids[]" value="<?= $m['id'] ?>">
<?= $sent?'به':'از' ?> <?= $h($people[$other] ?? 'کاربر سابق') ?></label>
<small> · <?= $h($m['created_at']) ?> · <?= $new?'جدید':($m['is_read']?'خوانده شده':'ارسال شده') ?></small>
<h3><?= $h($m['subject']) ?></h3><p><?= nl2br($h($m['message'])) ?></p>
<form method="post" class="line"><?= $csrf ?><input type="hidden" name="message_id" value="<?= $m['id'] ?>">
<?php if ($new): ?><button name="action" value="read">خوانده شد</button><?php endif ?>
<a href="<?= $h($base.'&peer='.$other) ?>#compose">گفت‌وگو و پاسخ</a>
<button class="danger" name="action" value="hide" onclick="return confirm('پیام فقط از صندوق شما حذف شود؟')">حذف از صندوق من</button>
</form></article>
<?php endforeach; endif ?>
<nav class="line">
<?php if ($page>1): ?><a href="<?= $h($url($page-1)) ?>">جدیدتر</a><?php endif ?>
<?php if (count($messages)>25): ?><a href="<?= $h($url($page+1)) ?>">قدیمی‌تر</a><?php endif ?>
</nav></div></div></section>
<?php } ?>
