<div class="order-filter-tabs" role="tablist" aria-label="Order filters">
    <button class="is-active" type="button" role="tab" aria-selected="true" data-order-filter="All">All orders <span><?= count($orders) ?></span></button>
    <button type="button" role="tab" aria-selected="false" data-order-filter="Active">In progress <span><?= (int) $activeOrderCount ?></span></button>
    <button type="button" role="tab" aria-selected="false" data-order-filter="Completed">Completed <span><?= (int) $completedOrderCount ?></span></button>
</div>
