<?php
define('HD', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/_layout.php';
$admin = require_admin();

/**
 * Every editable site setting. type: text | textarea | tel | email | social | color | check | photo | logo | favicon
 * bi => true means two inputs (Arabic and English) stored as key_ar / key_en.
 */
function settings_schema(): array
{
    return array(
        array('id' => 'brand', 'title' => 'الهوية والمعلومات الأساسية', 'open' => true, 'fields' => array(
            array('brand_name', 'اسم المكتب / الشركة', 'text', true),
            array('owner_name', 'اسم المهندس', 'text', true),
            array('owner_title', 'اللقب المهني', 'text', true),
            array('tagline', 'عبارة قصيرة تحت الشعار', 'text', true),
            array('logo', 'الشعار (يُفضّل PNG بخلفية شفافة)', 'logo', false),
            array('favicon', 'أيقونة التبويب (PNG مربعة)', 'favicon', false),
        )),
        array('id' => 'hero', 'title' => 'الواجهة الرئيسية (أول ما يراه الزائر)', 'fields' => array(
            array('hero_title', 'العنوان الكبير', 'text', true),
            array('hero_subtitle', 'الوصف تحت العنوان', 'textarea', true),
            array('hero_image', 'صورة خلفية (اختياري)', 'photo', false),
        )),
        array('id' => 'about', 'title' => 'عن المهندس', 'fields' => array(
            array('about_text', 'النبذة (افصل الفقرات بسطر فارغ)', 'textarea', true),
            array('about_image', 'صورة شخصية أو صورة عمل (اختياري)', 'photo', false),
        )),
        array('id' => 'sections', 'title' => 'عناوين الأقسام وإظهارها', 'fields' => array(
            array('sec_services_title', 'عنوان قسم الخدمات', 'text', true),
            array('sec_services_intro', 'وصف قسم الخدمات', 'text', true),
            array('sec_projects_title', 'عنوان قسم الأعمال', 'text', true),
            array('sec_projects_intro', 'وصف قسم الأعمال', 'text', true),
            array('sec_about_title', 'عنوان قسم عن المهندس', 'text', true),
            array('sec_skills_title', 'عنوان قسم المهارات', 'text', true),
            array('sec_skills_intro', 'وصف قسم المهارات', 'text', true),
            array('sec_testimonials_title', 'عنوان قسم آراء العملاء', 'text', true),
            array('sec_contact_title', 'عنوان قسم التواصل', 'text', true),
            array('sec_contact_intro', 'وصف قسم التواصل', 'text', true),
            array('show_services', 'إظهار قسم الخدمات', 'check', false),
            array('show_projects', 'إظهار قسم الأعمال', 'check', false),
            array('show_about', 'إظهار قسم عن المهندس', 'check', false),
            array('show_stats', 'إظهار الأرقام (ضمن قسم عن المهندس)', 'check', false),
            array('show_skills', 'إظهار قسم المهارات', 'check', false),
            array('show_testimonials', 'إظهار قسم آراء العملاء', 'check', false),
            array('show_contact', 'إظهار قسم التواصل', 'check', false),
        )),
        array('id' => 'contact', 'title' => 'التواصل والسوشيال ميديا', 'fields' => array(
            array('phone', 'رقم الهاتف (بصيغة دولية مثل +963...)', 'tel', false),
            array('whatsapp', 'رقم واتساب (بصيغة دولية)', 'tel', false),
            array('email', 'البريد الإلكتروني الظاهر في الموقع', 'email', false),
            array('address', 'العنوان', 'text', true),
            array('hours', 'ساعات العمل', 'text', true),
            array('whatsapp_message', 'رسالة واتساب الجاهزة', 'textarea', true),
            array('instagram', 'إنستغرام (رابط الحساب أو اسم المستخدم)', 'social', false),
            array('facebook', 'فيسبوك (رابط الصفحة أو اسمها)', 'social', false),
            array('tiktok', 'تيك توك', 'social', false),
            array('youtube', 'يوتيوب', 'social', false),
            array('linkedin', 'لينكدإن', 'social', false),
            array('telegram', 'تيليغرام', 'social', false),
            array('notify_email', 'البريد الذي تصله رسائل النموذج', 'email', false),
            array('mail_enabled', 'أرسل لي رسالة بريد عند وصول رسالة جديدة', 'check', false),
        )),
        array('id' => 'seo', 'title' => 'محركات البحث والمشاركة', 'fields' => array(
            array('seo_title', 'عنوان الصفحة في جوجل', 'text', true),
            array('seo_description', 'وصف الصفحة في جوجل (حتى 160 حرفاً)', 'textarea', true),
            array('og_image', 'صورة المشاركة على واتساب وفيسبوك (1200×630)', 'photo', false),
            array('footer_note', 'ملاحظة أسفل الصفحة', 'text', true),
        )),
        array('id' => 'look', 'title' => 'الألوان', 'fields' => array(
            array('color_primary', 'اللون الأساسي (العنابي)', 'color', false),
            array('color_accent', 'اللون الثانوي (الزيتي)', 'color', false),
        )),
    );
}

$errors = array();
if (is_post()) {
    csrf_verify();
    $current = settings(true);
    $save = array();
    foreach (settings_schema() as $g) {
        foreach ($g['fields'] as $f) {
            list($key, $label, $type, $bi) = $f;
            $names = $bi ? array($key . '_ar', $key . '_en') : array($key);
            foreach ($names as $n) {
                $raw = $_POST[$n] ?? '';
                switch ($type) {
                    case 'text':
                        $save[$n] = clean_str($raw, 200);
                        break;
                    case 'textarea':
                        $save[$n] = clean_text($raw, 3000);
                        break;
                    case 'tel':
                        $v = clean_str($raw, 25);
                        if ($v !== '' && !preg_match('/^[0-9+\-\s()]{6,25}$/', $v)) {
                            $errors[] = $label . ': رقم غير صالح.';
                        } else {
                            $save[$n] = $v;
                        }
                        break;
                    case 'email':
                        $v = clean_str($raw, 120);
                        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = $label . ': بريد غير صالح.';
                        } else {
                            $save[$n] = $v;
                        }
                        break;
                    case 'social':
                        $v = clean_str($raw, 200);
                        if ($v !== '' && social_url($n, $v) === '') {
                            $errors[] = $label . ': أدخل رابطاً كاملاً يبدأ بـ https:// أو اسم المستخدم فقط.';
                        } else {
                            $save[$n] = $v;
                        }
                        break;
                    case 'color':
                        $v = clean_str($raw, 7);
                        if (valid_hex_color($v)) {
                            $save[$n] = strtoupper($v);
                        } else {
                            $errors[] = $label . ': لون غير صالح.';
                        }
                        break;
                    case 'check':
                        $save[$n] = isset($_POST[$n]) ? '1' : '0';
                        break;
                    case 'photo':
                    case 'logo':
                    case 'favicon':
                        $old = (string)($current[$n] ?? '');
                        if (!empty($_POST['remove_' . $n]) && $old !== '') {
                            delete_upload($old);
                            $save[$n] = '';
                            if ($type === 'logo') {
                                $save['logo_alpha'] = '1';
                            }
                        }
                        if (isset($_FILES[$n]) && is_array($_FILES[$n]) && (int)($_FILES[$n]['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
                            try {
                                if ($type === 'photo') {
                                    $r = process_photo($_FILES[$n], 'site');
                                    if ($r['thumb'] !== $r['file']) {
                                        delete_upload($r['thumb']);
                                    }
                                    $newFile = $r['file'];
                                } else {
                                    $r = process_logo($_FILES[$n], $type === 'favicon' ? 256 : 900);
                                    $newFile = $r['file'];
                                    if ($type === 'logo') {
                                        $save['logo_alpha'] = $r['alpha'] ? '1' : '0';
                                    }
                                }
                                $oldNow = (string)($save[$n] ?? $old);
                                if ($oldNow !== '') {
                                    delete_upload($oldNow);
                                }
                                $save[$n] = $newFile;
                            } catch (RuntimeException $ex) {
                                $errors[] = $label . ': ' . $ex->getMessage();
                            }
                        }
                        break;
                }
            }
        }
    }
    foreach ($save as $k => $v) {
        set_setting($k, (string)$v);
    }
    settings(true);
    audit('settings_saved', (string)$admin['username']);
    if ($errors) {
        flash_set('تم حفظ ما أمكن، لكن بعض الحقول تحتاج تصحيحاً: ' . implode(' / ', $errors), 'err');
    } else {
        flash_set('تم حفظ الإعدادات.');
    }
    redirect('settings.php');
}

$S = settings(true);
admin_head('إعدادات الموقع', 'settings.php');
?>
<form method="post" enctype="multipart/form-data" class="stack">
  <?= csrf_field() ?>
  <?php foreach (settings_schema() as $g): ?>
  <details class="panel acc"<?= !empty($g['open']) ? ' open' : '' ?>>
    <summary><?= e($g['title']) ?></summary>
    <div class="acc__body stack">
      <?php foreach ($g['fields'] as $f): list($key, $label, $type, $bi) = $f; ?>
        <?php if ($type === 'check'): ?>
          <label class="check"><input type="checkbox" name="<?= e($key) ?>" value="1"<?= ($S[$key] ?? '') === '1' ? ' checked' : '' ?>> <span><?= e($label) ?></span></label>
        <?php elseif ($type === 'photo' || $type === 'logo' || $type === 'favicon'): ?>
          <div class="f">
            <span><?= e($label) ?></span>
            <?php $cur = safe_upload_rel((string)($S[$key] ?? '')); ?>
            <?php if ($cur !== ''): ?>
              <div class="current"><img src="<?= e(upload_url($cur)) ?>" alt=""><label class="check"><input type="checkbox" name="remove_<?= e($key) ?>" value="1"> <span>حذف الصورة الحالية</span></label></div>
            <?php elseif ($type === 'logo'): ?>
              <p class="muted small">يُستخدم الآن الشعار الافتراضي (هارموني ديكور). ارفع ملفاً لاستبداله.</p>
            <?php endif; ?>
            <input type="file" name="<?= e($key) ?>" accept="image/png,image/jpeg,image/webp"<?= $type === 'photo' ? ' data-resize' : '' ?>>
          </div>
        <?php elseif ($type === 'color'): ?>
          <label class="f"><span><?= e($label) ?></span>
            <input type="color" name="<?= e($key) ?>" value="<?= e($S[$key] ?? '#000000') ?>"></label>
        <?php elseif ($bi): ?>
          <div class="f f--bi">
            <span><?= e($label) ?></span>
            <?php if ($type === 'textarea'): ?>
              <textarea name="<?= e($key) ?>_ar" rows="4" maxlength="3000" placeholder="بالعربي"><?= e($S[$key . '_ar'] ?? '') ?></textarea>
              <textarea name="<?= e($key) ?>_en" rows="4" maxlength="3000" dir="ltr" placeholder="English"><?= e($S[$key . '_en'] ?? '') ?></textarea>
            <?php else: ?>
              <input type="text" name="<?= e($key) ?>_ar" maxlength="200" value="<?= e($S[$key . '_ar'] ?? '') ?>" placeholder="بالعربي">
              <input type="text" name="<?= e($key) ?>_en" maxlength="200" dir="ltr" value="<?= e($S[$key . '_en'] ?? '') ?>" placeholder="English">
            <?php endif; ?>
          </div>
        <?php else: ?>
          <label class="f"><span><?= e($label) ?></span>
            <?php if ($type === 'textarea'): ?>
              <textarea name="<?= e($key) ?>" rows="4" maxlength="3000"><?= e($S[$key] ?? '') ?></textarea>
            <?php else: ?>
              <input type="<?= $type === 'tel' ? 'tel' : ($type === 'email' ? 'email' : 'text') ?>" name="<?= e($key) ?>" maxlength="200" dir="ltr" value="<?= e($S[$key] ?? '') ?>">
            <?php endif; ?>
          </label>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </details>
  <?php endforeach; ?>
  <div class="savebar"><button class="btn btn--main" type="submit">حفظ كل الإعدادات</button></div>
</form>
<?php admin_foot(); ?>
