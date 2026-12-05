<?php
/**
 * View context supplied by the including page/controller.
 * @var Catalog $catalog
 */

$catalogJson = json_encode(
    $catalog->storefrontData($products ?? null),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
);
?>
<script type="application/json" id="veltra-catalog"><?= $catalogJson ?></script>

