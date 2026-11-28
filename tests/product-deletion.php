<?php
// Transactional integration check: all fixture changes are rolled back.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../autoload.php';
function verify_product_delete(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$conn->beginTransaction();
try {
    $admin = 0;
    foreach ($conn->query("SELECT user_id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN) as $candidate) {
        if (!AdminOperations::enabled($conn) || (new AdminOperations($conn))->can((int)$candidate, 'inventory')) { $admin = (int)$candidate; break; }
    }
    verify_product_delete($admin > 0, 'No inventory administrator available for the check.');
    $id = random_int(2000000000, 2100000000);
    $conn->prepare("INSERT INTO products(id,slug,name,category,description,base_price,is_active) VALUES(?,?,'Deletion check','Low Top','Temporary integration fixture',100,1)")->execute([$id, 'deletion-check-' . $id]);
    $catalog = new Catalog($conn);
    verify_product_delete(count($catalog->products(true, $id)) === 1, 'Fixture is missing.');
    try { $catalog->delete($id, 0); throw new RuntimeException('Unauthorized deletion was allowed.'); }
    catch (DomainException $expected) {}
    verify_product_delete(count($catalog->products(true, $id)) === 1, 'Unauthorized action changed the product.');
    $catalog->delete($id, $admin);
    verify_product_delete($catalog->products(true, $id) === [], 'Deleted product remains in the catalog.');
    $record = $conn->query('SELECT is_active, deleted_at FROM products WHERE id=' . $id)->fetch(PDO::FETCH_ASSOC);
    verify_product_delete($record && (int)$record['is_active'] === 0 && $record['deleted_at'] !== null, 'Historical product record was not preserved.');
    $catalog->delete($id, $admin);
    if (AdminOperations::enabled($conn)) {
        verify_product_delete((int)$conn->query("SELECT COUNT(*) FROM admin_audit WHERE order_kind='product' AND order_id=" . $id)->fetchColumn() === 1, 'Repeated deletion duplicated the audit event.');
    }
    echo "PASS: catalog removal, authorization, retained history and repeated deletion.\n";
} finally {
    $conn->rollBack();
}
