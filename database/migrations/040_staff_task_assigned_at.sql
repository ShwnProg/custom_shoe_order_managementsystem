-- Track when an order task is assigned (or reassigned) to a Staff member.
ALTER TABLE admin_order_work ADD COLUMN assigned_at DATETIME NULL AFTER assignee;

UPDATE admin_order_work w
SET w.assigned_at = COALESCE(
    (
        SELECT MAX(a.created_at)
        FROM admin_audit a
        WHERE a.order_kind = w.order_kind
          AND a.order_id = w.order_id
          AND a.action IN ('Order confirmed and assigned', 'reassign')
          AND a.after_data IS NOT NULL
          AND JSON_UNQUOTE(JSON_EXTRACT(a.after_data, '$.assignee')) = CAST(w.assignee AS CHAR)
    ),
    (
        SELECT MAX(n.created_at)
        FROM admin_notifications n
        WHERE n.order_kind = w.order_kind
          AND n.order_id = w.order_id
          AND n.user_id = w.assignee
          AND n.message = 'Order assigned to you'
    ),
    w.confirmed_at
)
WHERE w.assignee IS NOT NULL AND w.assigned_at IS NULL;
