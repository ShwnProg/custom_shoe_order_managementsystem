<?php

function render_status_badge(string $status): void
{
    $slug = strtolower(str_replace(' ', '-', $status));
    ?>
    <span class="status-badge status-badge--<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>">
        <span aria-hidden="true"></span><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
    </span>
    <?php
}
