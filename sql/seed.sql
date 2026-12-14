-- ============================================================
--  VoltShop - Données de test (seed)
--  À importer APRÈS sql/schema.sql
-- ============================================================
USE `voltshop`;

SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM `order_items`;
DELETE FROM `orders`;
DELETE FROM `cart_items`;
DELETE FROM `products`;
DELETE FROM `categories`;
DELETE FROM `users`;
ALTER TABLE `order_items` AUTO_INCREMENT = 1;
ALTER TABLE `orders` AUTO_INCREMENT = 1;
ALTER TABLE `cart_items` AUTO_INCREMENT = 1;
ALTER TABLE `products` AUTO_INCREMENT = 1;
ALTER TABLE `categories` AUTO_INCREMENT = 1;
ALTER TABLE `users` AUTO_INCREMENT = 1;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
--  Utilisateurs
--  admin@voltshop.test  / Admin@1234
--  marie@example.com    / Client@1234
--  lucas@example.com    / Client@1234
-- ------------------------------------------------------------
INSERT INTO `users` (`id`,`name`,`email`,`password_hash`,`role`,`is_active`,`address`,`city`,`zip`,`country`,`phone`) VALUES
(1,'Administrateur VoltShop','admin@voltshop.test','$2y$12$KfNFdrG/q/cv32DsgM94oeuRLOtrU6zPuVcWAcqZkT1Aacnh7Zw6K','admin',1,'10 rue de l''Électronique','Montréal','H2X 1Y4','Canada','+1 514 555 0100'),
(2,'Marie Tremblay','marie@example.com','$2y$12$bTxUP9mk6/cBDzuqnGgVaeRoe4szqWnHNdaJXWCBWWL3ozKih9DPu','client',1,'45 avenue du Circuit','Québec','G1R 2T5','Canada','+1 418 555 0142'),
(3,'Lucas Gagnon','lucas@example.com','$2y$12$bTxUP9mk6/cBDzuqnGgVaeRoe4szqWnHNdaJXWCBWWL3ozKih9DPu','client',1,'12 chemin des Capteurs','Laval','H7N 3B8','Canada','+1 450 555 0188');

-- ------------------------------------------------------------
--  Catégories
-- ------------------------------------------------------------
INSERT INTO `categories` (`id`,`name`,`slug`,`description`) VALUES
(1,'Résistances','resistances','Résistances traversantes et CMS pour limiter le courant.'),
(2,'Condensateurs','condensateurs','Condensateurs électrolytiques, céramiques et à film.'),
(3,'Diodes & LED','diodes-led','Diodes de signalisation, redressement et éclairage LED.'),
(4,'Transistors','transistors','Transistors bipolaires, MOSFET et Darlington.'),
(5,'Microcontrôleurs','microcontroleurs','Cartes ESP32, Arduino, STM32 et RP2040.'),
(6,'Capteurs','capteurs','Capteurs de température, mouvement, distance et inertie.'),
(7,'Modules & Cartes','modules-cartes','Modules relais, alimentation, charge et affichage.'),
(8,'Câbles & Connecteurs','cables-connecteurs','Câbles Dupont, breadboards et barrettes de broches.'),
(9,'Outils & Prototypage','outils-prototypage','Outillage de soudure, mesure et prototypage.');

