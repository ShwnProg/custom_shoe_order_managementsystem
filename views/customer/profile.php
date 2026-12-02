<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/form-field.php';
require_once __DIR__ . '/../../config/custom_requests.php';
require_once __DIR__ . '/components/page-header.php';
$currentUser = require_authenticated_user($conn);
$profileData = [
    'firstName' => $currentUser['firstname'],
    'lastName' => $currentUser['lastname'],
    'fullName' => trim($currentUser['firstname'] . ' ' . $currentUser['lastname']),
    'initials' => strtoupper(substr($currentUser['firstname'], 0, 1) . substr($currentUser['lastname'], 0, 1)),
    'email' => $currentUser['email'],
    'phone' => $currentUser['contact'] ?: '',

];
$profileInput = $_SESSION['profile_input'] ?? []; unset($_SESSION['profile_input']);
foreach (['firstName','lastName','phone'] as $field) if (is_string($profileInput[$field] ?? null)) $profileData[$field] = $profileInput[$field];
$flash = request_take_flash();
$passwordQuery = $conn->prepare('SELECT password FROM users WHERE user_id=?'); $passwordQuery->execute([$currentUser['user_id']]);
$hasLocalPassword = is_string($storedPassword = $passwordQuery->fetchColumn()) && $storedPassword !== '';
$activePage = 'profile';
$title = 'Profile Settings';
$additionalStyles = ['src/css/custom-request.css', 'src/css/profile.css?v=2'];
if(($currentUser['role']??'')==='staff'){require __DIR__.'/../staff/profile.php';exit;}
ob_start();
?>
<main id="main-content" class="inner-page profile-page">
    <?php render_customer_page_header(
        'VELTRA / PROFILE',
        'Profile',
        'Manage your personal details and account password.'
    ); ?>
    <section class="profile-content">
        <?php if ($flash): ?><p class="customer-container request-notice" role="<?= $flash['error'] ? 'alert' : 'status' ?>"><?= request_escape($flash['message']) ?></p><?php endif; ?>
        <div class="customer-container profile-shell">
            <aside class="profile-rail">
                <?php require __DIR__ . '/components/profile-summary-card.php'; ?>
                <?php require __DIR__ . '/components/profile-section-nav.php'; ?>
            </aside>
            <div class="profile-sections">
                <?php require __DIR__ . '/components/personal-info-section.php'; ?>
                <?php require __DIR__ . '/components/security-section.php'; ?>


            </div>
        </div>
    </section>
</main>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
