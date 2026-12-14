-- =====================================================
-- Migration: Create `player_routes` table for NFL NextGenStats route tree analytics
-- Date: 2026-12-14
-- =====================================================

CREATE TABLE IF NOT EXISTS `player_routes` (
    `route_id` INT AUTO_INCREMENT PRIMARY KEY,
    `player_id` INT NOT NULL,
    `route_type` VARCHAR(30) NOT NULL,
    `targets` INT NOT NULL DEFAULT 0,
    `receptions` INT NOT NULL DEFAULT 0,
    `yards_gained` INT NOT NULL DEFAULT 0,
    `catch_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    INDEX `idx_routes_player_type` (`player_id`, `route_type`),
    CONSTRAINT `fk_routes_player` FOREIGN KEY (`player_id`)
        REFERENCES `players` (`player_id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
