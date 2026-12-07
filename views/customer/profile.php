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
$additionalStyles = ['src/css/custom-request.css', 'src/css/profile.css?v=4'];
if(($currentUser['role']??'')==='staff'){require __DIR__.'/../staff/profile.php';exit;}
$profileAddresses = new CustomerAddress($conn);
$profileCanSaveAddress = $currentUser['role'] === 'customer' && $profileAddresses->installed();
$profileAddressRecord = $profileCanSaveAddress ? $profileAddresses->record((int)$currentUser['user_id']) : [];
$profileAddress = $profileAddressRecord['delivery_address'] ?? '';
$profileAddressPurpose = CustomerAddress::returnUrl($_GET['address_for'] ?? null) ? $_GET['address_for'] : '';
$addressRetry = $_SESSION['delivery_address_input'] ?? [];
unset($_SESSION['delivery_address_input']);
$savedAddressDetails = $profileAddressRecord['address_details'] ?? [];
if (!empty($savedAddressDetails['city_code'])) {
    $savedAddressDetails['area'] = PhilippineLocalities::city($savedAddressDetails['city_code'])[1] ?? '';
}
$profileAddressInput = ($addressRetry['user'] ?? null) === (int)$currentUser['user_id'] ? ($addressRetry['fields'] ?? []) : $savedAddressDetails;
if ($profileCanSaveAddress && $profileAddress === '' && preg_match('/^quote:([0-9]+)$/D', $profileAddressPurpose, $addressQuote)) {
    $profileQuote = (new CustomDesignRequests($conn))->find((int)$addressQuote[1], (int)$currentUser['user_id']);
    $profileQuoteDesign = json_decode($profileQuote['shoe_snapshot'] ?? 'null', true);
    $profileAddress = $profileQuoteDesign['request_details']['delivery_address'] ?? '';
}
$addressValue = static fn(string $field): string => request_escape($profileAddressInput[$field] ?? '');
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
                <?php if ($profileCanSaveAddress): ?>
                <section class="profile-card" id="delivery-address" data-profile-section>
                    <header><div><h2>Delivery address</h2><p>We’ll use this address for future checkouts.</p></div></header>
                    <form class="profile-form" method="post" action="<?= request_escape(app_url('controllers/account_process.php')) ?>" data-address-form data-localities-url="<?= request_escape(app_url('controllers/philippine_localities.php')) ?>">
                        <input type="hidden" name="action" value="delivery_address">
                        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                        <input type="hidden" name="address_for" value="<?= request_escape($profileAddressPurpose) ?>">
                        <?php if ($profileAddress !== '' && !$savedAddressDetails): ?>
                        <p class="profile-edit-notice"><span><strong>Previous address</strong><br><?= request_escape($profileAddress) ?></span></p>
                        <?php endif; ?>
                        <div class="profile-address-grid">
                            <div class="request-field"><label for="profile-delivery-country">Country</label><input id="profile-delivery-country" value="Philippines" readonly></div>
                            <div class="request-field">
                                <label for="profile-delivery-area">Province or area</label>
                                <select id="profile-delivery-area" name="area" data-address-area required>
                                    <option value="">Choose a province or area</option>
                                    <?php foreach (PhilippineLocalities::areas() as $area): ?>
                                        <option value="<?= request_escape($area) ?>" <?= ($profileAddressInput['area'] ?? '') === $area ? 'selected' : '' ?>><?= request_escape($area) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="request-field">
                                <label for="profile-delivery-city">City or municipality</label>
                                <select id="profile-delivery-city" name="city_code" data-address-city data-selected="<?= $addressValue('city_code') ?>" required disabled><option value="">Choose a province or area first</option></select>
                            </div>
                            <div class="request-field">
                                <label for="profile-delivery-barangay">Barangay</label>
                                <select id="profile-delivery-barangay" name="barangay_code" data-address-barangay data-selected="<?= $addressValue('barangay_code') ?>" required disabled><option value="">Choose a city or municipality first</option></select>
                            </div>
                        </div>
                        <div class="profile-address-feedback" data-address-feedback hidden>
                            <p role="status" data-address-status></p>
                            <button type="button" class="button" data-address-retry>Retry</button>
                        </div>
                        <noscript><p class="profile-edit-notice">Enable JavaScript to load cities, municipalities and barangays for your province or area.</p></noscript>
                        <div class="request-field"><label for="profile-delivery-address">Address details</label><textarea id="profile-delivery-address" name="address_line" autocomplete="street-address" rows="2" maxlength="240" placeholder="House or unit number, street, subdivision or purok" required><?= $addressValue('address_line') ?></textarea></div>
                        <div class="request-field"><label for="profile-delivery-landmark">Landmark <small>(optional)</small></label><input id="profile-delivery-landmark" name="landmark" maxlength="80" placeholder="e.g. Across from the barangay hall" value="<?= $addressValue('landmark') ?>"></div>
                        <div class="request-actions"><button class="request-primary" type="submit" data-address-save disabled><?= $profileAddressPurpose !== '' ? 'Save address and continue' : 'Save delivery address' ?></button></div>
                    </form>
                </section>
                <?php endif; ?>
                <?php require __DIR__ . '/components/security-section.php'; ?>


            </div>
        </div>
    </section>
</main>
<?php if ($profileCanSaveAddress): ?>
<script src="<?= request_escape(app_url('src/js/delivery-address.js?v=2')) ?>" defer></script>
<?php endif; ?>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
