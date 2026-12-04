<?php if (!empty($flowProgress) && empty($flowProgress['closed'])): ?>
<ol class="ot-steps flow-progress" aria-label="Order progress" style="--flow-count:<?= count($flowProgress['steps']) ?>">
<?php foreach ($flowProgress['steps'] as $flowIndex => $flowLabel):
    $flowState = !empty($flowProgress['completed']) || $flowIndex < (int) $flowProgress['index']
        ? 'complete'
        : ($flowIndex === (int) $flowProgress['index'] ? 'current' : 'upcoming');
    $flowStateLabel = $flowState === 'complete' ? 'Completed' : ($flowState === 'current' ? 'Current step' : 'Upcoming');
?>
    <li class="ot-step" data-state="<?= $flowState ?>"<?= $flowState === 'current' ? ' aria-current="step"' : '' ?>>
        <span class="ot-marker flow-progress-marker" aria-hidden="true"><?= $flowState === 'complete' ? customer_icon('check') : ($flowIndex + 1) ?></span>
        <span class="ot-step-copy">
            <span class="ot-step-label"><?= request_escape($flowLabel) ?></span>
            <?php if ($flowState !== 'upcoming'): ?><span class="ot-step-state" aria-hidden="true"><?= $flowStateLabel ?></span><?php endif; ?>
            <span class="sr-only"> — <?= $flowStateLabel ?></span>
        </span>
    </li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
