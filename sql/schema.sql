-- Drop & create (for dev)
DROP TABLE IF EXISTS message_logs;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE jobs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  company VARCHAR(200) NOT NULL,
  location VARCHAR(120) NOT NULL,
  is_remote TINYINT(1) NOT NULL DEFAULT 0,
  job_type ENUM('full-time','part-time','internship','contract') NOT NULL DEFAULT 'full-time',
  min_experience INT NOT NULL DEFAULT 0,         -- required experience (years)
  salary_min INT DEFAULT NULL,                   -- monthly INR min
  salary_max INT DEFAULT NULL,                   -- monthly INR max
  skills TEXT,                                   -- comma-separated skills
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (location),
  INDEX (job_type),
  INDEX (min_experience)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE message_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  role ENUM('user','bot') NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
