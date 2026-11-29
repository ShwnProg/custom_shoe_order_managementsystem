<?php if(!$flowProgress['closed']): ?>
<ol class="flow-progress" aria-label="Order progress" style="--flow-count:<?= count($flowProgress['steps']) ?>">
<?php foreach($flowProgress['steps'] as $flowIndex=>$flowLabel):$flowState=$flowProgress['completed']||$flowIndex<$flowProgress['index']?'complete':($flowIndex===$flowProgress['index']?'current':'upcoming'); ?>
 <li data-state="<?= $flowState ?>"<?= $flowState==='current'?' aria-current="step"':'' ?>><span class="flow-progress-marker" aria-hidden="true"><?= $flowState==='complete'?customer_icon('check'):$flowIndex+1 ?></span><span><?= request_escape($flowLabel) ?></span><span class="sr-only"> — <?= $flowState==='complete'?'Done':($flowState==='current'?'Current step':'Upcoming') ?></span></li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
