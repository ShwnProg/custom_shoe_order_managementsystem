<?php
/** Catalog operations do not grant financial, account or order-assignment access. */
final class CatalogAccess
{
    public static function allowed(PDO $db,int $actor): bool
    {
        return AdminAccess::allowed($db,$actor)||DeliveryWorkflow::staff($db,$actor);
    }
}
