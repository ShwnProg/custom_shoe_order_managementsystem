<?php
/** @var array $order */
$progressSteps = ['Submitted', 'Approved', 'Payment verified', 'Production', 'Completed'];
$progressIndex = max(1, min(5, (int) $order['currentStage']));
$stageLabel = $order['status'] === 'Shipped' ? 'Shipped' : ($order['status'] === 'Delivered' ? 'Delivered' : $progressSteps[$progressIndex - 1]);
?>
<span class="order-mini-progress" role="progressbar" aria-valuenow="<?= $progressIndex ?>" aria-valuemin="1" aria-valuemax="5" aria-label="<?= htmlspecialchars($stageLabel, ENT_QUOTES, 'UTF-8') ?>, step <?= $progressIndex ?> of 5">
    <span class="order-mini-progress__label"><?= htmlspecialchars($stageLabel, ENT_QUOTES, 'UTF-8') ?></span>
    <span class="order-mini-progress__track" aria-hidden="true">
        <?php foreach ($progressSteps as $index => $step):
            $stage = $index + 1;
            $isPostProduction = in_array($order['status'], ['Shipped', 'Delivered'], true);
            $class = $stage < $progressIndex || ($isPostProduction && $stage === 5) ? 'is-complete' : ($stage === $progressIndex ? 'is-current' : '');
        ?>
            <i class="<?= $class ?>"></i>
        <?php endforeach; ?>
    </span>
</span>
