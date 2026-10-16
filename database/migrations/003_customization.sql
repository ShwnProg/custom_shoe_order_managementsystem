-- SOLEFORM customization extension for MySQL 8. No duplicate users/products/cart/orders tables.
-- Apply after existing users table. Does not alter existing ready-pair catalog rows.
CREATE TABLE shoe_templates (
 id INT UNSIGNED PRIMARY KEY, product_id BIGINT UNSIGNED NULL,
 slug VARCHAR(140) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL,
 base_price DECIMAL(10,2) NOT NULL, model_path VARCHAR(255) NOT NULL,
 preview_path VARCHAR(255) NOT NULL, configuration_version INT UNSIGNED NOT NULL,
 max_quantity SMALLINT UNSIGNED NOT NULL DEFAULT 5, enabled BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CHECK(base_price >= 0)
) ENGINE=InnoDB;
CREATE TABLE template_components (
 id INT UNSIGNED PRIMARY KEY, template_id INT UNSIGNED NOT NULL,
 name VARCHAR(100) NOT NULL, mesh_name VARCHAR(160) NOT NULL, material_slot SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 source_object VARCHAR(180) NOT NULL, mapping_json JSON NOT NULL,
 UNIQUE KEY component_template(template_id,id), UNIQUE KEY mesh_slot(template_id,mesh_name,material_slot),
 FOREIGN KEY(template_id) REFERENCES shoe_templates(id)
) ENGINE=InnoDB;
CREATE TABLE customization_options (
 id INT UNSIGNED PRIMARY KEY, kind ENUM('color','finish') NOT NULL,
 name VARCHAR(100) NOT NULL, swatch_hex CHAR(7) NULL, properties JSON NOT NULL,
 enabled BOOLEAN NOT NULL DEFAULT TRUE, UNIQUE KEY option_kind(id,kind)
) ENGINE=InnoDB;
CREATE TABLE template_component_options (
 id INT UNSIGNED PRIMARY KEY, template_id INT UNSIGNED NOT NULL, component_id INT UNSIGNED NOT NULL,
 option_id INT UNSIGNED NOT NULL, kind ENUM('color','finish') NOT NULL,
 surcharge DECIMAL(10,2) NOT NULL DEFAULT 0, enabled BOOLEAN NOT NULL DEFAULT TRUE,
 UNIQUE KEY compatible_option(template_id,component_id,option_id),
 UNIQUE KEY selection_compatibility(template_id,component_id,id,kind),
 FOREIGN KEY(template_id,component_id) REFERENCES template_components(template_id,id),
 FOREIGN KEY(option_id,kind) REFERENCES customization_options(id,kind), CHECK(surcharge>=0)
) ENGINE=InnoDB;
CREATE TABLE template_sizes (
 template_id INT UNSIGNED NOT NULL, size_value SMALLINT UNSIGNED NOT NULL,
 sample_foot_cm DECIMAL(4,1) NULL, enabled BOOLEAN NOT NULL DEFAULT TRUE,
 PRIMARY KEY(template_id,size_value), FOREIGN KEY(template_id) REFERENCES shoe_templates(id)
) ENGINE=InnoDB;
CREATE TABLE saved_designs (
 id CHAR(36) PRIMARY KEY, template_id INT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(80) NOT NULL, configuration_version INT UNSIGNED NOT NULL,
 size_value SMALLINT UNSIGNED NULL, quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 configuration_json JSON NOT NULL, preview_path VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY design_template(id,template_id), KEY owner_updated(user_id,updated_at),
 FOREIGN KEY(template_id) REFERENCES shoe_templates(id),
 FOREIGN KEY(template_id,size_value) REFERENCES template_sizes(template_id,size_value), CHECK(quantity>=1)
) ENGINE=InnoDB;
CREATE TABLE saved_design_selections (
 saved_design_id CHAR(36) NOT NULL, template_id INT UNSIGNED NOT NULL,
 component_id INT UNSIGNED NOT NULL, kind ENUM('color','finish') NOT NULL, component_option_id INT UNSIGNED NOT NULL,
 PRIMARY KEY(saved_design_id,component_id,kind),
 FOREIGN KEY(saved_design_id,template_id) REFERENCES saved_designs(id,template_id) ON DELETE CASCADE,
 FOREIGN KEY(template_id,component_id,component_option_id,kind) REFERENCES template_component_options(template_id,component_id,id,kind)
) ENGINE=InnoDB;
CREATE TABLE order_customizations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NULL,
 order_item_key VARCHAR(100) NOT NULL, saved_design_id CHAR(36) NULL, template_id INT UNSIGNED NOT NULL,
 configuration_version INT UNSIGNED NOT NULL, configuration_snapshot JSON NOT NULL,
 selection_labels_snapshot JSON NOT NULL, pricing_snapshot JSON NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL, quantity SMALLINT UNSIGNED NOT NULL,
 line_total DECIMAL(12,2) NOT NULL, preview_path VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY order_item(order_id,order_item_key), FOREIGN KEY(saved_design_id) REFERENCES saved_designs(id) ON DELETE SET NULL,
 FOREIGN KEY(template_id) REFERENCES shoe_templates(id), CHECK(unit_price>=0), CHECK(quantity>=1), CHECK(line_total>=0)
) ENGINE=InnoDB;
-- Bind to real existing parent PK types, including signedness, without guessing or duplicating them.
DELIMITER $$
CREATE PROCEDURE soleform_bind_parent(IN child_table_name VARCHAR(64), IN child_column_name VARCHAR(64), IN parent_table_name VARCHAR(64), IN parent_column_name VARCHAR(64), IN constraint_name VARCHAR(64), IN required_parent BOOLEAN)
BEGIN
 DECLARE parent_type VARCHAR(100); DECLARE nullable_suffix VARCHAR(12);
 SELECT COLUMN_TYPE INTO parent_type FROM INFORMATION_SCHEMA.COLUMNS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=parent_table_name AND COLUMN_NAME=parent_column_name LIMIT 1;
 IF parent_type IS NULL THEN
  IF required_parent THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Required users.user_id is missing. Apply the application user schema first.'; END IF;
 ELSE
  SET nullable_suffix=IF(child_table_name='saved_designs',' NOT NULL',' NULL');
  SET @bind_sql=CONCAT('ALTER TABLE ',child_table_name,' MODIFY ',child_column_name,' ',parent_type,nullable_suffix);
  PREPARE bind_stmt FROM @bind_sql; EXECUTE bind_stmt; DEALLOCATE PREPARE bind_stmt;
  SET @bind_sql=CONCAT('ALTER TABLE ',child_table_name,' ADD CONSTRAINT ',constraint_name,' FOREIGN KEY (',child_column_name,') REFERENCES ',parent_table_name,'(',parent_column_name,')');
  PREPARE bind_stmt FROM @bind_sql; EXECUTE bind_stmt; DEALLOCATE PREPARE bind_stmt;
 END IF;
