-- Apply after 010. Keep IDs and SQL compatibility kinds; label_treatment now controls ink.
-- Historical saved configs, order configs and price/appearance snapshots are not updated.
START TRANSACTION;
UPDATE shoe_templates SET attachment_mapping_json=JSON_SET(attachment_mapping_json,'$.assetVersion','court-attachments-v2','$.path','assets/models/court-attachments-v2.json') WHERE id=101;
UPDATE template_components SET mapping_json=JSON_SET(mapping_json,'$.assetVersion','court-attachments-v2','$.mapping','assets/models/court-attachments-v2.json') WHERE template_id=101 AND id IN(1301,1302);
UPDATE template_components SET name='Charms',source_object='upper_details_laces_right',mapping_json=JSON_SET(mapping_json,'$.sourceComponentId',1208,'$.laceComponentId',1207) WHERE template_id=101 AND id=1302;
UPDATE customization_options SET properties=JSON_SET(properties,'$.assetVersion','court-attachments-v2') WHERE id IN(3100,3101,3102,3201,3202,3300,3301,3302,3303,3401,3402);
UPDATE customization_options SET name='VELTRA Icon' WHERE id=3101;
UPDATE customization_options SET name='VELTRA Full Logo' WHERE id=3102;
UPDATE customization_options SET name='Black',properties=JSON_SET(properties,'$.key','black','$.control','logoColor','$.transparent',true,'$.legacyLabelKey','white') WHERE id=3201;
UPDATE customization_options SET name='White',properties=JSON_SET(properties,'$.key','white','$.control','logoColor','$.transparent',true,'$.legacyLabelKey','black') WHERE id=3202;
UPDATE customization_options SET name='Lace Bar (lace-mounted)',properties=JSON_SET(properties,'$.attachmentType','lace') WHERE id=3302;
UPDATE customization_options SET properties=JSON_SET(properties,'$.attachmentType','eyelet') WHERE id IN(3301,3303);
UPDATE customization_options SET properties=JSON_SET(properties,'$.attachmentType','none') WHERE id=3300;
COMMIT;
