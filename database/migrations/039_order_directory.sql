CREATE OR REPLACE SQL SECURITY INVOKER VIEW order_directory AS
SELECT
    'request' AS order_kind, r.id AS order_id, r.user_id, r.shoe_source,
    r.status, r.created_at, q.request_id IS NOT NULL AS has_quote,
    q.customization_centavos + q.shoe_centavos + q.delivery_centavos AS due_centavos,
    r.payment_verified AS legacy_verified
FROM custom_design_requests r
LEFT JOIN custom_request_quotes q ON q.request_id = r.id
UNION ALL
SELECT
    'ready', o.id, o.user_id, NULL, o.status, o.created_at, FALSE,
    o.total_centavos, o.status = 'paid'
FROM ready_pair_orders o;