-- ------------------------------------------------------------
--  Produits (40)
-- ------------------------------------------------------------
INSERT INTO `products` (`id`,`category_id`,`name`,`reference`,`short_description`,`description`,`technical_specs`,`price`,`stock`,`is_active`) VALUES
-- Résistances
(1,1,'Résistance 220 Ω 1/4 W (lot de 100)','RES-220-14W','Résistance traversante 220 ohms, précision 1%, lot de 100.','Lot de 100 résistances à couche métallique de 220 ohms. Idéales pour limiter le courant des LED et pour le prototypage sur breadboard.','{"Valeur":"220 Ω","Tolérance":"±1 %","Puissance":"0,25 W","Boîtier":"Axial traversant","Quantité":"100 pièces"}',2.49,120,1),
(2,1,'Résistance 1 kΩ 1/4 W (lot de 100)','RES-1K-14W','Résistance 1 kΩ, 1% de tolérance, lot de 100 pièces.','Résistances à couche métallique 1 kΩ pour diviseurs de tension, pull-up et pull-down. Boîtier axial compatible breadboard.','{"Valeur":"1 kΩ","Tolérance":"±1 %","Puissance":"0,25 W","Boîtier":"Axial traversant","Quantité":"100 pièces"}',2.49,150,1),
(3,1,'Résistance 10 kΩ 1/4 W (lot de 100)','RES-10K-14W','Résistance 10 kΩ 1%, lot de 100 pièces.','Valeur très courante pour les pull-up I2C et les diviseurs de tension. Qualité à couche métallique.','{"Valeur":"10 kΩ","Tolérance":"±1 %","Puissance":"0,25 W","Boîtier":"Axial traversant","Quantité":"100 pièces"}',2.49,0,1),
(4,1,'Résistance SMD 4,7 kΩ 0805 (lot de 500)','RES-4K7-SMD','Résistances CMS 4,7 kΩ format 0805, lot de 500.','Lot de 500 résistances montées en surface 4,7 kΩ au format 0805, parfaites pour la conception de circuits imprimés compacts.','{"Valeur":"4,7 kΩ","Tolérance":"±1 %","Puissance":"0,125 W","Boîtier":"SMD 0805","Quantité":"500 pièces"}',6.90,40,1),
(5,1,'Potentiomètre linéaire 10 kΩ','RES-POT-10K','Potentiomètre rotatif linéaire 10 kΩ à piste carbone.','Potentiomètre 10 kΩ avec axe de 6 mm pour réglage manuel de volume, luminosité ou consigne analogique.','{"Valeur":"10 kΩ","Type":"Linéaire","Rotation":"300°","Axe":"6 mm cannelé","Boîtier":"Panel mount"}',1.95,75,1),
-- Condensateurs
(6,2,'Condensateur électrolytique 100 µF 25 V','CAP-100UF-25V','Condensateur électrolytique 100 µF / 25 V, radial.','Condensateur de filtrage pour alimentations linéaires et découplage. Brochage radial, polarisé.','{"Capacité":"100 µF","Tension":"25 V","Tolérance":"±20 %","Type":"Électrolytique radial","Température":"-40 à +85 °C"}',0.45,300,1),
(7,2,'Condensateur céramique 10 µF 50 V (lot de 20)','CAP-10UF-CER','Condensateurs céramiques multicouches 10 µF, lot de 20.','Condensateurs MLCC 10 µF pour découplage haute fréquence. Non polarisés, faible ESR.','{"Capacité":"10 µF","Tension":"50 V","Diélectrique":"X7R","Type":"Céramique MLCC","Quantité":"20 pièces"}',3.20,60,1),
(8,2,'Condensateur électrolytique 470 µF 16 V','CAP-470UF-16V','Condensateur 470 µF / 16 V pour filtrage.','Gros condensateur de filtrage pour lisser la tension en sortie de redresseur ou d''alimentation à découpage.','{"Capacité":"470 µF","Tension":"16 V","Tolérance":"±20 %","Type":"Électrolytique radial","Ripple":"jusqu''à 105 °C"}',0.65,8,1),
(9,2,'Condensateur film 100 nF 100 V','CAP-100NF-FILM','Condensateur à film polypropylène 100 nF / 100 V.','Condensateur à film stable pour filtrage audio et circuits de temporisation. Très faible dérive.','{"Capacité":"100 nF","Tension":"100 V","Diélectrique":"Polypropylène","Tolérance":"±5 %","Boîtier":"Radial"}',0.55,200,1),
-- Diodes & LED
(10,3,'Diode 1N4148 (lot de 50)','DIODE-1N4148','Diodes de commutation rapide 1N4148, lot de 50.','Diode au silicium à commutation rapide pour la protection et le redressement de signaux. Boîtier DO-35.','{"Type":"Petit signal","Tension inverse":"100 V","Courant":"200 mA","Boîtier":"DO-35","Quantité":"50 pièces"}',2.10,90,1),
(11,3,'Diode de redressement 1N4007 (lot de 50)','DIODE-1N4007','Diodes 1N4007 1000 V / 1 A, lot de 50.','Diode de redressement robuste pour ponts redresseurs et protection contre les inversions de polarité.','{"Tension inverse":"1000 V","Courant":"1 A","Chute de tension":"1,1 V","Boîtier":"DO-41","Quantité":"50 pièces"}',2.30,110,1),
(12,3,'Diode Schottky 1N5819 (lot de 20)','DIODE-SCHOTTKY-1N5819','Diodes Schottky 40 V / 1 A, lot de 20.','Diode Schottky à faible chute de tension, idéale pour l''alimentation et la commutation rapide.','{"Tension inverse":"40 V","Courant":"1 A","Chute de tension":"0,45 V","Boîtier":"DO-41","Quantité":"20 pièces"}',3.10,55,1),
(13,3,'LED rouge 5 mm (lot de 50)','LED-ROUGE-5MM','LED rouges diffuse 5 mm, lot de 50.','LED traversantes 5 mm couleur rouge, luminosité standard. Résistance série recommandée : 220 Ω à 5 V.','{"Couleur":"Rouge","Diamètre":"5 mm","Tension directe":"2,0 V","Courant":"20 mA","Quantité":"50 pièces"}',1.80,130,1),
(14,3,'LED RGB 5 mm cathode commune (lot de 20)','LED-RGB-5MM','LED RGB traversantes à cathode commune, lot de 20.','LED multicolores 4 broches pour visualisation et effets lumineux avec PWM.','{"Type":"RGB 4 broches","Cathode":"Commune","Diamètre":"5 mm","Tension":"2,0–3,2 V","Quantité":"20 pièces"}',4.50,25,1),
-- Transistors
(15,4,'Transistor 2N2222 NPN (lot de 20)','TRANS-2N2222','Transistors NPN 2N2222A, lot de 20.','Transistor NPN polyvalent pour commutation et amplification de petits signaux. Boîtier TO-92.','{"Type":"NPN","Vce max":"40 V","Ic max":"800 mA","Gain (hFE)":"100–300","Boîtier":"TO-92","Quantité":"20 pièces"}',2.60,80,1),
(16,4,'Transistor BC547 NPN (lot de 50)','TRANS-BC547','Transistors BC547 NPN faible bruit, lot de 50.','Transistor NPN très courant pour l''amplification audio et la commutation logique.','{"Type":"NPN","Vce max":"45 V","Ic max":"100 mA","Gain (hFE)":"110–800","Boîtier":"TO-92","Quantité":"50 pièces"}',3.40,100,1),
(17,4,'MOSFET IRF540N canal N','TRANS-IRF540','MOSFET de puissance canal N 100 V / 33 A.','MOSFET IRF540N pour commutation de charges de puissance : moteurs, LED haute puissance, relais.','{"Type":"MOSFET N","Vds":"100 V","Id":"33 A","Rds(on)":"44 mΩ","Boîtier":"TO-220"}',0.95,45,1),
(18,4,'Transistor Darlington TIP120','TRANS-TIP120','Darlington NPN 60 V / 5 A, boîtier TO-220.','Transistor Darlington de puissance avec gain élevé pour piloter des charges inductives.','{"Type":"Darlington NPN","Vce max":"60 V","Ic max":"5 A","Gain (hFE)":"1000+","Boîtier":"TO-220"}',1.10,30,1),
-- Microcontrôleurs
(19,5,'Carte ESP32 NodeMCU DevKit Wi-Fi/Bluetooth','MCU-ESP32-DEVKIT','ESP32 WROOM-32 dual-core avec Wi-Fi et Bluetooth.','Carte de développement ESP32 avec 34 GPIO, Wi-Fi et BLE intégrés. Idéale pour l''IoT. Programmables via Arduino IDE ou MicroPython.','{"MCU":"ESP32-WROOM-32","Cœurs":"2 x 240 MHz","Mémoire":"520 Ko SRAM / 4 Mo flash","Connectivité":"Wi-Fi / Bluetooth LE","Alimentation":"5 V USB / 3,3 V logique"}',8.90,35,1),
(20,5,'Arduino Nano V3 compatible CH340','MCU-ARDUINO-NANO','Carte Arduino Nano compatible, puce CH340, USB mini.','Carte compacte basée sur ATmega328P, compatible avec l''écosystème Arduino. 14 GPIO numériques, 8 entrées analogiques.','{"MCU":"ATmega328P","Horloge":"16 MHz","Mémoire":"32 Ko flash / 2 Ko SRAM","GPIO":"14 num. / 8 analog.","USB":"Mini-B (CH340)"}',6.50,50,1),
(21,5,'Carte STM32 Blue Pill STM32F103C8T6','MCU-STM32-BLUE','Microcontrôleur STM32F103 ARM Cortex-M3, 72 MHz.','Carte de développement STM32 avec ARM Cortex-M3, riche en périphériques (CAN, I2C, SPI, USB). Programmables via ST-Link.','{"MCU":"STM32F103C8T6","Cœur":"ARM Cortex-M3 72 MHz","Mémoire":"64 Ko flash / 20 Ko RAM","GPIO":"37","Programmation":"ST-Link / USB"}',5.75,20,1),
(22,5,'Raspberry Pi Pico RP2040','MCU-RPI-PICO','Carte RP2040 dual-core 133 MHz avec MicroPython.','Carte Raspberry Pi Pico basée sur le RP2040, 26 GPIO, ADC et PIO. Programmables en C/C++ ou MicroPython.','{"MCU":"RP2040","Cœurs":"2 x 133 MHz","Mémoire":"264 Ko SRAM / 2 Mo flash","GPIO":"26","Connectivité":"USB 1.1"}',4.20,60,1),
(23,5,'Microcontrôleur ATtiny85 DIP-8','MCU-ATTINY85','ATtiny85 8 bits DIP-8, 8 Ko de flash.','Petit microcontrôleur AVR 8 broches pour projets compacts. Nécessite un programmateur ISP.','{"MCU":"ATtiny85","Horloge":"jusqu''à 20 MHz","Mémoire":"8 Ko flash / 512 o SRAM","GPIO":"6","Boîtier":"DIP-8"}',1.85,0,1),
-- Capteurs
(24,6,'Capteur température & humidité DHT22','SENS-DHT22','DHT22 numérique, précision ±0,5 °C et ±2 % HR.','Capteur numérique de température et d''humidité relative, communication 1 fil. Boîtier plastique avec filtre.','{"Température":"-40 à +80 °C","Précision T":"±0,5 °C","Humidité":"0–100 % HR","Précision HR":"±2 %","Interface":"1 fil numérique"}',4.50,40,1),
(25,6,'Capteur pression & température BMP280','SENS-BMP280','Baromètre numérique BMP280, interface I2C/SPI.','Capteur de pression atmosphérique et de température pour stations météo et altimétrie.','{"Pression":"300–1100 hPa","Température":"-40 à +85 °C","Interface":"I2C / SPI","Tension":"1,8–3,6 V","Boîtier":"8 broches LGA"}',2.80,55,1),
(26,6,'Capteur ultrason HC-SR04','SENS-HC-SR04','Télémètre à ultrasons 2–400 cm.','Capteur de distance à ultrasons avec émetteur et récepteur, précision de 3 mm. Tension 5 V.','{"Portée":"2–400 cm","Résolution":"0,3 cm","Angle":"15°","Tension":"5 V","Interface":"Trigger / Echo"}',2.20,70,1),
(27,6,'Accéléromètre & gyroscope MPU-6050','SENS-MPU6050','IMU 6 axes MPU-6050, I2C, 3,3 V.','Module inertiel 3 axes accéléromètre + 3 axes gyroscope, avec convertisseur 16 bits intégré.','{"Axes":"6 (3 accéléro + 3 gyro)","Interface":"I2C","Tension":"3,3 V","Plage":"±16 g / ±2000 °/s","Résolution":"16 bits"}',3.10,35,1),
(28,6,'Détecteur de mouvement PIR HC-SR501','SENS-PIR','Capteur infrarouge passif avec temporisation réglable.','Détecteur de mouvement PIR pour projets domotiques. Sortie numérique, portée jusqu''à 7 m.','{"Portée":"jusqu''à 7 m","Angle":"120°","Tension":"4,5–20 V","Sortie":"Numérique 3,3 V","Réglage":"Sensibilité + délai"}',2.60,48,1),
-- Modules & Cartes
(29,7,'Module relais 2 canaux 5 V','MOD-RELAIS-2','Deux relais 5 V avec optocouplage, contact 10 A.','Module de puissance à deux relais pour piloter des charges secteur. Entrées optocouplées compatibles 3,3 V/5 V.','{"Canaux":"2","Tension bobine":"5 V","Contact":"10 A / 250 V AC","Isolation":"Optocoupleur","Commutation":"NO / NC"}',3.40,40,1),
(30,7,'Convertisseur DC-DC LM2596 réglable','MOD-BUCK-LM2596','Abaisseur de tension réglable 1,25–35 V, 3 A.','Module d''alimentation à découpage LM2596 pour convertir une tension continue avec un rendement élevé.','{"Entrée":"4–35 V DC","Sortie":"1,25–35 V réglable","Courant":"3 A max","Rendement":"jusqu''à 92 %","Type":"Buck (abaisseur)"}',1.60,90,1),
(31,7,'Module chargeur Li-ion TP4056 USB-C','MOD-CHARGE-TP4056','Chargeur de batterie lithium 1 A avec protection.','Module TP4056 avec connecteur USB-C et protection DW01 pour charger en toute sécurité une cellule Li-ion 18650.','{"Courant de charge":"1 A (réglable)","Entrée":"USB-C 5 V","Batterie":"Li-ion 1S 4,2 V","Protection":"Surcharge / décharge / court-circuit","LED":"Charge / fin de charge"}',1.20,120,1),
(32,7,'Lecteur de carte microSD SPI','MOD-SD-CARD','Module lecteur microSD, interface SPI 3,3 V.','Module pour lire et écrire sur carte microSD, compatible Arduino et ESP32. Niveau logique 3,3 V.','{"Interface":"SPI","Support":"microSD / microSDHC","Tension":"3,3 V / 5 V (régulateur)","Broches":"CS, SCK, MOSI, MISO"}',1.40,65,1),
(33,7,'Écran OLED 0,96" I2C SSD1306','MOD-OLED-096','Écran OLED 128x64 monochrome I2C.','Petit écran OLED 128x64 pixels piloté par SSD1306, parfait pour afficher des mesures et menus.','{"Taille":"0,96 pouce","Résolution":"128 x 64","Contrôleur":"SSD1306","Interface":"I2C","Couleur":"Blanc"}',3.90,30,1),
-- Câbles & Connecteurs
(34,8,'40 câbles Dupont mâle-femelle','CBL-JUMPER-MF','Câbles de prototypage 20 cm, 40 pièces.','Jeu de 40 câbles Dupont mâle-femelle de 20 cm pour relier breadboard et cartes de développement.','{"Type":"Mâle-Femelle","Longueur":"20 cm","Quantité":"40 pièces","Section":"26 AWG","Couleurs":"Assorties"}',2.90,85,1),
(35,8,'Câble USB-C vers USB-A 1 m','CBL-USB-C','Câble de données et charge USB-C, 1 mètre.','Câble USB-C 2.0 pour programmer et alimenter vos cartes (ESP32, Pico, etc.).','{"Connecteurs":"USB-C / USB-A","Longueur":"1 m","Norme":"USB 2.0","Courant":"3 A","Données":"480 Mbps"}',3.50,60,1),
(36,8,'Breadboard 830 points','CONN-BREADBOARD-830','Platine de prototypage sans soudure 830 points.','Breadboard de haute qualité avec 830 points et rails d''alimentation, pour montages rapides sans soudure.','{"Points":"830","Rails":"2 x alimentation","Dimension":"16,5 x 5,5 cm","Pas":"2,54 mm","Adhésif":"Dos collant"}',3.20,55,1),
(37,8,'Barrette de 40 broches mâles','CONN-HEADER-MALE','Connecteur sécable 40 broches mâles 2,54 mm.','Barrette de broches mâles sécable au pas de 2,54 mm pour cartes et modules.','{"Broches":"40","Pas":"2,54 mm","Hauteur":"11 mm","Type":"Mâle droit","Sécable":"Oui"}',0.80,200,1),
-- Outils & Prototypage
(38,9,'Fer à souder 60 W réglable','OUTIL-FER-60W','Station de soudage 60 W avec réglage de température.','Fer à souder professionnel 60 W à température réglable (200–450 °C), livré avec panne et support.','{"Puissance":"60 W","Température":"200–450 °C","Chauffage":"Céramique","Tension":"220 V","Accessoires":"Panne + support"}',14.90,18,1),
(39,9,'Multimètre numérique','OUTIL-MULTIMETRE','Multimètre numérique avec test de continuité.','Multimètre de poche pour mesurer tension, courant, résistance et tester les diodes et la continuité.','{"Mesures":"V / A / Ω / continuité / diode","Affichage":"LCD 2000 counts","Tension DC":"jusqu''à 600 V","Alimentation":"9 V","Sécurité":"CAT II"}',12.50,22,1),
(40,9,'Pince coupante de précision','OUTIL-PINCE','Pince coupante pour pattes de composants.','Pince coupante de précision pour couper les pattes de composants après soudure. Lames trempées.','{"Type":"Coupante","Longueur":"130 mm","Lames":"Acier trempé","Poignée":"Antidérapante","Usage":"Électronique"}',6.90,30,1);

