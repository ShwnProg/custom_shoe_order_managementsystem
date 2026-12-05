<div class="template-grid template-collection-grid" data-template-grid>
    <?php
/**
 * View context supplied by the including page/controller.
 * @var array $templates
 */
 foreach ($templates as $template) { require __DIR__ . '/template-card.php'; } ?>
</div>
