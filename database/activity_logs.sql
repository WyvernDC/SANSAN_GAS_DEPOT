-- Activity log: who did what in the app (logins, sales, member changes).
-- Safe to run more than once.
USE sansan_gas_depot;

CREATE TABLE IF NOT EXISTS activity_logs (
  log_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(40)  NOT NULL,
  details    VARCHAR(255) NOT NULL DEFAULT '',
  ip         VARCHAR(45)  NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_activity_user_date (user_id, created_at),
  INDEX idx_activity_action (action),
  INDEX idx_activity_date (created_at)
) ENGINE=InnoDB;
