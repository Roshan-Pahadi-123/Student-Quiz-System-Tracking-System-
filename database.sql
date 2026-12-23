-- Import this file in phpMyAdmin. WARNING: it replaces any existing quiz_system database.
DROP DATABASE IF EXISTS quiz_system;
CREATE DATABASE quiz_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quiz_system;
CREATE TABLE users (user_id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(100) NOT NULL, email VARCHAR(120) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, role ENUM('admin','teacher','student') NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME) ENGINE=InnoDB;
CREATE TABLE classes (class_id INT AUTO_INCREMENT PRIMARY KEY, class_name VARCHAR(60) NOT NULL, teacher_id INT NOT NULL,
 FOREIGN KEY (teacher_id) REFERENCES users(user_id)) ENGINE=InnoDB;
CREATE TABLE class_students (class_id INT NOT NULL, student_id INT NOT NULL, PRIMARY KEY (class_id, student_id),
 FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE, FOREIGN KEY (student_id) REFERENCES users(user_id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE questions (question_id INT AUTO_INCREMENT PRIMARY KEY, created_by INT NOT NULL, subject VARCHAR(60) NOT NULL, topic VARCHAR(100),
 question_text TEXT NOT NULL, difficulty ENUM('easy','medium','hard') NOT NULL DEFAULT 'easy', marks DECIMAL(4,1) NOT NULL DEFAULT 1,
 explanation TEXT, is_deleted TINYINT(1) NOT NULL DEFAULT 0, FOREIGN KEY (created_by) REFERENCES users(user_id)) ENGINE=InnoDB;
CREATE TABLE options (option_id INT AUTO_INCREMENT PRIMARY KEY, question_id INT NOT NULL, option_text VARCHAR(500) NOT NULL, is_correct TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY (question_id) REFERENCES questions(question_id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE quizzes (quiz_id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, instructions TEXT, class_id INT NOT NULL, created_by INT NOT NULL,
 duration_min INT NOT NULL, start_time DATETIME NOT NULL, end_time DATETIME NOT NULL, max_attempts INT NOT NULL DEFAULT 1, shuffle TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY (class_id) REFERENCES classes(class_id), FOREIGN KEY (created_by) REFERENCES users(user_id)) ENGINE=InnoDB;
CREATE TABLE quiz_questions (quiz_id INT NOT NULL, question_id INT NOT NULL, PRIMARY KEY (quiz_id, question_id),
 FOREIGN KEY (quiz_id) REFERENCES quizzes(quiz_id) ON DELETE CASCADE, FOREIGN KEY (question_id) REFERENCES questions(question_id)) ENGINE=InnoDB;
CREATE TABLE attempts (attempt_id INT AUTO_INCREMENT PRIMARY KEY, quiz_id INT NOT NULL, student_id INT NOT NULL, started_at DATETIME NOT NULL,
 submitted_at DATETIME, score DECIMAL(5,1), status ENUM('in_progress','submitted') NOT NULL DEFAULT 'in_progress',
 FOREIGN KEY (quiz_id) REFERENCES quizzes(quiz_id), FOREIGN KEY (student_id) REFERENCES users(user_id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE answers (answer_id INT AUTO_INCREMENT PRIMARY KEY, attempt_id INT NOT NULL, question_id INT NOT NULL, option_id INT NOT NULL, is_correct TINYINT(1),
 UNIQUE (attempt_id, question_id), FOREIGN KEY (attempt_id) REFERENCES attempts(attempt_id) ON DELETE CASCADE,
 FOREIGN KEY (question_id) REFERENCES questions(question_id), FOREIGN KEY (option_id) REFERENCES options(option_id)) ENGINE=InnoDB;
CREATE TABLE activity (activity_id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, event VARCHAR(150) NOT NULL, created_at DATETIME NOT NULL,
 FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE settings (name VARCHAR(40) PRIMARY KEY, value VARCHAR(100) NOT NULL) ENGINE=InnoDB;

-- Sample data. Admin and students B-E use password123. The teacher and Student A use the credentials noted below.
INSERT INTO users (full_name,email,password_hash,role,created_at) VALUES
('Admin','admin@example.com','$2y$10$JgwOb.2g3U93IPM.yZ39H.qmkRCUFVEUy8NWUwjLtmDxfiXsDaaei','admin',NOW()),
('Teacher','teacher@gmail.com','$2y$12$G61RQbfYQNdTzJGzHnsqnuynirPTTEGzl9ZCNUpI5k5qgGpRPzMGW','teacher',NOW()),
('Student A','student.a@gmail.com','$2y$12$ICHCJ50XP8PqTS49Or469e0HgSp6eSUyyGiIRZ9XWIpy8FeiEcYq2','student',NOW()),
('Student B','student.b@example.com','$2y$10$JgwOb.2g3U93IPM.yZ39H.qmkRCUFVEUy8NWUwjLtmDxfiXsDaaei','student',NOW()),
('Student C','student.c@example.com','$2y$10$JgwOb.2g3U93IPM.yZ39H.qmkRCUFVEUy8NWUwjLtmDxfiXsDaaei','student',NOW()),
('Student D','student.d@example.com','$2y$10$JgwOb.2g3U93IPM.yZ39H.qmkRCUFVEUy8NWUwjLtmDxfiXsDaaei','student',NOW()),
('Student E','student.e@example.com','$2y$10$JgwOb.2g3U93IPM.yZ39H.qmkRCUFVEUy8NWUwjLtmDxfiXsDaaei','student',NOW());
INSERT INTO classes (class_name,teacher_id) VALUES ('Class 8 - A',2);
INSERT INTO class_students VALUES (1,3),(1,4),(1,5),(1,6),(1,7);
INSERT INTO questions (created_by,subject,topic,question_text) VALUES (2,'Science','Plant cell','Which part of the plant cell contains chlorophyll?');
INSERT INTO options (question_id,option_text,is_correct) VALUES (1,'Nucleus',0),(1,'Chloroplast',1),(1,'Mitochondrion',0),(1,'Cell wall',0);
INSERT INTO questions (created_by,subject,topic,question_text) VALUES (2,'Mathematics','Fractions','What is the value of 1/2 + 1/4?');
INSERT INTO options (question_id,option_text,is_correct) VALUES (2,'1/6',0),(2,'2/6',0),(2,'3/4',1),(2,'1/8',0);
INSERT INTO questions (created_by,subject,topic,question_text) VALUES (2,'English','Grammar','Choose the correct past tense of the verb "go".');
INSERT INTO options (question_id,option_text,is_correct) VALUES (3,'Goed',0),(3,'Went',1),(3,'Gone',0),(3,'Going',0);
INSERT INTO questions (created_by,subject,topic,question_text) VALUES (2,'Computer','Hardware','Which device is used to display output from a computer?');
INSERT INTO options (question_id,option_text,is_correct) VALUES (4,'Keyboard',0),(4,'Mouse',0),(4,'Monitor',1),(4,'Scanner',0);
INSERT INTO questions (created_by,subject,topic,question_text) VALUES (2,'Social Studies','Geography','True or false: Mount Everest is located in Nepal and China.');
INSERT INTO options (question_id,option_text,is_correct) VALUES (5,'True',1),(5,'False',0);
INSERT INTO questions (created_by,subject,topic,question_text) VALUES (2,'Computer','Databases','Which language is used to query a relational database?');
INSERT INTO options (question_id,option_text,is_correct) VALUES (6,'HTML',0),(6,'SQL',1),(6,'CSS',0),(6,'PNG',0);
INSERT INTO quizzes (title,instructions,class_id,created_by,duration_min,start_time,end_time,max_attempts,shuffle)
 VALUES ('General Practice','Answer all questions. There is no negative marking.',1,2,10,NOW() - INTERVAL 1 DAY,NOW() + INTERVAL 7 DAY,1,1);
INSERT INTO quiz_questions VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6);
