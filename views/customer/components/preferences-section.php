<?php
/**
 * View context supplied by the including page/controller.
 * @var array $profileData
 */

$preferenceRows = [
    ['name' => 'orderUpdates', 'label' => 'Order updates', 'description' => 'Production milestones, approvals, and delivery notices.', 'enabled' => $profileData['preferences']['orderUpdates']],
    ['name' => 'designReminders', 'label' => 'Design reminders', 'description' => 'Helpful reminders about unfinished and saved designs.', 'enabled' => $profileData['preferences']['designReminders']],
    ['name' => 'newReleases', 'label' => 'New releases', 'description' => 'New silhouettes, materials, and limited studio drops.', 'enabled' => $profileData['preferences']['newReleases']],
    ['name' => 'marketingEmails', 'label' => 'Studio notes', 'description' => 'Occasional inspiration and stories from the VELTRA studio.', 'enabled' => $profileData['preferences']['marketingEmails']],
];
?>
<section class="profile-card" id="preferences" data-profile-section>
    <header><div><p class="overline">COMMUNICATION PREFERENCES</p><h2>Choose what reaches you</h2><p>Important account and transactional messages will always be sent.</p></div></header>
    <div class="toggle-list"><?php foreach ($preferenceRows as $preference) { require __DIR__ . '/toggle-row.php'; } ?></div>
</section>
