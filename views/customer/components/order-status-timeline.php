<?php
/** @var array $order */
$orderSteps = ['Submitted', 'Approved', 'Payment verified', 'Production', 'Completed'];
?>
<div class="order-status-block order-status-block--compact">
    <div class="order-status-block__heading">
        <div><p class="overline">CRAFTING PROGRESS</p><h4><?= htmlspecialchars($order['production']['message'], ENT_QUOTES, 'UTF-8') ?></h4></div>
        <span><?= htmlspecialchars($order['production']['updated'], ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <ol class="order-progress" aria-label="Progress for order <?= htmlspecialchars($order['id'], ENT_QUOTES, 'UTF-8') ?>">
        <?php foreach ($orderSteps as $index => $step):
            $stage = $index + 1;
            $isCurrent = $stage === $order['currentStage'] && $order['currentStage'] < 5;
            $isComplete = $stage < $order['currentStage'] || ($order['currentStage'] === 5 && $stage <= 5);
        ?>
            <li class="<?= $isComplete ? 'is-complete' : '' ?><?= $isCurrent ? ' is-current' : '' ?>" <?= $isCurrent ? 'aria-current="step"' : '' ?>>
                <span class="order-progress__dot"><?= $isComplete ? customer_icon('check') : ($isCurrent ? '<i></i>' : '') ?></span>
                <span><?= htmlspecialchars($step, ENT_QUOTES, 'UTF-8') ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
