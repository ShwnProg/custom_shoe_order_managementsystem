<?php
/**
 * View context supplied by the including page/controller.
 * @var int $order3dId
 */
 // Included only inside an authorized Admin or assigned Staff order page. ?>
<div class="order-3d-action">
 <button type="button" class="request-secondary" data-order-3d-open data-design-url="<?= request_escape(app_url('controllers/order_design_3d.php?request='.(int)$order3dId)) ?>"><?= customer_icon('studio') ?> View 3D design</button>
 <span>Rotate and inspect the ordered design.</span>
</div>
<dialog class="order-3d-dialog" aria-labelledby="order-3d-title" aria-describedby="order-3d-help" data-order-3d-dialog>
 <header><div><h2 id="order-3d-title">Ordered 3D design</h2><p data-order-3d-meta>Read-only preview</p></div><button type="button" class="request-secondary" data-order-3d-close aria-label="Close 3D design" autofocus>Close</button></header>
 <p id="order-3d-help">Drag to rotate, scroll to zoom, or use the view buttons. This preview does not change the order.</p>
 <p role="status" aria-live="polite" data-order-3d-status></p>
 <div class="order-3d-canvas" data-order-3d-canvas></div>
 <div class="order-3d-controls" aria-label="3D viewing controls" data-order-3d-controls hidden>
  <button type="button" data-order-3d-view="default">Reset view</button><button type="button" data-order-3d-view="outer">Outer</button><button type="button" data-order-3d-view="inner">Inner</button><button type="button" data-order-3d-view="top">Top</button><button type="button" data-order-3d-view="rear">Back</button><button type="button" data-order-3d-zoom="1.2" aria-label="Zoom out">−</button><button type="button" data-order-3d-zoom="0.8" aria-label="Zoom in">+</button>
 </div>
 <footer><span>The submitted image and design specifications remain available on the order.</span><button type="button" class="request-secondary" data-order-3d-retry hidden>Retry 3D view</button></footer>
</dialog>
<link rel="stylesheet" href="<?= request_escape(app_url('src/css/order-design-3d.css?v=2')) ?>">
<script type="module" src="<?= request_escape(app_url('src/js/studio/order-design-3d.js?v=1')) ?>"></script>