-- ------------------------------------------------------------
--  Commandes d'exemple pour Marie (id 2)
-- ------------------------------------------------------------
INSERT INTO `orders` (`id`,`user_id`,`order_number`,`status`,`payment_method`,`subtotal`,`shipping_fee`,`total`,`shipping_name`,`shipping_email`,`shipping_phone`,`shipping_address`,`shipping_city`,`shipping_zip`,`shipping_country`,`notes`,`created_at`) VALUES
(1,2,'VS-20251102-A1B2C3','livree','carte',20.80,5.00,25.80,'Marie Tremblay','marie@example.com','+1 418 555 0142','45 avenue du Circuit','Québec','G1R 2T5','Canada','Laisser à la porte.', '2025-11-02 10:24:00'),
(2,2,'VS-20251120-D4E5F6','en_attente','mobile_money',11.00,5.00,16.00,'Marie Tremblay','marie@example.com','+1 418 555 0142','45 avenue du Circuit','Québec','G1R 2T5','Canada',NULL,'2025-11-20 16:08:00');

INSERT INTO `order_items` (`order_id`,`product_id`,`product_name`,`product_reference`,`unit_price`,`quantity`,`line_total`) VALUES
(1,19,'Carte ESP32 NodeMCU DevKit Wi-Fi/Bluetooth','MCU-ESP32-DEVKIT',8.90,1,8.90),
(1,24,'Capteur température & humidité DHT22','SENS-DHT22',4.50,2,9.00),
(1,34,'40 câbles Dupont mâle-femelle','CBL-JUMPER-MF',2.90,1,2.90),
(2,33,'Écran OLED 0,96" I2C SSD1306','MOD-OLED-096',3.90,2,7.80),
(2,36,'Breadboard 830 points','CONN-BREADBOARD-830',3.20,1,3.20);

-- Dates de création étalées pour rendre le tri "nouveautés" réaliste.
UPDATE `products` SET `created_at` = DATE_SUB(NOW(), INTERVAL (40 - `id`) * 3 DAY);
