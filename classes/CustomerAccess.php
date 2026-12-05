<?php
/** Order creation also checks the account role, independently of page routing. */
final class CustomerAccess
{
    public static function requireOwner(PDO $db, int $owner): void
    {
        $sql="SELECT 1 FROM users WHERE user_id=? AND role='customer'";
        if (DeliveryWorkflow::installed($db)) $sql.=' AND active=1';
        $q=$db->prepare($sql);$q->execute([$owner]);
        if (!$q->fetchColumn()) throw new DomainException('An active Customer account is required to place an order.');
    }
}
