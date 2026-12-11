ALTER TABLE `users`
  MODIFY COLUMN `role` enum('admin','supplier','beneficiary','field_worker','organization') NOT NULL;

CREATE TABLE IF NOT EXISTS `organizations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `organizations_user_id_unique` (`user_id`),
  CONSTRAINT `organizations_user_id_fk`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `aid_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `cooldown_days` smallint(5) unsigned NOT NULL DEFAULT 30,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `aid_types_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `aid_types` (`code`, `name`, `cooldown_days`) VALUES
  ('water', 'مياه', 30),
  ('gas', 'غاز', 30),
  ('food_basket', 'طرد غذائي', 30);

CREATE TABLE IF NOT EXISTS `distribution_points` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `organization_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `zone` varchar(100) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `opening_hours` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `distribution_points_organization_id_idx` (`organization_id`),
  KEY `distribution_points_active_zone_idx` (`is_active`, `zone`),
  CONSTRAINT `distribution_points_organization_id_fk`
    FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `distribution_point_id` int(11) NOT NULL,
  `aid_type_id` int(11) NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_point_aid_unique` (`distribution_point_id`, `aid_type_id`),
  CONSTRAINT `inventory_distribution_point_fk`
    FOREIGN KEY (`distribution_point_id`) REFERENCES `distribution_points` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_aid_type_fk`
    FOREIGN KEY (`aid_type_id`) REFERENCES `aid_types` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `aid_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `beneficiary_id` int(11) NOT NULL,
  `recipient_national_id` varchar(9) NOT NULL,
  `aid_type_id` int(11) NOT NULL,
  `distribution_point_id` int(11) DEFAULT NULL,
  `field_worker_id` int(11) DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1,
  `idempotency_key` char(36) NOT NULL,
  `source` enum('online','offline') NOT NULL DEFAULT 'online',
  `delivered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `aid_deliveries_idempotency_unique` (`idempotency_key`),
  KEY `aid_deliveries_household_aid_date_idx` (`beneficiary_id`, `aid_type_id`, `delivered_at`),
  CONSTRAINT `aid_deliveries_beneficiary_fk`
    FOREIGN KEY (`beneficiary_id`) REFERENCES `beneficiaries` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `aid_deliveries_aid_type_fk`
    FOREIGN KEY (`aid_type_id`) REFERENCES `aid_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `aid_deliveries_distribution_point_fk`
    FOREIGN KEY (`distribution_point_id`) REFERENCES `distribution_points` (`id`) ON DELETE SET NULL,
  CONSTRAINT `aid_deliveries_field_worker_fk`
    FOREIGN KEY (`field_worker_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
