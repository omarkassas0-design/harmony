<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
$admin = require_admin();

const MAX_IMAGES_PER_PROJECT = 40;
const MAX_IMAGES_PER_SAVE = 20;

/** Normalise $_FILES['images'] (multiple) into a list of single-file arrays. */
function files_list(string $field): array
{
    $out = array();
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'] ?? null)) {
        return $out;
    }
    $f = $_FILES[$field];
    foreach ($f['name'] as $i => $n) {
        if ((int)$f['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = array('name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]);
    }
    return $out;
}

function delete_project_image(array $im): void
{
    delete_upload((string)$im['file']);
    if ($im['thumb'] !== $im['file']) {
        delete_upload((string)$im['thumb']);
    }
    run('DELETE FROM project_images WHERE id = ?', array((int)$im['id']));
}

function renumber_images(int $pid): void
{
    $ids = array_column(rows('SELECT id FROM project_images WHERE project_id = ? ORDER BY sort, id', array($pid)), 'id');
    foreach ($ids as $pos => $rid) {
        run('UPDATE project_images SET sort = ? WHERE id = ?', array($pos, (int)$rid));
    }
}

if (is_post()) {
    // PHP drops the whole request when it is bigger than post_max_size.
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        flash_set('حجم الصور المرفوعة أكبر من المسموح في الاستضافة. ارفع عدداً أقل من الصور في كل مرة (5 إلى 8).', 'err');
        redirect('projects.php');
    }
    csrf_verify();
    $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
    $pid = (int)($_POST['id'] ?? 0);

    if ($do === 'delete' && $pid > 0) {
        foreach (rows('SELECT * FROM project_images WHERE project_id = ?', array($pid)) as $im) {
            delete_project_image($im);
        }
        run('DELETE FROM projects WHERE id = ?', array($pid));
        audit('project_deleted', (string)$admin['username']);
        flash_set('تم حذف المشروع وصوره.');
        redirect('projects.php');
    }
    if (($do === 'toggle' || $do === 'feature') && $pid > 0) {
        run('UPDATE projects SET ' . ($do === 'toggle' ? 'visible' : 'featured') . ' = 1 - ' . ($do === 'toggle' ? 'visible' : 'featured') . ' WHERE id = ?', array($pid));
        redirect('projects.php');
    }
    if ($do === 'save') {
        $problem = '';
        $titleAr = clean_str($_POST['title_ar'] ?? '', 120);
        $titleEn = clean_str($_POST['title_en'] ?? '', 120);
        if ($titleAr === '' && $titleEn === '') {
            $problem = 'اسم المشروع مطلوب (بالعربي أو الإنجليزي).';
        }
        $serviceId = (int)($_POST['service_id'] ?? 0);
        if ($serviceId > 0 && !row('SELECT id FROM services WHERE id = ?', array($serviceId))) {
            $serviceId = 0;
        }
        $year = (int)($_POST['year'] ?? 0);
        if ($year !== 0 && ($year < 1950 || $year > 2100)) {
            $year = 0;
        }
        $status = ($_POST['status'] ?? '') === 'in_progress' ? 'in_progress' : 'completed';
        $vals = array(
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'service_id' => $serviceId,
            'location_ar' => clean_str($_POST['location_ar'] ?? '', 120),
            'location_en' => clean_str($_POST['location_en'] ?? '', 120),
            'year' => $year,
            'area' => clean_str($_POST['area'] ?? '', 40),
            'status' => $status,
            'desc_ar' => clean_text($_POST['desc_ar'] ?? '', 5000),
            'desc_en' => clean_text($_POST['desc_en'] ?? '', 5000),
            'featured' => isset($_POST['featured']) ? 1 : 0,
            'visible' => isset($_POST['visible']) ? 1 : 0,
        );
        if ($problem !== '') {
            flash_set($problem, 'err');
            redirect('projects.php' . ($pid > 0 ? '?a=edit&id=' . $pid : '?a=new'));
        }

        if ($pid > 0 && row('SELECT id FROM projects WHERE id = ?', array($pid))) {
            $set = implode(', ', array_map(function ($c) { return "$c = ?"; }, array_keys($vals)));
            $params = array_values($vals);
            $params[] = $pid;
            run("UPDATE projects SET $set WHERE id = ?", $params);
        } else {
            $base = substr(slugify($titleEn), 0, 50);
            if ($base === '') {
                $base = 'project';
            }
            $slug = $base;
            while (val('SELECT 1 FROM projects WHERE slug = ?', array($slug))) {
                $slug = $base . '-' . rand_hex(2);
            }
            $vals['slug'] = $slug;
            $vals['created_at'] = time();
            $cols = implode(', ', array_keys($vals));
            $marks = implode(', ', array_fill(0, count($vals), '?'));
            run("INSERT INTO projects ($cols) VALUES ($marks)", array_values($vals));
            $pid = last_id();
        }

        // Remove images ticked for deletion.
        if (!empty($_POST['del']) && is_array($_POST['del'])) {
            foreach ($_POST['del'] as $imgId) {
                $im = row('SELECT * FROM project_images WHERE id = ? AND project_id = ?', array((int)$imgId, $pid));
                if ($im) {
                    delete_project_image($im);
                }
            }
        }
        // New cover chosen among existing images.
        $coverId = (int)($_POST['cover'] ?? 0);
        if ($coverId > 0 && row('SELECT id FROM project_images WHERE id = ? AND project_id = ?', array($coverId, $pid))) {
            run('UPDATE project_images SET sort = -1 WHERE id = ?', array($coverId));
        }
        renumber_images($pid);

        // New uploads.
        $errors = array();
        $files = files_list('images');
        if (count($files) > MAX_IMAGES_PER_SAVE) {
            $errors[] = 'تم رفع أول ' . MAX_IMAGES_PER_SAVE . ' صورة فقط في هذه المرة.';
            $files = array_slice($files, 0, MAX_IMAGES_PER_SAVE);
        }
        $have = (int)val('SELECT COUNT(*) FROM project_images WHERE project_id = ?', array($pid));
        $added = 0;
        foreach ($files as $f) {
            if ($have + $added >= MAX_IMAGES_PER_PROJECT) {
                $errors[] = 'الحد الأقصى ' . MAX_IMAGES_PER_PROJECT . ' صورة لكل مشروع.';
                break;
            }
            try {
                $r = process_photo($f, 'projects');
                $next = (int)val('SELECT COALESCE(MAX(sort), -1) + 1 FROM project_images WHERE project_id = ?', array($pid));
                run('INSERT INTO project_images(project_id, file, thumb, sort) VALUES(?,?,?,?)', array($pid, $r['file'], $r['thumb'], $next));
                $added++;
            } catch (RuntimeException $ex) {
                $errors[] = (string)$f['name'] . ': ' . $ex->getMessage();
            }
        }
        audit('project_saved', (string)$admin['username']);
        if ($errors) {
            flash_set('تم حفظ المشروع. ملاحظات: ' . implode(' / ', array_slice($errors, 0, 4)), 'err');
        } else {
            flash_set('تم حفظ المشروع.' . ($added > 0 ? ' (أُضيفت ' . $added . ' صورة)' : ''));
        }
        redirect('projects.php?a=edit&id=' . $pid);
    }
    redirect('projects.php');
}

