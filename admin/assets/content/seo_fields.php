<?php
/**
 * SEO fields for the add/edit forms of blogs and projects.
 * Edit pages set $seo_key ("blog:<id>" or "project:<id>") first; add pages leave it unset.
 * Saved by seo_save_fields() in functions.php.
 */
require_once __DIR__ . '/../includes/seo.php';
$seo_fields = seo_get($con, $seo_key ?? '');
?>
<div class="border rounded p-3 mb-3 w-100">
    <h6 class="fw-bold mb-1">SEO (optional)</h6>
    <p class="text-muted mb-3"><small>Leave a field empty to use the title and description above.
        <?php if (!empty($seo_key)) { ?>
            Header and bottom tags are on the <a href="seo.php?page=<?php echo seo_e($seo_key) ?>">SEO page</a>.
        <?php } ?></small></p>
    <div class="mb-3">
        <label class="form-label" for="seo_title">Meta Title : <small class="text-muted" data-seo-count="seo_title" data-best="60"></small></label>
        <input type="text" class="form-control form-control-sm" name="seo_title" id="seo_title" value="<?php echo seo_e($seo_fields['title']) ?>" placeholder="Enter Meta Title">
    </div>
    <div class="mb-3">
        <label class="form-label" for="seo_description">Meta Description : <small class="text-muted" data-seo-count="seo_description" data-best="160"></small></label>
        <textarea class="form-control form-control-sm" rows="3" name="seo_description" id="seo_description" placeholder="Enter Meta Description"><?php echo seo_e($seo_fields['description']) ?></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label" for="seo_keywords">Meta Keywords :</label>
        <input type="text" class="form-control form-control-sm" name="seo_keywords" id="seo_keywords" value="<?php echo seo_e($seo_fields['keywords']) ?>" placeholder="keyword one, keyword two">
    </div>
    <div>
        <label class="form-label" for="seo_canonical">Canonical URL :</label>
        <input type="text" class="form-control form-control-sm" name="seo_canonical" id="seo_canonical" value="<?php echo seo_e($seo_fields['canonical']) ?>" placeholder="Empty uses this page's own URL">
        <small class="text-muted">Only fill this if another URL is the main version of this page.</small>
    </div>
</div>
<script>
    document.querySelectorAll('[data-seo-count]').forEach(function (label) {
        const field = document.getElementById(label.dataset.seoCount);
        const show = () => label.textContent = '(' + field.value.length + ' characters, best under ' + label.dataset.best + ')';
        field.addEventListener('input', show);
        show();
    });
</script>
