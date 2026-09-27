<?php
/** @var array $preference */
?>
<label class="toggle-row">
    <span><strong><?= htmlspecialchars($preference['label'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($preference['description'], ENT_QUOTES, 'UTF-8') ?></small></span>
    <input type="checkbox" name="<?= htmlspecialchars($preference['name'], ENT_QUOTES, 'UTF-8') ?>" <?= $preference['enabled'] ? 'checked' : '' ?>>
    <i aria-hidden="true"></i>
</label>