$action = isset($_GET['a']) && is_string($_GET['a']) ? $_GET['a'] : 'list';
$id = isset($_GET['id']) && is_string($_GET['id']) ? (int)$_GET['id'] : 0;
$services = rows('SELECT id, title_ar, title_en FROM services ORDER BY sort, id');

admin_head('المشاريع', 'projects.php');

if ($action === 'new' || $action === 'edit') {
    $p = array();
    $images = array();
    if ($action === 'edit') {
        $p = row('SELECT * FROM projects WHERE id = ?', array($id));
        if (!$p) {
            echo '<p>المشروع غير موجود.</p>';
            admin_foot();
            exit;
        }
        $images = rows('SELECT * FROM project_images WHERE project_id = ? ORDER BY sort, id', array($id));
    }
    $isNew = !$p;
    $g = function ($k, $d = '') use ($p) { return $p ? (string)$p[$k] : (string)$d; };
    ?>
<form method="post" enctype="multipart/form-data" class="stack">
  <?= csrf_field() ?>
  <input type="hidden" name="do" value="save">
  <input type="hidden" name="id" value="<?= $isNew ? 0 : (int)$p['id'] ?>">

  <section class="panel stack">
    <h2>بيانات المشروع</h2>
    <div class="f f--bi"><span>اسم المشروع *</span>
      <input type="text" name="title_ar" maxlength="120" value="<?= e($g('title_ar')) ?>" placeholder="بالعربي">
      <input type="text" name="title_en" maxlength="120" dir="ltr" value="<?= e($g('title_en')) ?>" placeholder="English">
    </div>
    <label class="f"><span>نوع العمل</span>
      <select name="service_id">
        <option value="0">— بدون —</option>
        <?php foreach ($services as $s): ?>
        <option value="<?= (int)$s['id'] ?>"<?= (int)$g('service_id', 0) === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['title_ar'] !== '' ? $s['title_ar'] : $s['title_en']) ?></option>
        <?php endforeach; ?>
      </select></label>
    <div class="f f--bi"><span>الموقع (المدينة / الحي)</span>
      <input type="text" name="location_ar" maxlength="120" value="<?= e($g('location_ar')) ?>" placeholder="بالعربي">
      <input type="text" name="location_en" maxlength="120" dir="ltr" value="<?= e($g('location_en')) ?>" placeholder="English">
    </div>
    <div class="row row--3">
      <label class="f"><span>سنة التنفيذ</span><input type="number" name="year" min="1950" max="2100" dir="ltr" value="<?= (int)$g('year', 0) > 0 ? (int)$g('year') : '' ?>"></label>
      <label class="f"><span>المساحة (مثال: 180 م²)</span><input type="text" name="area" maxlength="40" value="<?= e($g('area')) ?>"></label>
      <label class="f"><span>الحالة</span>
        <select name="status">
          <option value="completed"<?= $g('status', 'completed') === 'completed' ? ' selected' : '' ?>>منجز</option>
          <option value="in_progress"<?= $g('status') === 'in_progress' ? ' selected' : '' ?>>قيد التنفيذ</option>
        </select></label>
    </div>
    <div class="f f--bi"><span>وصف المشروع (افصل الفقرات بسطر فارغ)</span>
      <textarea name="desc_ar" rows="5" maxlength="5000" placeholder="بالعربي"><?= e($g('desc_ar')) ?></textarea>
      <textarea name="desc_en" rows="5" maxlength="5000" dir="ltr" placeholder="English"><?= e($g('desc_en')) ?></textarea>
    </div>
    <label class="check"><input type="checkbox" name="featured" value="1"<?= (int)$g('featured', 0) === 1 ? ' checked' : '' ?>> <span>مشروع مميز (يظهر أولاً)</span></label>
    <label class="check"><input type="checkbox" name="visible" value="1"<?= $isNew || (int)$p['visible'] === 1 ? ' checked' : '' ?>> <span>ظاهر في الموقع</span></label>
  </section>

  <section class="panel stack">
    <h2>الصور</h2>
    <?php if ($images): ?>
    <p class="muted small">الصورة الأولى هي غلاف المشروع. اختر «غلاف» لتغييرها، أو علّم «حذف» لإزالة صورة.</p>
    <ul class="thumbs">
      <?php foreach ($images as $i => $im): ?>
      <li class="thumb">
        <img src="<?= e(upload_url($im['thumb'])) ?>" alt="">
        <label class="check"><input type="radio" name="cover" value="<?= (int)$im['id'] ?>"> <span><?= $i === 0 ? 'الغلاف الحالي' : 'اجعلها غلافاً' ?></span></label>
        <label class="check check--del"><input type="checkbox" name="del[]" value="<?= (int)$im['id'] ?>"> <span>حذف</span></label>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <label class="f"><span>إضافة صور (JPG / PNG / WebP، يمكنك اختيار عدة صور)</span>
      <input type="file" name="images[]" accept="image/png,image/jpeg,image/webp" multiple data-resize>
      <small class="muted">تُصغَّر الصور وتُضغط تلقائياً. ارفع 5 إلى 8 صور في كل مرة ليكون الرفع سريعاً.</small></label>
    <div class="previews" data-previews></div>
  </section>

  <div class="savebar">
    <button class="btn btn--main" type="submit">حفظ المشروع</button>
    <a class="btn btn--line" href="projects.php">رجوع</a>
    <?php if (!$isNew): ?>
    <a class="btn btn--line" target="_blank" rel="noopener" href="<?= e(lurl('project.php', array('slug' => $p['slug']), '', 'ar')) ?>">معاينة في الموقع</a>
    <?php endif; ?>
  </div>
