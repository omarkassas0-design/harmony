<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
$admin = require_admin();

if (is_post()) {
    csrf_verify();
    $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
    $mid = (int)($_POST['id'] ?? 0);
    if ($do === 'read' && $mid > 0) {
        run('UPDATE messages SET is_read = 1 WHERE id = ?', array($mid));
    } elseif ($do === 'unread' && $mid > 0) {
        run('UPDATE messages SET is_read = 0 WHERE id = ?', array($mid));
    } elseif ($do === 'delete' && $mid > 0) {
        run('DELETE FROM messages WHERE id = ?', array($mid));
        flash_set('تم حذف الرسالة.');
    } elseif ($do === 'readall') {
        run('UPDATE messages SET is_read = 1');
    }
    redirect('messages.php');
}

$list = rows('SELECT * FROM messages ORDER BY is_read ASC, id DESC LIMIT 200');
admin_head('الرسائل', 'messages.php');
?>
<?php if ($list): ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="readall"><button class="btn btn--line" type="submit">تعليم الكل كمقروء</button></form>
<?php else: ?>
<div class="panel empty">لا توجد رسائل بعد. تصل هنا الرسائل المرسلة من نموذج التواصل.</div>
<?php endif; ?>
<ul class="msgs">
  <?php foreach ($list as $m): ?>
  <li>
    <details class="panel msg<?= (int)$m['is_read'] === 0 ? ' msg--new' : '' ?>"<?= (int)$m['is_read'] === 0 ? ' open' : '' ?>>
      <summary>
        <strong><?= e($m['name']) ?></strong>
        <span class="muted"><?= e(format_date((int)$m['created_at'])) ?></span>
        <?php if ((int)$m['is_read'] === 0): ?><em class="tag tag--on">جديدة</em><?php endif; ?>
      </summary>
      <div class="msg__body stack">
        <p class="msg__text"><?= nl2br(e($m['message'])) ?></p>
        <dl class="kv">
          <div><dt>الهاتف</dt><dd dir="ltr"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $m['phone'])) ?>"><?= e($m['phone']) ?></a></dd></div>
          <?php if ($m['email'] !== ''): ?><div><dt>البريد</dt><dd dir="ltr"><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></dd></div><?php endif; ?>
          <?php if ($m['service'] !== ''): ?><div><dt>الخدمة</dt><dd><?= e($m['service']) ?></dd></div><?php endif; ?>
          <div><dt>لغة الزائر</dt><dd><?= $m['lang'] === 'en' ? 'English' : 'العربية' ?></dd></div>
        </dl>
        <div class="row">
          <?php $wd = phone_digits($m['phone']); if ($wd !== '' && strpos($wd, '00') !== 0 && $wd[0] === '0') { $wd = '963' . substr($wd, 1); } ?>
          <a class="btn btn--line" target="_blank" rel="noopener noreferrer" href="<?= e(whatsapp_link($wd)) ?>">رد عبر واتساب</a>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="do" value="<?= (int)$m['is_read'] === 0 ? 'read' : 'unread' ?>"><button class="btn btn--line" type="submit"><?= (int)$m['is_read'] === 0 ? 'تعليم كمقروءة' : 'تعليم كغير مقروءة' ?></button></form>
          <form method="post" class="inline" data-confirm="حذف الرسالة نهائياً؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="do" value="delete"><button class="btn btn--danger" type="submit">حذف</button></form>
        </div>
      </div>
    </details>
  </li>
  <?php endforeach; ?>
</ul>
<?php admin_foot(); ?>
