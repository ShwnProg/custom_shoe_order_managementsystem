<section class="admin-notification-center" aria-label="All notifications">
    <div class="notification-panel" role="region" aria-labelledby="admin-notification-center-title">
        <?php $notificationEmbeddedPage=true;$notificationAudience='admin'; $notificationLimit=100; $notificationHeadingId='admin-notification-center-title'; require __DIR__.'/../../customer/components/operation-notifications.php';unset($notificationEmbeddedPage); ?>
    </div>
</section>