</form>
<?php if (!$isNew): ?>
<form method="post" class="panel" data-confirm="سيُحذف المشروع وكل صوره نهائياً. هل أنت متأكد؟">
  <?= csrf_field() ?>
  <input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
  <button class="btn btn--danger" type="submit">حذف هذا المشروع</button>
</form>
<?php endif; ?>
<?php
    admin_foot();
    exit;
}

$list = rows(project_select_sql() . ' ORDER BY p.featured DESC, p.id DESC');
?>
<p><a class="btn btn--main" href="projects.php?a=new">+ إضافة مشروع</a></p>
<?php if (!$list): ?><div class="panel empty">لم تضف مشاريع بعد. أضف أول مشروع بصوره ووصفه.</div><?php endif; ?>
<ul class="items">
  <?php foreach ($list as $p): ?>
  <li class="item<?= (int)$p['visible'] === 1 ? '' : ' is-off' ?>">
    <?php if (!empty($p['cover_thumb'])): ?><img class="item__img" src="<?= e(upload_url($p['cover_thumb'])) ?>" alt=""><?php else: ?><span class="item__img item__img--ph"></span><?php endif; ?>
    <div class="item__main">
      <strong><?= e($p['title_ar'] !== '' ? $p['title_ar'] : $p['title_en']) ?></strong>
      <span class="muted"><?= e(trim($p['location_ar'] . ' ' . ((int)$p['year'] > 0 ? $p['year'] : ''))) ?></span>
      <span>
        <?php if ((int)$p['featured'] === 1): ?><em class="tag tag--on">مميز</em><?php endif; ?>
        <?php if ((int)$p['visible'] !== 1): ?><em class="tag">مخفي</em><?php endif; ?>
        <?php if ($p['status'] === 'in_progress'): ?><em class="tag">قيد التنفيذ</em><?php endif; ?>
      </span>
    </div>
    <div class="item__act">
      <a class="btn btn--line" href="projects.php?a=edit&amp;id=<?= (int)$p['id'] ?>">تعديل</a>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn--line" type="submit"><?= (int)$p['visible'] === 1 ? 'إخفاء' : 'إظهار' ?></button></form>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="feature"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn--line" type="submit"><?= (int)$p['featured'] === 1 ? 'إلغاء التمييز' : 'تمييز' ?></button></form>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
<?php admin_foot(); ?>
