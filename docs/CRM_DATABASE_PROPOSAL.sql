-- REVIEW ONLY: this file has NOT been executed.
-- Purpose: CRM-owned roles, settings, alerts, vendor metadata, audit and summaries.
-- Impact: creates a separate database; it does not alter the asterisk/VICIdial schema.

CREATE DATABASE IF NOT EXISTS frc_vicidial_crm
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE frc_vicidial_crm;

CREATE TABLE crm_roles (
  role_id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_key VARCHAR(40) NOT NULL UNIQUE,
  role_name VARCHAR(80) NOT NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE crm_permissions (
  permission_id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  permission_key VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE crm_role_permissions (
  role_id SMALLINT UNSIGNED NOT NULL,
  permission_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_crm_rp_role FOREIGN KEY (role_id) REFERENCES crm_roles(role_id) ON DELETE CASCADE,
  CONSTRAINT fk_crm_rp_permission FOREIGN KEY (permission_id) REFERENCES crm_permissions(permission_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE crm_user_roles (
  vicidial_user VARCHAR(20) PRIMARY KEY,
  role_id SMALLINT UNSIGNED NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  assigned_by VARCHAR(20) NOT NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_crm_ur_role FOREIGN KEY (role_id) REFERENCES crm_roles(role_id)
) ENGINE=InnoDB;

CREATE TABLE crm_settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  value_type ENUM('string','integer','decimal','boolean','json') NOT NULL DEFAULT 'string',
  updated_by VARCHAR(20) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE crm_alert_rules (
  rule_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rule_key VARCHAR(80) NOT NULL UNIQUE,
  rule_name VARCHAR(120) NOT NULL,
  metric_key VARCHAR(100) NOT NULL,
  operator ENUM('gt','gte','lt','lte','eq','neq') NOT NULL,
  threshold_value DECIMAL(18,4) NOT NULL,
  window_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  severity ENUM('info','warning','critical') NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  updated_by VARCHAR(20) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE crm_alert_events (
  alert_event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rule_id BIGINT UNSIGNED NOT NULL,
  subject_type VARCHAR(40) NOT NULL,
  subject_id VARCHAR(100) NOT NULL,
  observed_value DECIMAL(18,4) NULL,
  opened_at DATETIME NOT NULL,
  resolved_at DATETIME NULL,
  acknowledged_at DATETIME NULL,
  acknowledged_by VARCHAR(20) NULL,
  details_json JSON NULL,
  INDEX idx_alert_open (resolved_at, opened_at),
  INDEX idx_alert_subject (subject_type, subject_id, opened_at),
  CONSTRAINT fk_crm_alert_rule FOREIGN KEY (rule_id) REFERENCES crm_alert_rules(rule_id)
) ENGINE=InnoDB;

CREATE TABLE crm_vendor_mappings (
  mapping_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_key VARCHAR(40) NOT NULL,
  vendor_name VARCHAR(100) NOT NULL,
  priority SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  server_ip VARCHAR(45) NULL,
  carrier_id VARCHAR(15) NULL,
  match_field ENUM('channel','caller_code','did','dial_prefix') NOT NULL,
  match_type ENUM('exact','prefix','regex') NOT NULL,
  match_value VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  updated_by VARCHAR(20) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_vendor_rule (active, priority, match_field),
  INDEX idx_vendor_key (vendor_key)
) ENGINE=InnoDB;

CREATE TABLE crm_vendor_rates (
  rate_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_key VARCHAR(40) NOT NULL,
  prefix VARCHAR(32) NOT NULL,
  destination VARCHAR(120) NOT NULL,
  rate_per_minute DECIMAL(12,6) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'BDT',
  billing_increment_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  minimum_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  effective_from DATETIME NOT NULL,
  effective_to DATETIME NULL,
  updated_by VARCHAR(20) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_rate_lookup (vendor_key, prefix, effective_from, effective_to)
) ENGINE=InnoDB;

CREATE TABLE crm_audit_log (
  audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  occurred_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  vicidial_user VARCHAR(20) NULL,
  action_key VARCHAR(80) NOT NULL,
  object_type VARCHAR(50) NULL,
  object_id VARCHAR(100) NULL,
  ip_address VARCHAR(45) NOT NULL,
  request_id CHAR(36) NOT NULL,
  result ENUM('success','denied','failure') NOT NULL,
  details_json JSON NULL,
  INDEX idx_audit_user_time (vicidial_user, occurred_at),
  INDEX idx_audit_action_time (action_key, occurred_at)
) ENGINE=InnoDB;

CREATE TABLE crm_login_attempts (
  attempt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attempted_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  username_fingerprint CHAR(64) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  successful TINYINT(1) NOT NULL,
  INDEX idx_login_throttle (username_fingerprint, ip_address, attempted_at),
  INDEX idx_login_cleanup (attempted_at)
) ENGINE=InnoDB;

CREATE TABLE crm_system_samples (
  sample_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sampled_at DATETIME NOT NULL,
  server_ip VARCHAR(45) NOT NULL,
  cpu_used_pct DECIMAL(5,2) NULL,
  memory_used_pct DECIMAL(5,2) NULL,
  disk_used_pct DECIMAL(5,2) NULL,
  active_channels INT UNSIGNED NULL,
  active_calls INT UNSIGNED NULL,
  asterisk_ok TINYINT(1) NOT NULL DEFAULT 0,
  database_ok TINYINT(1) NOT NULL DEFAULT 0,
  details_json JSON NULL,
  UNIQUE KEY uq_system_sample (server_ip, sampled_at),
  INDEX idx_system_time (sampled_at)
) ENGINE=InnoDB;

CREATE TABLE crm_agent_daily_summary (
  summary_date DATE NOT NULL,
  vicidial_user VARCHAR(20) NOT NULL,
  campaign_id VARCHAR(20) NOT NULL DEFAULT '',
  login_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  pause_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  break_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  lunch_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  wait_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  talk_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  dispo_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  calls_handled INT UNSIGNED NOT NULL DEFAULT 0,
  successful_calls INT UNSIGNED NOT NULL DEFAULT 0,
  refreshed_at DATETIME NOT NULL,
  PRIMARY KEY (summary_date, vicidial_user, campaign_id),
  INDEX idx_agent_summary_user (vicidial_user, summary_date)
) ENGINE=InnoDB;

CREATE TABLE crm_vendor_hourly_summary (
  hour_start DATETIME NOT NULL,
  vendor_key VARCHAR(40) NOT NULL,
  total_calls INT UNSIGNED NOT NULL DEFAULT 0,
  answered_calls INT UNSIGNED NOT NULL DEFAULT 0,
  failed_calls INT UNSIGNED NOT NULL DEFAULT 0,
  answered_seconds BIGINT UNSIGNED NOT NULL DEFAULT 0,
  peak_concurrent INT UNSIGNED NOT NULL DEFAULT 0,
  estimated_cost DECIMAL(16,6) NULL,
  currency CHAR(3) NULL,
  refreshed_at DATETIME NOT NULL,
  PRIMARY KEY (hour_start, vendor_key),
  INDEX idx_vendor_summary_vendor (vendor_key, hour_start)
) ENGINE=InnoDB;

-- Rollback (destructive, CRM data only; execute only after backup and approval):
-- DROP DATABASE frc_vicidial_crm;
