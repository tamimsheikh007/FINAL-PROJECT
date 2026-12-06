
USE complaint_db;

ALTER TABLE complaints
    ADD COLUMN IF NOT EXISTS admin_reply TEXT NULL,
    ADD COLUMN IF NOT EXISTS reply_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS deadline DATE NULL,
    ADD COLUMN IF NOT EXISTS reminder_sent TINYINT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS overdue_sent TINYINT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS is_late TINYINT DEFAULT 0;

CREATE TABLE IF NOT EXISTS notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    deadline DATE NOT NULL,
    after_deadline VARCHAR(10) DEFAULT 'late',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

UPDATE complaints SET status = 'Under Review' WHERE status IN ('Processing', 'Reviewed');
UPDATE complaints SET status = 'Resolved' WHERE status IN ('Solved', 'Replied');


ALTER TABLE admin ADD COLUMN IF NOT EXISTS role VARCHAR(10) NOT NULL DEFAULT 'admin';
UPDATE admin SET role = 'super' WHERE id = (SELECT id FROM (SELECT MIN(id) AS id FROM admin) AS first_admin);

ALTER TABLE students
    ADD COLUMN IF NOT EXISTS is_verified TINYINT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS otp_code VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS otp_expires DATETIME NULL,
    ADD COLUMN IF NOT EXISTS otp_tries TINYINT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS otp_sent_at DATETIME NULL;
