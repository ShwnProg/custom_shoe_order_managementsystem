<?php

function render_request_status(string $status): void
{
    ?>
    <span class="request-status" data-status="<?= request_escape($status) ?>"><?= request_escape(CustomDesignRequests::STATUSES[$status] ?? $status) ?></span>
    <?php
}

