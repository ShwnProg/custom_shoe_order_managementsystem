<?php

function render_request_status(string $status, string $source=''): void
{
    ?>
    <span class="request-status" data-status="<?= request_escape($status) ?>"><?= request_escape($GLOBALS['customerStage']['label'] ?? CustomDesignRequests::statusLabel($status,$source)) ?></span>
    <?php
}