END$$
DELIMITER ;
CALL soleform_bind_parent('saved_designs','user_id','users','user_id','fk_design_owner',TRUE);
CALL soleform_bind_parent('shoe_templates','product_id','products','id','fk_template_product',FALSE);
-- This repo has no order DDL. Bind an existing orders PK if present; otherwise add this FK with that future schema.
SET @order_pk=(SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_KEY='PRI' AND COLUMN_NAME IN ('order_id','id') LIMIT 1);
SET @order_pk=COALESCE(@order_pk,'order_id');
CALL soleform_bind_parent('order_customizations','order_id','orders',@order_pk,'fk_customization_order',FALSE);
DROP PROCEDURE soleform_bind_parent;

START TRANSACTION;
INSERT INTO shoe_templates(id,slug,name,base_price,model_path,preview_path,configuration_version) VALUES(101,'white-court','VELTRA Court',2400.00,'assets/models/white-court-v1.glb','assets/models/white-court-preview.png',1);
INSERT INTO template_components VALUES(1101,101,'Main body','right_shoe',0,'right_shoe','{"id":1101,"label":"Main body","sourceObject":"right_shoe","mesh":"right_shoe"}');
INSERT INTO template_components VALUES(1102,101,'Footbed & base','right_shoe_insole',0,'right_shoe_insole','{"id":1102,"label":"Footbed & base","sourceObject":"right_shoe_insole","mesh":"right_shoe_insole"}');
INSERT INTO template_components VALUES(1103,101,'Overlays & laces','upper_details_laces_right',0,'upper/details/laces combined','{"id":1103,"label":"Overlays & laces (linked)","sourceObject":"upper/details/laces combined","preparation":"Kept vertices with world X <= 0; source contains disconnected left/right detail geometry.","mesh":"upper_details_laces_right"}');
INSERT INTO customization_options VALUES(2101,'color','Cloud White','#ffffff','{"hex":"#ffffff"}',1);
INSERT INTO customization_options VALUES(2102,'color','Ink Black','#292a2b','{"hex":"#292a2b"}',1);
INSERT INTO customization_options VALUES(2103,'color','Warm Stone','#ad9c85','{"hex":"#ad9c85"}',1);
INSERT INTO customization_options VALUES(2104,'color','Forest','#435b4d','{"hex":"#435b4d"}',1);
INSERT INTO customization_options VALUES(2105,'color','Deep Navy','#34465f','{"hex":"#34465f"}',1);
INSERT INTO customization_options VALUES(2201,'finish','Original textured finish',NULL,'{"mode":"original"}',1);
INSERT INTO customization_options VALUES(2202,'finish','Matte finish',NULL,'{"mode":"matte"}',1);
INSERT INTO template_sizes VALUES(101,36,23.0,1);
INSERT INTO template_sizes VALUES(101,37,23.6,1);
INSERT INTO template_sizes VALUES(101,38,24.3,1);
INSERT INTO template_sizes VALUES(101,39,24.9,1);
INSERT INTO template_sizes VALUES(101,40,25.6,1);
INSERT INTO template_sizes VALUES(101,41,26.3,1);
INSERT INTO template_sizes VALUES(101,42,26.9,1);
INSERT INTO template_sizes VALUES(101,43,27.6,1);
INSERT INTO template_sizes VALUES(101,44,28.2,1);
INSERT INTO template_sizes VALUES(101,45,28.9,0);
INSERT INTO template_component_options VALUES(1101101,101,1101,2101,'color',0.00,1);
INSERT INTO template_component_options VALUES(1101102,101,1101,2102,'color',0.00,1);
INSERT INTO template_component_options VALUES(1101103,101,1101,2103,'color',0.00,1);
INSERT INTO template_component_options VALUES(1101104,101,1101,2104,'color',0.00,1);
INSERT INTO template_component_options VALUES(1101105,101,1101,2105,'color',0.00,1);
INSERT INTO template_component_options VALUES(1101201,101,1101,2201,'finish',0.00,1);
INSERT INTO template_component_options VALUES(1101202,101,1101,2202,'finish',500.00,1);
INSERT INTO template_component_options VALUES(1102101,101,1102,2101,'color',0.00,1);
INSERT INTO template_component_options VALUES(1102102,101,1102,2102,'color',0.00,1);
INSERT INTO template_component_options VALUES(1102103,101,1102,2103,'color',0.00,1);
INSERT INTO template_component_options VALUES(1102104,101,1102,2104,'color',0.00,1);
INSERT INTO template_component_options VALUES(1102105,101,1102,2105,'color',0.00,1);
INSERT INTO template_component_options VALUES(1102201,101,1102,2201,'finish',0.00,1);
INSERT INTO template_component_options VALUES(1103101,101,1103,2101,'color',0.00,1);
INSERT INTO template_component_options VALUES(1103102,101,1103,2102,'color',0.00,1);
INSERT INTO template_component_options VALUES(1103103,101,1103,2103,'color',0.00,1);
INSERT INTO template_component_options VALUES(1103104,101,1103,2104,'color',0.00,1);
INSERT INTO template_component_options VALUES(1103105,101,1103,2105,'color',0.00,1);
INSERT INTO template_component_options VALUES(1103201,101,1103,2201,'finish',0.00,1);
COMMIT;
-- No fake user, cart, saved-design, or order records are inserted.
-- The PHP service must create immutable order snapshots in the same transaction as the real order.
