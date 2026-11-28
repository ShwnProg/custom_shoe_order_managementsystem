<?php
function operation_recovery_markup(): void
{
    $recovery=$_SESSION['operation_form']??null;unset($_SESSION['operation_form']);
    if($recovery): ?><script type="application/json" id="operation-form-recovery"><?= json_encode($recovery,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><?php endif;
    ?><script src="<?= htmlspecialchars(app_url('src/js/operations.js?v=quote-recovery-2'),ENT_QUOTES,'UTF-8') ?>" defer></script><?php
}
