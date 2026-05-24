CREATE DATABASE IF NOT EXISTS smart_library_system;
USE smart_library_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS borrow_records;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS authors;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  matric_no VARCHAR(60) DEFAULT NULL UNIQUE,
  department VARCHAR(120) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','student') NOT NULL DEFAULT 'student',
  profile_image VARCHAR(255) NOT NULL DEFAULT 'default-user.png',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE authors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL UNIQUE,
  bio TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(220) NOT NULL,
  category_id INT NOT NULL,
  author_id INT NOT NULL,
  isbn VARCHAR(50) NOT NULL UNIQUE,
  shelf_code VARCHAR(60) DEFAULT NULL,
  publication_year INT DEFAULT NULL,
  total_copies INT NOT NULL DEFAULT 1,
  available_copies INT NOT NULL DEFAULT 1,
  description TEXT,
  cover_image VARCHAR(255) NOT NULL DEFAULT 'default-book.jpg',
  book_condition ENUM('good','damaged','lost') NOT NULL DEFAULT 'good',
  availability_status ENUM('available','reserved','unavailable') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_books_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_books_author FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE RESTRICT
);

CREATE TABLE borrow_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  book_id INT NOT NULL,
  borrowed_at DATE NOT NULL,
  due_date DATE NOT NULL,
  returned_at DATE DEFAULT NULL,
  fine_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  fine_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
  payment_status ENUM('paid','part-paid','unpaid') NOT NULL DEFAULT 'paid',
  status ENUM('borrowed','returned') NOT NULL DEFAULT 'borrowed',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_borrow_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_borrow_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
);

CREATE TABLE reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  book_id INT NOT NULL,
  reserved_at DATE NOT NULL,
  status ENUM('active','fulfilled','cancelled') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reservation_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
);

CREATE TABLE system_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(120) NOT NULL UNIQUE,
  setting_value VARCHAR(120) NOT NULL
);

CREATE TABLE activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actor_id INT DEFAULT NULL,
  actor_role VARCHAR(30) NOT NULL,
  action_type VARCHAR(80) NOT NULL,
  details TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO system_settings (setting_key, setting_value) VALUES
('borrow_limit', '3'),
('borrow_days', '7'),
('fine_per_day', '100');

INSERT INTO users (full_name, email, matric_no, department, password, role, profile_image) VALUES
('System Administrator', 'admin@smartlibrary.com', 'ADMIN001', 'Library Unit', '$2y$12$8bjhxcGaLAiWw/aOXcG1Xu8KcNA5gqEdgHYPRZtDiuQ9Q80KNAPrS', 'admin', 'default-user.png'),
('Amina Yusuf', 'amina@student.com', 'R2024/620/101', 'Computer Science', '$2y$12$8bjhxcGaLAiWw/aOXcG1Xu8KcNA5gqEdgHYPRZtDiuQ9Q80KNAPrS', 'student', 'default-user.png'),
('Daniel Okafor', 'daniel@student.com', 'R2024/620/102', 'Computer Science', '$2y$12$8bjhxcGaLAiWw/aOXcG1Xu8KcNA5gqEdgHYPRZtDiuQ9Q80KNAPrS', 'student', 'default-user.png');

INSERT INTO categories (name, description) VALUES
('Computer Science', 'Programming, databases, software engineering, networking, and computing texts'),
('Research Methods', 'Project writing, methodology, academic communication, and research design'),
('Engineering', 'Engineering analysis, mechanics, electrical principles, and technical books'),
('General Knowledge', 'Leadership, management, and self-development materials'),
('Mathematics', 'Statistics, quantitative methods, and related mathematical resources');

INSERT INTO authors (name, bio) VALUES
('C.J. Date', 'Known for foundational database systems texts'),
('Louis Cohen', 'Academic writer on research methodology'),
('Jon Duckett', 'Known for approachable web development books'),
('Andrew S. Tanenbaum', 'Author of major networking and systems texts'),
('Peter G. Northouse', 'Leadership and management author'),
('Deborah J. Rumsey', 'Statistics author'),
('John W. Creswell', 'Research design and methodology scholar'),
('Allan R. Hambley', 'Engineering principles author'),
('Luke Welling', 'PHP and MySQL practitioner'),
('Ian Sommerville', 'Software engineering author'),
('Thomas H. Cormen', 'Co-author of the leading algorithms textbook'),
('Stuart Russell', 'AI researcher and author of the standard AI text'),
('James Stewart', 'Renowned calculus and mathematics author'),
('Dave Chaffey', 'Digital marketing and e-commerce expert'),
('William Stallings', 'Prolific author on networking, OS, and security topics'),
('Eric Matthes', 'Python educator and crash course author');

