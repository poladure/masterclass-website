-- Reference schema only. The plugin creates these tables using WordPress dbDelta().
-- Replace wp_ with the site's actual WordPress prefix.

CREATE TABLE wp_mccs_claims (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference_no VARCHAR(32) NOT NULL,
  client_user_id BIGINT UNSIGNED NOT NULL,
  assigned_user_id BIGINT UNSIGNED NULL,
  claim_type VARCHAR(80) NOT NULL,
  policy_number VARCHAR(120) NULL,
  insurer_name VARCHAR(190) NULL,
  incident_date DATE NULL,
  incident_location VARCHAR(255) NULL,
  description LONGTEXT NOT NULL,
  status VARCHAR(60) NOT NULL DEFAULT 'submitted',
  priority VARCHAR(20) NOT NULL DEFAULT 'normal',
  estimated_loss DECIMAL(18,2) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'KES',
  submitted_at DATETIME NULL,
  closed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reference_no (reference_no),
  KEY idx_client_user_id (client_user_id),
  KEY idx_assigned_user_id (assigned_user_id),
  KEY idx_status (status),
  KEY idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wp_mccs_claim_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  claim_id BIGINT UNSIGNED NOT NULL,
  uploaded_by BIGINT UNSIGNED NOT NULL,
  document_type VARCHAR(80) NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  relative_path VARCHAR(500) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL,
  review_status VARCHAR(30) NOT NULL DEFAULT 'pending',
  review_note TEXT NULL,
  version_no INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_claim_id (claim_id),
  KEY idx_review_status (review_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wp_mccs_claim_status_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  claim_id BIGINT UNSIGNED NOT NULL,
  previous_status VARCHAR(60) NULL,
  new_status VARCHAR(60) NOT NULL,
  public_note TEXT NULL,
  internal_note TEXT NULL,
  changed_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_claim_id (claim_id),
  KEY idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wp_mccs_claim_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  claim_id BIGINT UNSIGNED NOT NULL,
  sender_user_id BIGINT UNSIGNED NOT NULL,
  message LONGTEXT NOT NULL,
  visibility VARCHAR(20) NOT NULL DEFAULT 'client',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_claim_id (claim_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wp_mccs_user_permissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  permission_key VARCHAR(100) NOT NULL,
  granted TINYINT(1) NOT NULL DEFAULT 1,
  granted_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_permission (user_id, permission_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wp_mccs_audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  claim_id BIGINT UNSIGNED NULL,
  action_key VARCHAR(100) NOT NULL,
  object_type VARCHAR(80) NULL,
  object_id BIGINT UNSIGNED NULL,
  metadata_json LONGTEXT NULL,
  ip_address VARCHAR(64) NULL,
  user_agent VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_user_id (user_id),
  KEY idx_claim_id (claim_id),
  KEY idx_action_key (action_key),
  KEY idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
