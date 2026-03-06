-- 1. Education table এ PhD level add করো
ALTER TABLE education MODIFY COLUMN level ENUM('SSC','HSC','Graduation','Masters','PhD') NOT NULL;

-- 2. Experience table তৈরি করো
CREATE TABLE IF NOT EXISTS experience (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    organization VARCHAR(255),
    designation VARCHAR(150),
    department VARCHAR(150),
    from_date DATE NULL,
    to_date DATE NULL,
    responsibilities TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (applicant_id)
);

-- 3. Publication table তৈরি করো
CREATE TABLE IF NOT EXISTS publication (
    id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT NOT NULL,
    title TEXT,
    type VARCHAR(100),
    year INT NULL,
    publisher VARCHAR(255),
    doi VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY (applicant_id)
);
