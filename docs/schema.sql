-- ============================================
-- Rule Broker Database Schema
-- ============================================

-- Event Meta Table
-- 存储事件元数据信息
CREATE TABLE IF NOT EXISTS `event_meta` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'event code',
    `name` VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'event name',
    `description` TEXT NULL COMMENT 'event description',
    UNIQUE KEY `uni_event_meta` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='event meta';

-- Event Metric Relation Table
-- 存储事件与指标的关联关系
CREATE TABLE IF NOT EXISTS `em` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `eid` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'event meta id',
    `mc` VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'metric code',
    KEY `idx_em` (`eid`,`mc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='event-metric relation';
