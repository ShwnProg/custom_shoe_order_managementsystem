<?php
/** @var string $editSection */
?>
<div class="profile-edit-actions" data-profile-actions hidden>
    <button class="button button--dark button--compact" type="submit">Save changes</button>
    <button class="button button--text button--compact" type="button" data-cancel-profile="<?= htmlspecialchars($editSection, ENT_QUOTES, 'UTF-8') ?>">Cancel</button>
</div>
