-- Asset Tracker schema (MySQL 8 or MariaDB 10.4+). Import into an empty database, then database/seed.sql for sample data.

SET NAMES utf8mb4;

CREATE TABLE departments (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE designations (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  department_id INT NOT NULL,
  UNIQUE KEY uq_designation (department_id, name),
  FOREIGN KEY (department_id) REFERENCES departments (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  mobile VARCHAR(10) NOT NULL UNIQUE,
  department_id INT NULL,
  designation_id INT NULL,
  role ENUM('ADMIN','HR','MANAGER','EMPLOYEE') NOT NULL DEFAULT 'EMPLOYEE',
  password VARCHAR(255) NOT NULL,
  profile_image VARCHAR(255) NULL,
  remember_token CHAR(64) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_remember_token (remember_token),
  FOREIGN KEY (department_id) REFERENCES departments (id),
  FOREIGN KEY (designation_id) REFERENCES designations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vendors (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  address VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE assets (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  category_id INT NOT NULL,
  brand VARCHAR(100) NOT NULL,
  model VARCHAR(100) NOT NULL,
  serial_number VARCHAR(100) NOT NULL UNIQUE,
  purchase_date DATE NOT NULL,
  warranty_date DATE NOT NULL,
  vendor_id INT NOT NULL,
  cost DECIMAL(12,2) NOT NULL,
  status ENUM('AVAILABLE','ASSIGNED','REPAIR','LOST','SCRAP') NOT NULL DEFAULT 'AVAILABLE',
  assignee_id INT NULL,
  image VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories (id),
  FOREIGN KEY (vendor_id) REFERENCES vendors (id),
  FOREIGN KEY (assignee_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- asset_name keeps the history readable after an asset is deleted.
CREATE TABLE asset_requests (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  asset_id INT NULL,
  asset_name VARCHAR(150) NOT NULL,
  reason TEXT NOT NULL,
  due_date DATETIME NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED','ISSUED','RETURNED','CANCELLED','OVERDUE') NOT NULL DEFAULT 'PENDING',
  requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  approved_at DATETIME NULL,
  approved_by INT NULL,
  rejected_at DATETIME NULL,
  rejected_by INT NULL,
  rejection_reason TEXT NULL,
  issued_at DATETIME NULL,
  issued_by INT NULL,
  returned_at DATETIME NULL,
  remark TEXT NULL,
  KEY idx_asset_status (asset_id, status),
  KEY idx_user_status (user_id, status),
  FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE SET NULL,
  FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE SET NULL,
  FOREIGN KEY (rejected_by) REFERENCES users (id) ON DELETE SET NULL,
  FOREIGN KEY (issued_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notice_titles (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notices (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title_id INT NOT NULL,
  message TEXT NOT NULL,
  created_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (title_id) REFERENCES notice_titles (id),
  FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notice_recipients (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  notice_id INT NOT NULL,
  employee_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen DATETIME NULL,
  confirmed_at DATETIME NULL,
  UNIQUE KEY uq_recipient (notice_id, employee_id),
  FOREIGN KEY (notice_id) REFERENCES notices (id) ON DELETE CASCADE,
  FOREIGN KEY (employee_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE forgot_password (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_log (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(50) NOT NULL,
  user_id INT NULL,
  asset_id INT NULL,
  user_ip VARCHAR(45) NULL,
  user_browser TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  FOREIGN KEY (asset_id) REFERENCES assets (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
