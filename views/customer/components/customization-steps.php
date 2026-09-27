<?php
$customizationSteps = [
    ['number' => '01', 'title' => 'Choose your silhouette', 'description' => 'Start with the shape that fits your style.'],
    ['number' => '02', 'title' => 'Customize every detail', 'description' => 'Select materials, colors, and personal finishes.'],
    ['number' => '03', 'title' => 'Review and order', 'description' => 'Confirm your design and send it to the studio.'],
];
?>
<section class="template-process">
    <div class="customer-container template-process__grid">
        <header><p class="overline">OPTIONAL PERSONALIZATION</p><h2>Make the pair<br>your own.</h2></header>
        <ol>
            <?php foreach ($customizationSteps as $step): ?>
                <li><span><?= htmlspecialchars($step['number'], ENT_QUOTES, 'UTF-8') ?></span><div><h3><?= htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8') ?></h3><p><?= htmlspecialchars($step['description'], ENT_QUOTES, 'UTF-8') ?></p></div></li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
