<?php
if (!defined('HD')) { exit; }

/**
 * Generic list / add / edit / delete / reorder / show-hide screen for simple tables.
 * $cfg: table, tab, title, singular, intro, fields[], summary (callable), order_note
 * field: name, label, type (text|textarea|number|select|icon), bi (bool), required, max, min, options, default, help
 */
function crud_run(array $cfg, array $admin): void
{
    $table = $cfg['table'];
    $action = isset($_GET['a']) && is_string($_GET['a']) ? $_GET['a'] : 'list';
    $id = isset($_GET['id']) && is_string($_GET['id']) ? (int)$_GET['id'] : 0;

    if (is_post()) {
        csrf_verify();
        $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
        $pid = (int)($_POST['id'] ?? 0);

        if ($do === 'delete' && $pid > 0) {
            run("DELETE FROM $table WHERE id = ?", array($pid));
            audit($table . '_deleted', (string)$admin['username']);
            flash_set('تم الحذف.');
            redirect($cfg['tab']);
        }
        if ($do === 'toggle' && $pid > 0) {
            run("UPDATE $table SET visible = 1 - visible WHERE id = ?", array($pid));
            redirect($cfg['tab']);
        }
        if ($do === 'move' && $pid > 0) {
            $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
            $ids = array_map('intval', array_column(rows("SELECT id FROM $table ORDER BY sort, id"), 'id'));
            $i = array_search($pid, $ids, true);
            if ($i !== false && isset($ids[$i + $dir])) {
                $tmp = $ids[$i];
                $ids[$i] = $ids[$i + $dir];
                $ids[$i + $dir] = $tmp;
            }
            foreach ($ids as $pos => $rid) {
                run("UPDATE $table SET sort = ? WHERE id = ?", array(($pos + 1) * 10, $rid));
            }
            redirect($cfg['tab']);
        }
        if ($do === 'save') {
            $vals = array();
            $problem = '';
            foreach ($cfg['fields'] as $f) {
                $name = $f['name'];
                $type = $f['type'];
                $max = $f['max'] ?? ($type === 'textarea' ? 2000 : 200);
                if (!empty($f['bi'])) {
                    $a = $type === 'textarea' ? clean_text($_POST[$name . '_ar'] ?? '', $max) : clean_str($_POST[$name . '_ar'] ?? '', $max);
                    $b = $type === 'textarea' ? clean_text($_POST[$name . '_en'] ?? '', $max) : clean_str($_POST[$name . '_en'] ?? '', $max);
                    if (!empty($f['required']) && $a === '' && $b === '') {
                        $problem = 'الحقل «' . $f['label'] . '» مطلوب (بالعربي أو الإنجليزي).';
                    }
                    $vals[$name . '_ar'] = $a;
                    $vals[$name . '_en'] = $b;
                } elseif ($type === 'number') {
                    $n = (int)($_POST[$name] ?? ($f['default'] ?? 0));
                    $n = max((int)($f['min'] ?? 0), min((int)($f['max'] ?? 1000000), $n));
                    $vals[$name] = $n;
                } elseif ($type === 'icon') {
                    $v = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
                    $vals[$name] = isset(icon_set()[$v]) ? $v : 'pencil';
                } elseif ($type === 'select') {
                    $v = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
                    $vals[$name] = array_key_exists($v, $f['options']) ? $v : (string)array_key_first($f['options']);
                } else {
                    $v = clean_str($_POST[$name] ?? '', $max);
                    if (!empty($f['required']) && $v === '') {
                        $problem = 'الحقل «' . $f['label'] . '» مطلوب.';
                    }
                    $vals[$name] = $v;
                }
            }
            $vals['visible'] = isset($_POST['visible']) ? 1 : 0;

            if ($problem !== '') {
                flash_set($problem, 'err');
                redirect($cfg['tab'] . ($pid > 0 ? '?a=edit&id=' . $pid : '?a=new'));
            }
            if ($pid > 0) {
                $set = implode(', ', array_map(function ($c) { return "$c = ?"; }, array_keys($vals)));
                $params = array_values($vals);
                $params[] = $pid;
                run("UPDATE $table SET $set WHERE id = ?", $params);
            } else {
                $vals['sort'] = ((int)val("SELECT COALESCE(MAX(sort), 0) FROM $table")) + 10;
                $cols = implode(', ', array_keys($vals));
                $marks = implode(', ', array_fill(0, count($vals), '?'));
                run("INSERT INTO $table ($cols) VALUES ($marks)", array_values($vals));
            }
            audit($table . '_saved', (string)$admin['username']);
            flash_set('تم الحفظ.');
            redirect($cfg['tab']);
        }
        redirect($cfg['tab']);
    }

    admin_head($cfg['title'], $cfg['tab']);

    if ($action === 'new' || $action === 'edit') {
        $row = array();
        if ($action === 'edit') {
            $row = row("SELECT * FROM $table WHERE id = ?", array($id));
            if (!$row) {
                echo '<p>العنصر غير موجود.</p>';
                admin_foot();
                return;
            }
        }
        crud_form($cfg, $row);
        admin_foot();
        return;
    }

    $items = rows("SELECT * FROM $table ORDER BY sort, id");
    ?>
<?php if (!empty($cfg['intro'])): ?><p class="muted"><?= e($cfg['intro']) ?></p><?php endif; ?>
<p><a class="btn btn--main" href="<?= e($cfg['tab']) ?>?a=new">+ إضافة <?= e($cfg['singular']) ?></a></p>
<?php if (!$items): ?>
<div class="panel empty">لا يوجد شيء بعد. أضف أول <?= e($cfg['singular']) ?>.</div>
<?php endif; ?>
<ul class="items">
  <?php foreach ($items as $i => $r): list($t, $sub) = call_user_func($cfg['summary'], $r); ?>
  <li class="item<?= (int)$r['visible'] === 1 ? '' : ' is-off' ?>">
    <div class="item__main">
      <strong><?= e($t) ?></strong>
      <?php if ($sub !== ''): ?><span class="muted"><?= e($sub) ?></span><?php endif; ?>
      <?php if ((int)$r['visible'] !== 1): ?><em class="tag">مخفي</em><?php endif; ?>
    </div>
    <div class="item__act">
      <a class="btn btn--line" href="<?= e($cfg['tab']) ?>?a=edit&amp;id=<?= (int)$r['id'] ?>">تعديل</a>
      <?= crud_post_btn($cfg, (int)$r['id'], 'toggle', (int)$r['visible'] === 1 ? 'إخفاء' : 'إظهار') ?>
      <?= $i > 0 ? crud_post_btn($cfg, (int)$r['id'], 'move', '↑', array('dir' => 'up'), 'btn--icon', 'أعلى') : '' ?>
      <?= $i < count($items) - 1 ? crud_post_btn($cfg, (int)$r['id'], 'move', '↓', array('dir' => 'down'), 'btn--icon', 'أسفل') : '' ?>
      <?= crud_post_btn($cfg, (int)$r['id'], 'delete', 'حذف', array(), 'btn--danger', '', 'هل أنت متأكد من الحذف؟') ?>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
<?php
    admin_foot();
}

