-- Apply after 009. Sample charm prices cover the matching pair of accessories.
-- Reuse the catalog/compatibility/selection tables; retain all historic IDs and JSON snapshots.
DELIMITER $$
CREATE PROCEDURE veltra_expand_accessory_kinds()
BEGIN
 DECLARE fk_name VARCHAR(64); DECLARE fk_table VARCHAR(64);
 WHILE EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND (TABLE_NAME='template_component_options' AND REFERENCED_TABLE_NAME='customization_options' OR TABLE_NAME='saved_design_selections' AND REFERENCED_TABLE_NAME='template_component_options')) DO
  SELECT CONSTRAINT_NAME,TABLE_NAME INTO fk_name,fk_table FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND (TABLE_NAME='template_component_options' AND REFERENCED_TABLE_NAME='customization_options' OR TABLE_NAME='saved_design_selections' AND REFERENCED_TABLE_NAME='template_component_options') LIMIT 1;
  SET @expand_sql=CONCAT('ALTER TABLE ',fk_table,' DROP FOREIGN KEY ',fk_name); PREPARE stmt FROM @expand_sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
 END WHILE;
 ALTER TABLE customization_options MODIFY kind ENUM('color','finish','pattern','tongue_logo','label_treatment','charm_design','charm_finish') NOT NULL;
 ALTER TABLE template_component_options MODIFY kind ENUM('color','finish','pattern','tongue_logo','label_treatment','charm_design','charm_finish') NOT NULL;
 ALTER TABLE saved_design_selections MODIFY kind ENUM('color','finish','pattern','tongue_logo','label_treatment','charm_design','charm_finish') NOT NULL;
 ALTER TABLE template_component_options ADD CONSTRAINT fk_compatible_kind FOREIGN KEY(option_id,kind) REFERENCES customization_options(id,kind);
 ALTER TABLE saved_design_selections ADD CONSTRAINT fk_selection_kind FOREIGN KEY(template_id,component_id,component_option_id,kind) REFERENCES template_component_options(template_id,component_id,id,kind);
END$$
DELIMITER ;
CALL veltra_expand_accessory_kinds();
DROP PROCEDURE veltra_expand_accessory_kinds;
ALTER TABLE shoe_templates ADD attachment_mapping_json JSON NULL;
ALTER TABLE saved_designs ADD accessory_snapshot JSON NULL;
ALTER TABLE order_customizations ADD accessory_snapshot JSON NULL;
START TRANSACTION;
UPDATE shoe_templates SET attachment_mapping_json='{"assetVersion":"court-attachments-v1","path":"assets/models/court-attachments-v1.json","symbolGeometry":"assets/brand/veltra-symbol-contours.json","originalArtwork":"assets/brand/veltra-logo.png","configurationVersion":2}' WHERE id=101;
INSERT INTO template_components(id,template_id,name,mesh_name,material_slot,source_object,mapping_json,introduced_version) VALUES
(1301,101,'Tongue Branding','veltra_attachment_tongue',0,'vamp_tongue','{"attachment":true,"kind":"tongue","mapping":"assets/models/court-attachments-v1.json","sourceComponentId":1203,"assetVersion":"court-attachments-v1"}',2),
(1302,101,'Lace Charms','veltra_attachment_charm',0,'laces','{"attachment":true,"kind":"charm","mapping":"assets/models/court-attachments-v1.json","sourceComponentId":1207,"assetVersion":"court-attachments-v1"}',2);
INSERT INTO customization_options(id,kind,name,properties) VALUES
(3100,'tongue_logo','Original Tongue','{"key":"original","assetVersion":"court-attachments-v1","legacyDefault":true}'),
(3101,'tongue_logo','Icon','{"key":"icon","artwork":"assets/brand/veltra-symbol.png","assetVersion":"court-attachments-v1"}'),
(3102,'tongue_logo','Full Logo','{"key":"full","artwork":"assets/brand/veltra-logo.png","assetVersion":"court-attachments-v1"}'),
(3201,'label_treatment','White label / black artwork','{"key":"white","assetVersion":"court-attachments-v1"}'),
(3202,'label_treatment','Black label / white artwork','{"key":"black","assetVersion":"court-attachments-v1"}'),
(3300,'charm_design','No Charm','{"key":"none","assetVersion":"court-attachments-v1"}'),
(3301,'charm_design','VELTRA Icon','{"key":"icon","geometry":"assets/brand/veltra-symbol-contours.json","assetVersion":"court-attachments-v1","samplePrice":true,"priceUnit":"matching_pair"}'),
(3302,'charm_design','Lace Bar','{"key":"bar","assetVersion":"court-attachments-v1","samplePrice":true,"priceUnit":"matching_pair"}'),
(3303,'charm_design','Loop','{"key":"loop","assetVersion":"court-attachments-v1","samplePrice":true,"priceUnit":"matching_pair"}'),
(3401,'charm_finish','Brushed Silver','{"key":"silver","color":"#b9bdc1","metalness":0.85,"roughness":0.43,"assetVersion":"court-attachments-v1"}'),
(3402,'charm_finish','Matte Black','{"key":"black","color":"#222326","metalness":0.12,"roughness":0.78,"assetVersion":"court-attachments-v1"}');
INSERT INTO template_component_options(id,template_id,component_id,option_id,kind,surcharge,introduced_version) VALUES
(3100,101,1301,3100,'tongue_logo',0,2),
(3101,101,1301,3101,'tongue_logo',0,2),
(3102,101,1301,3102,'tongue_logo',0,2),
(3201,101,1301,3201,'label_treatment',0,2),
(3202,101,1301,3202,'label_treatment',0,2),
(3300,101,1302,3300,'charm_design',0,2),
(3301,101,1302,3301,'charm_design',250,2),
(3302,101,1302,3302,'charm_design',200,2),
(3303,101,1302,3303,'charm_design',150,2),
(3401,101,1302,3401,'charm_finish',0,2),
(3402,101,1302,3402,'charm_finish',0,2);
COMMIT;
