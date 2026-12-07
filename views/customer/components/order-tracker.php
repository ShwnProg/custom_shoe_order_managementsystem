<?php
/**
 * Shared Order Progress Tracker Card (Customer, Admin, Staff).
 * @var array $tracker
 * Expects $tracker = [
 *   'eyebrow'     => string,            // Single category or role label
 *   'title'       => ?string,           // Optional heading (e.g. Customer stage title)
 *   'summary'     => ?string,           // Role-adapted 1-line supporting text
 *   'badge'       => ?array,            // ['label' => string, 'tone' => 'info'|'warning'|'success'|'danger'|'neutral']
 *   'action'      => ?array,            // ['href' => string, 'label' => string]
 *   'progress'    => array,             // Output of OrderPresentation::progress()
 *   'closedTitle' => ?string,           // Closed heading when progress['closed'] is true
 *   'closedCopy'  => ?string,           // Closed explanation
 *   'checks'      => ?array,            // Optional legacy requirement checks [label => bool]
 *   'cardClass'   => ?string,           // Optional extra wrapper class
 *   'ariaLabel'   => ?string,
 * ]
 */
$flowProgress = $tracker['progress'] ?? ['steps' => [], 'index' => 0, 'closed' => false, 'completed' => false];
$otClosed = !empty($flowProgress['closed']);
$otCompleted = !empty($flowProgress['completed']);
$otCardClass = trim('ot-card ' . ($tracker['cardClass'] ?? '') . ($otClosed ? ' is-closed' : ''));
$otBadge = $tracker['badge'] ?? null;
$otAction = $tracker['action'] ?? null;
?>
<section class="<?= request_escape($otCardClass) ?>" aria-label="<?= request_escape($tracker['ariaLabel'] ?? 'Order progress') ?>">
    <div class="ot-head">
        <div class="ot-head-main">
            <div class="ot-meta-row">
                <?php if (!empty($tracker['eyebrow'])): ?>
                    <p class="ot-eyebrow"><?= request_escape($tracker['eyebrow']) ?></p>
                <?php endif; ?>
                <?php if ($otBadge && !empty($tracker['title'])): ?>
                    <span class="ot-badge ot-badge--<?= request_escape($otBadge['tone'] ?? 'neutral') ?>"><?= request_escape($otBadge['label']) ?></span>
                <?php endif; ?>
            </div>
            <?php if (!empty($tracker['title'])): ?>
                <h2 class="ot-title"><?= request_escape($tracker['title']) ?></h2>
            <?php endif; ?>
            <?php if (!empty($tracker['summary'])): ?>
                <p class="ot-summary"><?= request_escape($tracker['summary']) ?></p>
            <?php endif; ?>
        </div>
        <?php if (($otBadge && empty($tracker['title'])) || $otAction): ?>
        <div class="ot-head-right">
            <?php if ($otBadge && empty($tracker['title'])): ?>
                <span class="ot-badge ot-badge--<?= request_escape($otBadge['tone'] ?? 'neutral') ?>"><?= request_escape($otBadge['label']) ?></span>
            <?php endif; ?>
            <?php if ($otAction): ?>
                <a class="flow-next-link ot-action" href="<?= request_escape($otAction['href']) ?>"><?= request_escape($otAction['label']) ?> <?= customer_icon('arrow') ?></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($otClosed): ?>
    <div class="ot-closed" role="status">
        <span class="ot-closed-icon" aria-hidden="true"><?= customer_icon('x') ?></span>
        <div class="ot-closed-copy">
            <strong><?= request_escape($tracker['closedTitle'] ?? 'Order closed') ?></strong>
            <?php if (!empty($tracker['closedCopy'])): ?>
                <p><?= request_escape($tracker['closedCopy']) ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
        <?php require __DIR__ . '/flow-progress.php'; ?>
    <?php endif; ?>

    <?php if (!empty($tracker['checks']) && !$otClosed): ?>
    <ul class="ot-requirements" aria-label="Order requirements">
        <?php foreach ($tracker['checks'] as $checkLabel => $checkDone): ?>
        <li data-done="<?= $checkDone ? 'true' : 'false' ?>"><?= customer_icon($checkDone ? 'check' : 'clock') ?><span><?= request_escape($checkLabel) ?> · <?= $checkDone ? 'Complete' : 'Pending' ?></span></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
