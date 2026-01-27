-- Добавляем поле is_nds_22 в таблицу props_organization
ALTER TABLE `props_organization` 
ADD COLUMN `is_nds_22` INT(11) DEFAULT 0 COMMENT 'Ставка НДС 22%' 
AFTER `is_nds`;
