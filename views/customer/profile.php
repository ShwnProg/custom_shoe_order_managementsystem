<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/form-field.php';
require_once __DIR__ . '/components/page-header.php';
$currentUser = require_authenticated_user($conn);
$profileData = [
    'firstName' => $currentUser['firstname'],
    'lastName' => $currentUser['lastname'],
    'fullName' => trim($currentUser['firstname'] . ' ' . $currentUser['lastname']),
    'initials' => strtoupper(substr($currentUser['firstname'], 0, 1) . substr($currentUser['lastname'], 0, 1)),
    'email' => $currentUser['email'],
    'phone' => $currentUser['contact'] ?: '',
    'preferences' => [
        'orderUpdates' => true,
        'designReminders' => true,
        'newReleases' => false,
        'marketingEmails' => false,
    ],
    'delivery' => [
        'addressLine' => '',
        'city' => '',
        'province' => '',
        'postalCode' => '',
    ],
];
$activePage = 'profile';
$title = 'Profile Settings';
ob_start();
?>
<main id="main-content" class="inner-page profile-page">
    <?php render_customer_page_header(
        'SOLEFORM / PROFILE',
        'Profile',
        'Manage your personal details, account security, and delivery information.'
    ); ?>
    <section class="profile-content">
        <div class="customer-container profile-shell">
            <aside class="profile-rail">
                <?php require __DIR__ . '/components/profile-summary-card.php'; ?>
                <?php require __DIR__ . '/components/profile-section-nav.php'; ?>
            </aside>
            <div class="profile-sections">
                <?php require __DIR__ . '/components/personal-info-section.php'; ?>
                <?php require __DIR__ . '/components/security-section.php'; ?>
                <?php require __DIR__ . '/components/preferences-section.php'; ?>
                <?php require __DIR__ . '/components/delivery-details-section.php'; ?>
            </div>
        </div>
    </section>
</main>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
