-- Run this in phpMyAdmin if admit_cards table doesn't exist or has issues
CREATE TABLE IF NOT EXISTS admit_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL UNIQUE,
    applicant_id INT NOT NULL,
    roll_number VARCHAR(30) UNIQUE,
    exam_date DATE NULL,
    exam_time VARCHAR(50) NULL,
    exam_center VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (application_id),
    KEY (applicant_id)
);
