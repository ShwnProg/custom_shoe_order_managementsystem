<?php

function render_profile_field(array $field): void
{
    $id = 'profile-' . $field['name'];
    ?>
    <label class="profile-field" for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
        <span><?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?></span>
        <input
            id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
            type="<?= htmlspecialchars($field['type'] ?? 'text', ENT_QUOTES, 'UTF-8') ?>"
            name="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>"
            value="<?= htmlspecialchars($field['value'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            placeholder="<?= htmlspecialchars($field['placeholder'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            autocomplete="<?= htmlspecialchars($field['autocomplete'] ?? 'off', ENT_QUOTES, 'UTF-8') ?>"
            <?= !empty($field['required']) ? 'required' : '' ?>
            <?= !empty($field['readonly']) ? 'readonly' : '' ?>
            maxlength="<?= (int) ($field['maxLength'] ?? 200) ?>"
            disabled>
        <?php if (!empty($field['hint'])): ?><small><?= htmlspecialchars($field['hint'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
    </label>
    <?php
}
