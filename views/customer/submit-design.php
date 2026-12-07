<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/custom_requests.php';
require_once __DIR__ . '/components/page-header.php';
$currentUser = require_customer_user($conn);
$pending = $_SESSION['studio_submission'] ?? null;
$valid = is_array($pending) && $pending['expires'] >= time() && ($pending['owner'] === null || $pending['owner'] === (int)$currentUser['user_id']);
$error = null;
if ($valid) {
    $_SESSION['studio_submission']['owner'] = (int)$currentUser['user_id'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) throw new DomainException('This review expired. Refresh and try again.');
            $design = $pending['design'];
            $design['shoe'] = StudioCatalog::snapshot($design['shoe']['configuration'], $design['shoe']['quantity']) + ['request_details'=>$design['shoe']['request_details']];
            $draft=['key'=>bin2hex(random_bytes(16)),'quantities'=>[],'receipt'=>[],'designs'=>[$pending['key']=>$design]];
            $_SESSION['cart_checkout_draft']=StudioOrders::prepare($conn,(int)$currentUser['user_id'],$draft);
            unset($_SESSION['studio_submission'], $_SESSION['studio_login_return']);
            header('Location: ' . app_url('views/customer/checkout.php?cart=1'), true, 303); exit;
        } catch (DomainException $failure) { $error = $failure->getMessage(); }
        catch (Throwable $failure) { error_log('Studio confirmation: '.$failure->getMessage()); $error='Your request could not be saved. Please try again.'; }
    }
}
$activePage='templates'; $title='Review Design'; $additionalStyles=['src/css/custom-request.css']; ob_start();
?>
<main id="main-content" class="inner-page">
<?php render_customer_page_header('VELTRA / CUSTOMIZE','Review Design','Confirm your design before sending it to VELTRA.'); ?>
<div class="customer-container request-shell"><section class="request-panel">
<?php if (!$valid): ?><h2>Your review session has expired</h2><p>Your browser design draft is kept. Reopen it to submit again.</p><a class="request-primary" href="<?= request_escape(app_url('views/customer/templates.php')) ?>">Choose a template</a>
<?php else: $shoe=$pending['design']['shoe']; $details=$shoe['request_details']; ?>
<h2><?= request_escape($shoe['name']) ?></h2>
<img width="400" style="max-width:100%" alt="Your shoe design" src="<?= request_escape('data:'.$pending['design']['images']['reference']['mime'].';base64,'.base64_encode($pending['design']['images']['reference']['content'])) ?>">
<p><?= request_escape($shoe['template_name']) ?> · Size <?= (int)$shoe['eu_size'] ?> · <?= (int)$shoe['quantity'] ?> pair(s)</p>
<p>Design subtotal: <?= request_money($shoe['pricing']['lineCentavos']) ?>. Delivery is calculated at checkout.</p>
<p><?= request_escape($details['contact_name'].' · '.$details['contact_phone']) ?><br><?= !empty($details['delivery_address']) ? request_escape($details['delivery_address']) : 'Confirm your delivery address at checkout.' ?></p>
<?php if ($error): ?><p role="alert"><?= request_escape($error) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><button class="request-primary">Continue to checkout</button></form>
<?php endif; ?></section></div></main>
<?php $content=ob_get_clean(); require __DIR__.'/../layouts/customer.php'; ?>
