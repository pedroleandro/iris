CREATE TABLE users (
                       id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                       name VARCHAR(120) NOT NULL,
                       email VARCHAR(160) NOT NULL UNIQUE,
                       cpf CHAR(11) NULL UNIQUE,
                       password_hash VARCHAR(255) NOT NULL,
                       role ENUM('admin','operator') NOT NULL DEFAULT 'operator',
                       is_active TINYINT(1) NOT NULL DEFAULT 1,
                       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                       updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE classes (
                         id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                         code VARCHAR(30) NOT NULL UNIQUE,
                         name VARCHAR(160) NOT NULL,
                         teacher VARCHAR(160) NULL,
                         start_date DATE NULL,
                         end_date DATE NULL,
                         table_color ENUM('blue','orange') NULL,
                         created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                         updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE students (
                          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                          class_id INT UNSIGNED NOT NULL,
                          enrollment VARCHAR(30) NOT NULL,
                          position SMALLINT UNSIGNED NULL,
                          name VARCHAR(160) NOT NULL,
                          search_name VARCHAR(160) NOT NULL,
                          cpf CHAR(11) NULL,
                          delivered_at DATETIME NULL,
                          delivered_by INT UNSIGNED NULL,
                          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                          UNIQUE KEY uq_class_enrollment (class_id, enrollment),
                          KEY idx_cpf (cpf),
                          KEY idx_search_name (search_name),
                          KEY idx_delivered (delivered_at),
                          CONSTRAINT fk_students_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                          CONSTRAINT fk_students_user FOREIGN KEY (delivered_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE delivery_logs (
                               id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                               student_id INT UNSIGNED NOT NULL,
                               user_id INT UNSIGNED NOT NULL,
                               action ENUM('delivered','undone') NOT NULL,
                               ip_address VARCHAR(45) NULL,
                               created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                               CONSTRAINT fk_logs_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                               CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
                                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                                login VARCHAR(160) NOT NULL,
                                ip_address VARCHAR(45) NOT NULL,
                                attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                KEY idx_login_attempts (login, ip_address, attempted_at)
) ENGINE=InnoDB;