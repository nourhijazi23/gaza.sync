ALTER TABLE `beneficiaries`
  ADD COLUMN IF NOT EXISTS `nationality` varchar(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `birth_date` date DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `gender` enum('ذكر','أنثى') DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `marital_status` enum('أعزب','متزوج','مطلق','أرمل') DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `previous_residence` varchar(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `email` varchar(254) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `complaints` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_number` varchar(14) NOT NULL,
  `email` varchar(254) NOT NULL,
  `complaint_text` text NOT NULL,
  `status` enum('pending','resolved') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `status_created_at` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
