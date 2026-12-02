<?php
/** Two active roles. Legacy restricted assignments never grant administrator access. */
final class AdminAccess
{
    public static function allowed(PDO $db,int $user): bool
    {
        $legacy=(bool)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='admin_staff_permissions'")->fetchColumn();
        $sql=$legacy?"SELECT 1 FROM users u LEFT JOIN admin_staff_permissions p ON p.user_id=u.user_id WHERE u.user_id=? AND u.role='admin' AND (p.role_key IS NULL OR p.role_key='full')":"SELECT 1 FROM users u WHERE u.user_id=? AND u.role='admin'";
        if(DeliveryWorkflow::installed($db))$sql.=' AND u.active=1';
        $q=$db->prepare($sql);$q->execute([$user]);return (bool)$q->fetchColumn();
    }
}