INSERT INTO books (title, category_id, author_id, isbn, shelf_code, publication_year, total_copies, available_copies, description, cover_image, book_condition, availability_status) VALUES
('Introduction to Database Systems', 1, 1, '9780133970777', 'CS-DB-101', 2019, 5, 5, 'A foundational textbook on database design, relational models, and data integrity.', 'cover_database_systems.png', 'good', 'available'),
('Research Methods in Education', 2, 2, '9780415583367', 'RM-201', 2018, 4, 4, 'A practical guide to methodology, data collection, and academic investigation.', 'cover_research_methods.png', 'good', 'available'),
('Modern Web Development', 1, 3, '9781118008188', 'CS-WEB-111', 2020, 6, 6, 'Introduces HTML, CSS, JavaScript, and interface development.', 'cover_web_development.png', 'good', 'available'),
('Computer Networking Essentials', 1, 4, '9780133546125', 'CS-NET-205', 2017, 4, 4, 'Covers networking models, protocols, routing, and practical communication systems.', 'cover_networking.png', 'good', 'available'),
('Leadership and Management in Practice', 4, 5, '9781506362311', 'GK-LEAD-320', 2021, 3, 3, 'Leadership concepts, organizational behaviour, and practical management strategies.', 'cover_leadership.png', 'good', 'available'),
('Statistics for Beginners', 5, 6, '9781119293521', 'MTH-STAT-130', 2019, 3, 3, 'Simple explanations of statistics for academic work and data interpretation.', 'cover_statistics.png', 'good', 'available'),
('Academic Writing and Research Projects', 2, 7, '9781452216864', 'RM-AWR-212', 2020, 4, 4, 'Supports thesis writing, project structure, and reporting.', 'cover_academic_writing.png', 'good', 'available'),
('Electrical Engineering Principles', 3, 8, '9780134484143', 'ENG-EE-104', 2018, 3, 2, 'Explains electrical engineering principles and circuit fundamentals.', 'cover_electrical_engineering.png', 'damaged', 'available'),
('PHP and MySQL Web Projects', 1, 9, '9780672329166', 'CS-PHP-309', 2016, 5, 5, 'A practical guide for building web applications with PHP and MySQL.', 'cover_php_mysql.png', 'good', 'available'),
('Software Engineering', 1, 10, '9780137035151', 'CS-SE-401', 2021, 5, 5, 'A comprehensive text on software processes, design, testing, and maintenance.', 'cover_software_engineering.png', 'good', 'available'),
('Data Structures and Algorithms', 1, 11, '9780262033848', 'CS-DSA-110', 2022, 4, 4, 'The definitive guide to algorithms, complexity analysis, and efficient data organisation for computing students.', 'cover_data_structures.png', 'good', 'available'),
('Artificial Intelligence: A Modern Approach', 1, 12, '9780134610993', 'CS-AI-220', 2021, 3, 3, 'The standard reference for AI concepts including search, learning, reasoning, and neural networks.', 'cover_artificial_intelligence.png', 'good', 'available'),
('Operating Systems: Design and Implementation', 1, 4, '9780131429383', 'CS-OS-150', 2019, 4, 4, 'Explores process management, memory, file systems, and OS architecture with practical examples.', 'cover_operating_systems.png', 'good', 'available'),
('Calculus: Early Transcendentals', 5, 13, '9781285741550', 'MTH-CAL-102', 2020, 5, 5, 'Covers limits, derivatives, integrals, and series with real-world applications and clear explanations.', 'cover_calculus.png', 'good', 'available'),
('Digital Marketing Strategies', 4, 14, '9781292241579', 'GK-DM-340', 2022, 3, 3, 'Comprehensive guide to SEO, social media marketing, analytics, and online brand building.', 'cover_digital_marketing.png', 'good', 'available'),
('Cybersecurity Fundamentals', 1, 15, '9780134794105', 'CS-SEC-260', 2021, 4, 4, 'Covers cryptography, network security, access control, and modern threat landscapes.', 'cover_cybersecurity.png', 'good', 'available');

INSERT INTO borrow_records (user_id, book_id, borrowed_at, due_date, returned_at, fine_amount, fine_paid, payment_status, status) VALUES
(2, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 5 DAY), INTERVAL 7 DAY), NULL, 0, 0, 'paid', 'borrowed'),
(2, 2, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 12 DAY), INTERVAL 7 DAY), NULL, 500, 0, 'unpaid', 'borrowed'),
(3, 4, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 20 DAY), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), 700, 700, 'paid', 'returned');

UPDATE books SET available_copies = total_copies - 1 WHERE id IN (1, 2, 4);

INSERT INTO reservations (user_id, book_id, reserved_at, status) VALUES
(3, 2, CURDATE(), 'active'),
(2, 8, CURDATE(), 'active');

UPDATE books SET availability_status = 'reserved' WHERE id IN (2, 8);

INSERT INTO activity_logs (actor_id, actor_role, action_type, details) VALUES
(1, 'admin', 'SYSTEM_SETUP', 'Initial upgraded smart library schema imported'),
(2, 'student', 'BORROW_BOOK', 'Borrowed Introduction to Database Systems'),
(2, 'student', 'BORROW_BOOK', 'Borrowed Research Methods in Education'),
(3, 'student', 'RESERVE_BOOK', 'Reserved Research Methods in Education');
