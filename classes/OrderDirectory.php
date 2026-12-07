<?php

final class OrderDirectory
{
    public static function source(PDO $db): string
    {
        $installed = $db->query("SELECT 1 FROM information_schema.VIEWS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_directory'")->fetchColumn();
        if ($installed) {
            return 'order_directory';
        }

        // Keep reporting available on older installations while the view migration is pending.
        return "(SELECT 'request' AS order_kind, r.id AS order_id, r.user_id, r.shoe_source,
            r.status, r.created_at, q.request_id IS NOT NULL AS has_quote,
            q.customization_centavos + q.shoe_centavos + q.delivery_centavos AS due_centavos,
            r.payment_verified AS legacy_verified
            FROM custom_design_requests r LEFT JOIN custom_request_quotes q ON q.request_id = r.id
            UNION ALL
            SELECT 'ready', o.id, o.user_id, NULL, o.status, o.created_at, FALSE,
                o.total_centavos, o.status = 'paid'
            FROM ready_pair_orders o)";
    }

    public const LABEL = "CASE WHEN o.order_kind = 'ready' THEN 'Ready-to-wear'
        WHEN o.shoe_source = 'studio' THEN '3D design' ELSE 'Customization request' END";
}
