-- Restricted legacy staff become Customers, never full Admins.
-- Keep permission rows and assignment references as historical records only.
START TRANSACTION;

INSERT INTO admin_audit(actor_id,order_kind,order_id,action,before_data,after_data)
SELECT NULL,'account',u.user_id,'Legacy staff access changed to Customer',
       JSON_OBJECT('role',u.role,'legacy_access',p.role_key),JSON_OBJECT('role','customer')
FROM users u JOIN admin_staff_permissions p ON p.user_id=u.user_id
WHERE u.role='admin' AND p.role_key<>'full';

UPDATE users u JOIN admin_staff_permissions p ON p.user_id=u.user_id
SET u.role='customer',u.session_version=u.session_version+1
WHERE u.role='admin' AND p.role_key<>'full';

COMMIT;