function crud_post_btn(array $cfg, int $id, string $do, string $label, array $extra = array(), string $cls = 'btn--line', string $aria = '', string $confirm = ''): string
{
    $h = '<form method="post" class="inline"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field()
        . '<input type="hidden" name="do" value="' . e($do) . '"><input type="hidden" name="id" value="' . $id . '">';
    foreach ($extra as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    $h .= '<button class="btn ' . e($cls) . '" type="submit"' . ($aria !== '' ? ' aria-label="' . e($aria) . '"' : '') . '>' . e($label) . '</button></form>';
    return $h;
}

function crud_form(array $cfg, array $row): void
{
    $isNew = !$row;
    ?>
<form method="post" class="panel stack">
  <?= csrf_field() ?>
  <input type="hidden" name="do" value="save">
  <input type="hidden" name="id" value="<?= $isNew ? 0 : (int)$row['id'] ?>">
  <?php foreach ($cfg['fields'] as $f): $name = $f['name']; ?>
    <?php if ($f['type'] === 'icon'): $cur = $isNew ? 'pencil' : (string)$row[$name]; ?>
      <fieldset class="f icons">
        <legend><?= e($f['label']) ?></legend>
        <div class="icons__grid">
          <?php foreach (icon_set() as $key => $ic): ?>
          <label class="icon-opt"><input type="radio" name="<?= e($name) ?>" value="<?= e($key) ?>"<?= $cur === $key ? ' checked' : '' ?>><span><?= icon_svg($key, 'icon') ?><small><?= e($ic[0]) ?></small></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php elseif (!empty($f['bi'])): ?>
      <div class="f f--bi">
        <span><?= e($f['label']) ?><?= !empty($f['required']) ? ' *' : '' ?></span>
        <?php if ($f['type'] === 'textarea'): ?>
          <textarea name="<?= e($name) ?>_ar" rows="4" maxlength="<?= (int)($f['max'] ?? 2000) ?>" placeholder="بالعربي"><?= e($row[$name . '_ar'] ?? '') ?></textarea>
          <textarea name="<?= e($name) ?>_en" rows="4" maxlength="<?= (int)($f['max'] ?? 2000) ?>" dir="ltr" placeholder="English"><?= e($row[$name . '_en'] ?? '') ?></textarea>
        <?php else: ?>
          <input type="text" name="<?= e($name) ?>_ar" maxlength="<?= (int)($f['max'] ?? 200) ?>" value="<?= e($row[$name . '_ar'] ?? '') ?>" placeholder="بالعربي">
          <input type="text" name="<?= e($name) ?>_en" maxlength="<?= (int)($f['max'] ?? 200) ?>" dir="ltr" value="<?= e($row[$name . '_en'] ?? '') ?>" placeholder="English">
        <?php endif; ?>
      </div>
    <?php elseif ($f['type'] === 'number'): ?>
      <label class="f"><span><?= e($f['label']) ?></span>
        <input type="number" name="<?= e($name) ?>" min="<?= (int)($f['min'] ?? 0) ?>" max="<?= (int)($f['max'] ?? 1000000) ?>" value="<?= (int)($row[$name] ?? ($f['default'] ?? 0)) ?>" dir="ltr">
        <?php if (!empty($f['help'])): ?><small class="muted"><?= e($f['help']) ?></small><?php endif; ?></label>
    <?php elseif ($f['type'] === 'select'): ?>
      <label class="f"><span><?= e($f['label']) ?></span>
        <select name="<?= e($name) ?>">
          <?php foreach ($f['options'] as $ov => $ol): ?>
          <option value="<?= e($ov) ?>"<?= (string)($row[$name] ?? '') === (string)$ov ? ' selected' : '' ?>><?= e($ol) ?></option>
          <?php endforeach; ?>
        </select></label>
    <?php else: ?>
      <label class="f"><span><?= e($f['label']) ?><?= !empty($f['required']) ? ' *' : '' ?></span>
        <input type="text" name="<?= e($name) ?>" maxlength="<?= (int)($f['max'] ?? 200) ?>" value="<?= e($row[$name] ?? '') ?>" dir="ltr">
        <?php if (!empty($f['help'])): ?><small class="muted"><?= e($f['help']) ?></small><?php endif; ?></label>
    <?php endif; ?>
  <?php endforeach; ?>
  <label class="check"><input type="checkbox" name="visible" value="1"<?= $isNew || (int)$row['visible'] === 1 ? ' checked' : '' ?>> <span>ظاهر في الموقع</span></label>
  <div class="row">
    <button class="btn btn--main" type="submit">حفظ</button>
    <a class="btn btn--line" href="<?= e($cfg['tab']) ?>">إلغاء</a>
  </div>
</form>
<?php
}
