-- SOLEFORM ready-pair prototype. Import into a NEW empty MySQL 8 database.
-- This is a proposed catalog schema, not a migration of existing application tables.
CREATE TABLE products (
 id INT UNSIGNED PRIMARY KEY,
 slug VARCHAR(140) NOT NULL UNIQUE,
 name VARCHAR(120) NOT NULL,
 category VARCHAR(40) NOT NULL,
 description TEXT NOT NULL,
 base_price DECIMAL(10,2) NOT NULL,
 CHECK (base_price >= 0)
) ENGINE=InnoDB;
CREATE TABLE product_colors (
 id INT UNSIGNED PRIMARY KEY,
 product_id INT UNSIGNED NOT NULL,
 name VARCHAR(80) NOT NULL,
 swatch_hex CHAR(7) NOT NULL,
 UNIQUE KEY color_product (product_id,id),
 UNIQUE KEY color_name (product_id,name),
 FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;
CREATE TABLE sizes (
 id INT UNSIGNED PRIMARY KEY,
 eu_size SMALLINT UNSIGNED NOT NULL UNIQUE,
 sample_foot_cm DECIMAL(4,1) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE product_variants (
 id INT UNSIGNED PRIMARY KEY,
 product_id INT UNSIGNED NOT NULL,
 color_id INT UNSIGNED NOT NULL,
 size_id INT UNSIGNED NOT NULL,
 sku VARCHAR(80) NOT NULL UNIQUE,
 price DECIMAL(10,2) NOT NULL,
 stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
 UNIQUE KEY product_color_size (product_id,color_id,size_id),
 FOREIGN KEY (product_id) REFERENCES products(id),
 FOREIGN KEY (product_id,color_id) REFERENCES product_colors(product_id,id),
 FOREIGN KEY (size_id) REFERENCES sizes(id),
 CHECK (price >= 0)
) ENGINE=InnoDB;
CREATE TABLE product_images (
 id INT UNSIGNED PRIMARY KEY,
 product_id INT UNSIGNED NOT NULL,
 color_id INT UNSIGNED NOT NULL,
 image_url VARCHAR(255) NOT NULL,
 label VARCHAR(100) NOT NULL,
 view_key VARCHAR(20) NOT NULL,
 photography_available BOOLEAN NOT NULL DEFAULT FALSE,
 sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 sprite_column TINYINT UNSIGNED NULL,
 sprite_row TINYINT UNSIGNED NULL,
 is_sample BOOLEAN NOT NULL DEFAULT FALSE,
 FOREIGN KEY (product_id) REFERENCES products(id),
 FOREIGN KEY (product_id,color_id) REFERENCES product_colors(product_id,id)
) ENGINE=InnoDB;

START TRANSACTION;
INSERT INTO sizes VALUES (36,36,23.0);
INSERT INTO sizes VALUES (37,37,23.6);
INSERT INTO sizes VALUES (38,38,24.3);
INSERT INTO sizes VALUES (39,39,24.9);
INSERT INTO sizes VALUES (40,40,25.6);
INSERT INTO sizes VALUES (41,41,26.3);
INSERT INTO sizes VALUES (42,42,26.9);
INSERT INTO sizes VALUES (43,43,27.6);
INSERT INTO sizes VALUES (44,44,28.2);
INSERT INTO sizes VALUES (45,45,28.9);
INSERT INTO products VALUES (1,'form-one-low','Form One Low','Low Top','An easy silhouette, a grounded sole, and neutral tones that go with your everyday. Form One Low keeps things simple, down to the last stitch.',8200.00);
INSERT INTO product_colors VALUES (11,1,'Ivory / Stone','#dfd8c9');
INSERT INTO product_colors VALUES (12,1,'Black / White','#272726');
INSERT INTO product_colors VALUES (13,1,'Sand / Brown','#b79773');
INSERT INTO product_variants VALUES (10036,1,11,36,'SF-1-1-36',8200.00,3);
INSERT INTO product_variants VALUES (10037,1,11,37,'SF-1-1-37',8200.00,4);
INSERT INTO product_variants VALUES (10038,1,11,38,'SF-1-1-38',8200.00,5);
INSERT INTO product_variants VALUES (10039,1,11,39,'SF-1-1-39',8200.00,0);
INSERT INTO product_variants VALUES (10040,1,11,40,'SF-1-1-40',8200.00,7);
INSERT INTO product_variants VALUES (10041,1,11,41,'SF-1-1-41',8200.00,8);
INSERT INTO product_variants VALUES (10042,1,11,42,'SF-1-1-42',8200.00,3);
INSERT INTO product_variants VALUES (10043,1,11,43,'SF-1-1-43',8200.00,4);
INSERT INTO product_variants VALUES (10044,1,11,44,'SF-1-1-44',8200.00,0);
INSERT INTO product_variants VALUES (10045,1,11,45,'SF-1-1-45',8200.00,6);
INSERT INTO product_variants VALUES (10136,1,12,36,'SF-1-2-36',8200.00,4);
INSERT INTO product_variants VALUES (10137,1,12,37,'SF-1-2-37',8200.00,5);
INSERT INTO product_variants VALUES (10138,1,12,38,'SF-1-2-38',8200.00,0);
INSERT INTO product_variants VALUES (10139,1,12,39,'SF-1-2-39',8200.00,7);
INSERT INTO product_variants VALUES (10140,1,12,40,'SF-1-2-40',8200.00,8);
INSERT INTO product_variants VALUES (10141,1,12,41,'SF-1-2-41',8200.00,3);
INSERT INTO product_variants VALUES (10142,1,12,42,'SF-1-2-42',8200.00,4);
INSERT INTO product_variants VALUES (10143,1,12,43,'SF-1-2-43',8200.00,0);
INSERT INTO product_variants VALUES (10144,1,12,44,'SF-1-2-44',8200.00,6);
INSERT INTO product_variants VALUES (10145,1,12,45,'SF-1-2-45',8200.00,7);
INSERT INTO product_variants VALUES (10236,1,13,36,'SF-1-3-36',8200.00,5);
INSERT INTO product_variants VALUES (10237,1,13,37,'SF-1-3-37',8200.00,0);
INSERT INTO product_variants VALUES (10238,1,13,38,'SF-1-3-38',8200.00,7);
INSERT INTO product_variants VALUES (10239,1,13,39,'SF-1-3-39',8200.00,8);
INSERT INTO product_variants VALUES (10240,1,13,40,'SF-1-3-40',8200.00,3);
INSERT INTO product_variants VALUES (10241,1,13,41,'SF-1-3-41',8200.00,4);
INSERT INTO product_variants VALUES (10242,1,13,42,'SF-1-3-42',8200.00,0);
INSERT INTO product_variants VALUES (10243,1,13,43,'SF-1-3-43',8200.00,6);
INSERT INTO product_variants VALUES (10244,1,13,44,'SF-1-3-44',8200.00,7);
INSERT INTO product_variants VALUES (10245,1,13,45,'SF-1-3-45',8200.00,8);
INSERT INTO products VALUES (2,'studio-high','Studio High','High Top','A higher profile with a clean finish. An understated pair for days that move from the studio to the street.',9800.00);
INSERT INTO product_colors VALUES (21,2,'Ivory / Stone','#dfd8c9');
INSERT INTO product_colors VALUES (22,2,'Black / White','#272726');
INSERT INTO product_colors VALUES (23,2,'Sand / Brown','#b79773');
INSERT INTO product_variants VALUES (20036,2,21,36,'SF-2-1-36',9800.00,3);
INSERT INTO product_variants VALUES (20037,2,21,37,'SF-2-1-37',9800.00,4);
INSERT INTO product_variants VALUES (20038,2,21,38,'SF-2-1-38',9800.00,0);
INSERT INTO product_variants VALUES (20039,2,21,39,'SF-2-1-39',9800.00,6);
INSERT INTO product_variants VALUES (20040,2,21,40,'SF-2-1-40',9800.00,7);
INSERT INTO product_variants VALUES (20041,2,21,41,'SF-2-1-41',9800.00,8);
INSERT INTO product_variants VALUES (20042,2,21,42,'SF-2-1-42',9800.00,3);
INSERT INTO product_variants VALUES (20043,2,21,43,'SF-2-1-43',9800.00,0);
INSERT INTO product_variants VALUES (20044,2,21,44,'SF-2-1-44',9800.00,5);
INSERT INTO product_variants VALUES (20045,2,21,45,'SF-2-1-45',9800.00,6);
INSERT INTO product_variants VALUES (20136,2,22,36,'SF-2-2-36',9800.00,4);
INSERT INTO product_variants VALUES (20137,2,22,37,'SF-2-2-37',9800.00,0);
INSERT INTO product_variants VALUES (20138,2,22,38,'SF-2-2-38',9800.00,6);
INSERT INTO product_variants VALUES (20139,2,22,39,'SF-2-2-39',9800.00,7);
INSERT INTO product_variants VALUES (20140,2,22,40,'SF-2-2-40',9800.00,8);
INSERT INTO product_variants VALUES (20141,2,22,41,'SF-2-2-41',9800.00,3);
INSERT INTO product_variants VALUES (20142,2,22,42,'SF-2-2-42',9800.00,0);
INSERT INTO product_variants VALUES (20143,2,22,43,'SF-2-2-43',9800.00,5);
INSERT INTO product_variants VALUES (20144,2,22,44,'SF-2-2-44',9800.00,6);
INSERT INTO product_variants VALUES (20145,2,22,45,'SF-2-2-45',9800.00,7);
INSERT INTO product_variants VALUES (20236,2,23,36,'SF-2-3-36',9800.00,0);
INSERT INTO product_variants VALUES (20237,2,23,37,'SF-2-3-37',9800.00,6);
INSERT INTO product_variants VALUES (20238,2,23,38,'SF-2-3-38',9800.00,7);
INSERT INTO product_variants VALUES (20239,2,23,39,'SF-2-3-39',9800.00,8);
INSERT INTO product_variants VALUES (20240,2,23,40,'SF-2-3-40',9800.00,3);
INSERT INTO product_variants VALUES (20241,2,23,41,'SF-2-3-41',9800.00,0);
INSERT INTO product_variants VALUES (20242,2,23,42,'SF-2-3-42',9800.00,5);
INSERT INTO product_variants VALUES (20243,2,23,43,'SF-2-3-43',9800.00,6);
INSERT INTO product_variants VALUES (20244,2,23,44,'SF-2-3-44',9800.00,7);
INSERT INTO product_variants VALUES (20245,2,23,45,'SF-2-3-45',9800.00,8);
INSERT INTO products VALUES (3,'ease-slip','Ease Slip','Slip On','An easy-on silhouette with a quiet, minimal finish. Keep your daily rotation uncomplicated.',6700.00);
INSERT INTO product_colors VALUES (31,3,'Ivory / Stone','#dfd8c9');
INSERT INTO product_colors VALUES (32,3,'Black / White','#272726');
INSERT INTO product_colors VALUES (33,3,'Sand / Brown','#b79773');
INSERT INTO product_variants VALUES (30036,3,31,36,'SF-3-1-36',6700.00,2);
INSERT INTO product_variants VALUES (30037,3,31,37,'SF-3-1-37',6700.00,0);
INSERT INTO product_variants VALUES (30038,3,31,38,'SF-3-1-38',6700.00,2);
INSERT INTO product_variants VALUES (30039,3,31,39,'SF-3-1-39',6700.00,2);
INSERT INTO product_variants VALUES (30040,3,31,40,'SF-3-1-40',6700.00,2);
INSERT INTO product_variants VALUES (30041,3,31,41,'SF-3-1-41',6700.00,2);
INSERT INTO product_variants VALUES (30042,3,31,42,'SF-3-1-42',6700.00,0);
INSERT INTO product_variants VALUES (30043,3,31,43,'SF-3-1-43',6700.00,2);
INSERT INTO product_variants VALUES (30044,3,31,44,'SF-3-1-44',6700.00,2);
INSERT INTO product_variants VALUES (30045,3,31,45,'SF-3-1-45',6700.00,2);
INSERT INTO product_variants VALUES (30136,3,32,36,'SF-3-2-36',6700.00,0);
INSERT INTO product_variants VALUES (30137,3,32,37,'SF-3-2-37',6700.00,2);
INSERT INTO product_variants VALUES (30138,3,32,38,'SF-3-2-38',6700.00,2);
INSERT INTO product_variants VALUES (30139,3,32,39,'SF-3-2-39',6700.00,2);
INSERT INTO product_variants VALUES (30140,3,32,40,'SF-3-2-40',6700.00,2);
INSERT INTO product_variants VALUES (30141,3,32,41,'SF-3-2-41',6700.00,0);
INSERT INTO product_variants VALUES (30142,3,32,42,'SF-3-2-42',6700.00,2);
INSERT INTO product_variants VALUES (30143,3,32,43,'SF-3-2-43',6700.00,2);
INSERT INTO product_variants VALUES (30144,3,32,44,'SF-3-2-44',6700.00,2);
INSERT INTO product_variants VALUES (30145,3,32,45,'SF-3-2-45',6700.00,2);
INSERT INTO product_variants VALUES (30236,3,33,36,'SF-3-3-36',6700.00,2);
INSERT INTO product_variants VALUES (30237,3,33,37,'SF-3-3-37',6700.00,2);
INSERT INTO product_variants VALUES (30238,3,33,38,'SF-3-3-38',6700.00,2);
INSERT INTO product_variants VALUES (30239,3,33,39,'SF-3-3-39',6700.00,2);
INSERT INTO product_variants VALUES (30240,3,33,40,'SF-3-3-40',6700.00,0);
INSERT INTO product_variants VALUES (30241,3,33,41,'SF-3-3-41',6700.00,2);
INSERT INTO product_variants VALUES (30242,3,33,42,'SF-3-3-42',6700.00,2);
INSERT INTO product_variants VALUES (30243,3,33,43,'SF-3-3-43',6700.00,2);
INSERT INTO product_variants VALUES (30244,3,33,44,'SF-3-3-44',6700.00,2);
INSERT INTO product_variants VALUES (30245,3,33,45,'SF-3-3-45',6700.00,0);
INSERT INTO products VALUES (4,'placeholder-name-4','Placeholder name 4','High Top','A sample style from the upcoming SOLEFORM collection. Product photography and final specifications are pending.',8900.00);
INSERT INTO product_colors VALUES (41,4,'Ivory / Stone','#dfd8c9');
INSERT INTO product_colors VALUES (42,4,'Black / White','#272726');
INSERT INTO product_colors VALUES (43,4,'Sand / Brown','#b79773');
INSERT INTO product_variants VALUES (40036,4,41,36,'SF-4-1-36',8900.00,0);
INSERT INTO product_variants VALUES (40037,4,41,37,'SF-4-1-37',8900.00,4);
INSERT INTO product_variants VALUES (40038,4,41,38,'SF-4-1-38',8900.00,5);
INSERT INTO product_variants VALUES (40039,4,41,39,'SF-4-1-39',8900.00,6);
INSERT INTO product_variants VALUES (40040,4,41,40,'SF-4-1-40',8900.00,7);
INSERT INTO product_variants VALUES (40041,4,41,41,'SF-4-1-41',8900.00,0);
INSERT INTO product_variants VALUES (40042,4,41,42,'SF-4-1-42',8900.00,3);
INSERT INTO product_variants VALUES (40043,4,41,43,'SF-4-1-43',8900.00,4);
INSERT INTO product_variants VALUES (40044,4,41,44,'SF-4-1-44',8900.00,5);
INSERT INTO product_variants VALUES (40045,4,41,45,'SF-4-1-45',8900.00,6);
INSERT INTO product_variants VALUES (40136,4,42,36,'SF-4-2-36',8900.00,4);
INSERT INTO product_variants VALUES (40137,4,42,37,'SF-4-2-37',8900.00,5);
INSERT INTO product_variants VALUES (40138,4,42,38,'SF-4-2-38',8900.00,6);
INSERT INTO product_variants VALUES (40139,4,42,39,'SF-4-2-39',8900.00,7);
INSERT INTO product_variants VALUES (40140,4,42,40,'SF-4-2-40',8900.00,0);
INSERT INTO product_variants VALUES (40141,4,42,41,'SF-4-2-41',8900.00,3);
INSERT INTO product_variants VALUES (40142,4,42,42,'SF-4-2-42',8900.00,4);
INSERT INTO product_variants VALUES (40143,4,42,43,'SF-4-2-43',8900.00,5);
INSERT INTO product_variants VALUES (40144,4,42,44,'SF-4-2-44',8900.00,6);
INSERT INTO product_variants VALUES (40145,4,42,45,'SF-4-2-45',8900.00,0);
INSERT INTO product_variants VALUES (40236,4,43,36,'SF-4-3-36',8900.00,5);
INSERT INTO product_variants VALUES (40237,4,43,37,'SF-4-3-37',8900.00,6);
INSERT INTO product_variants VALUES (40238,4,43,38,'SF-4-3-38',8900.00,7);
INSERT INTO product_variants VALUES (40239,4,43,39,'SF-4-3-39',8900.00,0);
INSERT INTO product_variants VALUES (40240,4,43,40,'SF-4-3-40',8900.00,3);
INSERT INTO product_variants VALUES (40241,4,43,41,'SF-4-3-41',8900.00,4);
INSERT INTO product_variants VALUES (40242,4,43,42,'SF-4-3-42',8900.00,5);
INSERT INTO product_variants VALUES (40243,4,43,43,'SF-4-3-43',8900.00,6);
INSERT INTO product_variants VALUES (40244,4,43,44,'SF-4-3-44',8900.00,0);
INSERT INTO product_variants VALUES (40245,4,43,45,'SF-4-3-45',8900.00,8);
INSERT INTO products VALUES (5,'placeholder-name-5','Placeholder name 5','Low Top','A sample low-top style. Product photography and final specifications are pending.',7400.00);
INSERT INTO product_colors VALUES (51,5,'Ivory / Stone','#dfd8c9');
INSERT INTO product_colors VALUES (52,5,'Black / White','#272726');
INSERT INTO product_colors VALUES (53,5,'Sand / Brown','#b79773');
INSERT INTO product_variants VALUES (50036,5,51,36,'SF-5-1-36',7400.00,3);
INSERT INTO product_variants VALUES (50037,5,51,37,'SF-5-1-37',7400.00,4);
INSERT INTO product_variants VALUES (50038,5,51,38,'SF-5-1-38',7400.00,5);
INSERT INTO product_variants VALUES (50039,5,51,39,'SF-5-1-39',7400.00,6);
INSERT INTO product_variants VALUES (50040,5,51,40,'SF-5-1-40',7400.00,0);
INSERT INTO product_variants VALUES (50041,5,51,41,'SF-5-1-41',7400.00,8);
INSERT INTO product_variants VALUES (50042,5,51,42,'SF-5-1-42',7400.00,3);
INSERT INTO product_variants VALUES (50043,5,51,43,'SF-5-1-43',7400.00,4);
INSERT INTO product_variants VALUES (50044,5,51,44,'SF-5-1-44',7400.00,5);
INSERT INTO product_variants VALUES (50045,5,51,45,'SF-5-1-45',7400.00,0);
INSERT INTO product_variants VALUES (50136,5,52,36,'SF-5-2-36',7400.00,4);
INSERT INTO product_variants VALUES (50137,5,52,37,'SF-5-2-37',7400.00,5);
INSERT INTO product_variants VALUES (50138,5,52,38,'SF-5-2-38',7400.00,6);
INSERT INTO product_variants VALUES (50139,5,52,39,'SF-5-2-39',7400.00,0);
INSERT INTO product_variants VALUES (50140,5,52,40,'SF-5-2-40',7400.00,8);
INSERT INTO product_variants VALUES (50141,5,52,41,'SF-5-2-41',7400.00,3);
INSERT INTO product_variants VALUES (50142,5,52,42,'SF-5-2-42',7400.00,4);
INSERT INTO product_variants VALUES (50143,5,52,43,'SF-5-2-43',7400.00,5);
INSERT INTO product_variants VALUES (50144,5,52,44,'SF-5-2-44',7400.00,0);
INSERT INTO product_variants VALUES (50145,5,52,45,'SF-5-2-45',7400.00,7);
INSERT INTO product_variants VALUES (50236,5,53,36,'SF-5-3-36',7400.00,5);
INSERT INTO product_variants VALUES (50237,5,53,37,'SF-5-3-37',7400.00,6);
INSERT INTO product_variants VALUES (50238,5,53,38,'SF-5-3-38',7400.00,0);
INSERT INTO product_variants VALUES (50239,5,53,39,'SF-5-3-39',7400.00,8);
INSERT INTO product_variants VALUES (50240,5,53,40,'SF-5-3-40',7400.00,3);
INSERT INTO product_variants VALUES (50241,5,53,41,'SF-5-3-41',7400.00,4);
INSERT INTO product_variants VALUES (50242,5,53,42,'SF-5-3-42',7400.00,5);
INSERT INTO product_variants VALUES (50243,5,53,43,'SF-5-3-43',7400.00,0);
INSERT INTO product_variants VALUES (50244,5,53,44,'SF-5-3-44',7400.00,7);
INSERT INTO product_variants VALUES (50245,5,53,45,'SF-5-3-45',7400.00,8);
INSERT INTO products VALUES (6,'placeholder-name-6','Placeholder name 6','Slip On','A sample slip-on style. This pair is currently unavailable.',6200.00);
INSERT INTO product_colors VALUES (61,6,'Ivory / Stone','#dfd8c9');
INSERT INTO product_colors VALUES (62,6,'Black / White','#272726');
INSERT INTO product_colors VALUES (63,6,'Sand / Brown','#b79773');
INSERT INTO product_variants VALUES (60036,6,61,36,'SF-6-1-36',6200.00,0);
INSERT INTO product_variants VALUES (60037,6,61,37,'SF-6-1-37',6200.00,0);
INSERT INTO product_variants VALUES (60038,6,61,38,'SF-6-1-38',6200.00,0);
INSERT INTO product_variants VALUES (60039,6,61,39,'SF-6-1-39',6200.00,0);
INSERT INTO product_variants VALUES (60040,6,61,40,'SF-6-1-40',6200.00,0);
INSERT INTO product_variants VALUES (60041,6,61,41,'SF-6-1-41',6200.00,0);
INSERT INTO product_variants VALUES (60042,6,61,42,'SF-6-1-42',6200.00,0);
INSERT INTO product_variants VALUES (60043,6,61,43,'SF-6-1-43',6200.00,0);
INSERT INTO product_variants VALUES (60044,6,61,44,'SF-6-1-44',6200.00,0);
INSERT INTO product_variants VALUES (60045,6,61,45,'SF-6-1-45',6200.00,0);
INSERT INTO product_variants VALUES (60136,6,62,36,'SF-6-2-36',6200.00,0);
INSERT INTO product_variants VALUES (60137,6,62,37,'SF-6-2-37',6200.00,0);
INSERT INTO product_variants VALUES (60138,6,62,38,'SF-6-2-38',6200.00,0);
INSERT INTO product_variants VALUES (60139,6,62,39,'SF-6-2-39',6200.00,0);
INSERT INTO product_variants VALUES (60140,6,62,40,'SF-6-2-40',6200.00,0);
INSERT INTO product_variants VALUES (60141,6,62,41,'SF-6-2-41',6200.00,0);
INSERT INTO product_variants VALUES (60142,6,62,42,'SF-6-2-42',6200.00,0);
INSERT INTO product_variants VALUES (60143,6,62,43,'SF-6-2-43',6200.00,0);
INSERT INTO product_variants VALUES (60144,6,62,44,'SF-6-2-44',6200.00,0);
INSERT INTO product_variants VALUES (60145,6,62,45,'SF-6-2-45',6200.00,0);
INSERT INTO product_variants VALUES (60236,6,63,36,'SF-6-3-36',6200.00,0);
INSERT INTO product_variants VALUES (60237,6,63,37,'SF-6-3-37',6200.00,0);
INSERT INTO product_variants VALUES (60238,6,63,38,'SF-6-3-38',6200.00,0);
INSERT INTO product_variants VALUES (60239,6,63,39,'SF-6-3-39',6200.00,0);
INSERT INTO product_variants VALUES (60240,6,63,40,'SF-6-3-40',6200.00,0);
INSERT INTO product_variants VALUES (60241,6,63,41,'SF-6-3-41',6200.00,0);
INSERT INTO product_variants VALUES (60242,6,63,42,'SF-6-3-42',6200.00,0);
INSERT INTO product_variants VALUES (60243,6,63,43,'SF-6-3-43',6200.00,0);
INSERT INTO product_variants VALUES (60244,6,63,44,'SF-6-3-44',6200.00,0);
INSERT INTO product_variants VALUES (60245,6,63,45,'SF-6-3-45',6200.00,0);
INSERT INTO product_images VALUES (101,1,11,'src/images/customer/form-one-low.png','Side profile','side',1,0,NULL,NULL,0);
INSERT INTO product_images VALUES (102,1,11,'images/products/form-one-gallery.png','Front three-quarter','side',1,1,1,0,1);
INSERT INTO product_images VALUES (103,1,11,'images/products/form-one-gallery.png','Rear three-quarter','side',1,2,2,0,1);
INSERT INTO product_images VALUES (111,1,12,'images/products/form-one-gallery.png','Side profile','side',1,3,0,1,1);
INSERT INTO product_images VALUES (112,1,12,'images/products/form-one-gallery.png','Front three-quarter','side',1,4,1,1,1);
INSERT INTO product_images VALUES (113,1,12,'images/products/form-one-gallery.png','Rear three-quarter','side',1,5,2,1,1);
INSERT INTO product_images VALUES (121,1,13,'images/products/form-one-gallery.png','Side profile','side',1,6,0,2,1);
INSERT INTO product_images VALUES (122,1,13,'images/products/form-one-gallery.png','Front three-quarter','side',1,7,1,2,1);
INSERT INTO product_images VALUES (123,1,13,'images/products/form-one-gallery.png','Rear three-quarter','side',1,8,2,2,1);
INSERT INTO product_images VALUES (201,2,21,'src/images/customer/studio-high.png','Side profile','side',1,0,NULL,NULL,0);
INSERT INTO product_images VALUES (202,2,21,'src/images/customer/studio-high.png','Toe & stitching detail','toe',1,1,NULL,NULL,0);
INSERT INTO product_images VALUES (203,2,21,'src/images/customer/studio-high.png','Heel detail','heel',1,2,NULL,NULL,0);
INSERT INTO product_images VALUES (211,2,22,'images/products/placeholder.svg','Colorway preview','side',0,3,NULL,NULL,0);
INSERT INTO product_images VALUES (221,2,23,'images/products/placeholder.svg','Colorway preview','side',0,4,NULL,NULL,0);
INSERT INTO product_images VALUES (301,3,31,'src/images/customer/ease-slip.png','Side profile','side',1,0,NULL,NULL,0);
INSERT INTO product_images VALUES (302,3,31,'src/images/customer/ease-slip.png','Toe & stitching detail','toe',1,1,NULL,NULL,0);
INSERT INTO product_images VALUES (303,3,31,'src/images/customer/ease-slip.png','Heel detail','heel',1,2,NULL,NULL,0);
INSERT INTO product_images VALUES (311,3,32,'images/products/placeholder.svg','Colorway preview','side',0,3,NULL,NULL,0);
INSERT INTO product_images VALUES (321,3,33,'images/products/placeholder.svg','Colorway preview','side',0,4,NULL,NULL,0);
INSERT INTO product_images VALUES (401,4,41,'images/products/placeholder.svg','Colorway preview','side',0,0,NULL,NULL,0);
INSERT INTO product_images VALUES (411,4,42,'images/products/placeholder.svg','Colorway preview','side',0,1,NULL,NULL,0);
INSERT INTO product_images VALUES (421,4,43,'images/products/placeholder.svg','Colorway preview','side',0,2,NULL,NULL,0);
INSERT INTO product_images VALUES (501,5,51,'images/products/placeholder.svg','Colorway preview','side',0,0,NULL,NULL,0);
INSERT INTO product_images VALUES (511,5,52,'images/products/placeholder.svg','Colorway preview','side',0,1,NULL,NULL,0);
INSERT INTO product_images VALUES (521,5,53,'images/products/placeholder.svg','Colorway preview','side',0,2,NULL,NULL,0);
INSERT INTO product_images VALUES (601,6,61,'images/products/placeholder.svg','Colorway preview','side',0,0,NULL,NULL,0);
INSERT INTO product_images VALUES (611,6,62,'images/products/placeholder.svg','Colorway preview','side',0,1,NULL,NULL,0);
INSERT INTO product_images VALUES (621,6,63,'images/products/placeholder.svg','Colorway preview','side',0,2,NULL,NULL,0);
COMMIT;
