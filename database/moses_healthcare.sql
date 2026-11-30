-- Moses Healthcare Facility Management System
-- Import with phpMyAdmin (Import tab) or: mysql -u root < moses_healthcare.sql

CREATE DATABASE IF NOT EXISTS `moses_healthcare`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `moses_healthcare`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `appointments`;
DROP TABLE IF EXISTS `doctors`;
DROP TABLE IF EXISTS `patients`;
DROP TABLE IF EXISTS `specialties`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- users: every account (patient, doctor, admin)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- specialties: medical specialties managed by the admin
CREATE TABLE `specialties` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_specialties_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- patients: profile data for users with role = patient
CREATE TABLE `patients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `date_of_birth` DATE NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patients_user` (`user_id`),
  CONSTRAINT `fk_patients_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- doctors: profile, specialty and availability for role = doctor
CREATE TABLE `doctors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `specialty_id` INT UNSIGNED NOT NULL,
  `bio` VARCHAR(255) DEFAULT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `available_days` VARCHAR(40) NOT NULL DEFAULT 'Mon,Tue,Wed,Thu,Fri',
  `start_time` TIME NOT NULL DEFAULT '08:00:00',
  `end_time` TIME NOT NULL DEFAULT '17:00:00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctors_user` (`user_id`),
  KEY `idx_doctors_specialty` (`specialty_id`),
  CONSTRAINT `fk_doctors_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_doctors_specialty` FOREIGN KEY (`specialty_id`) REFERENCES `specialties` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- appointments: links a patient to a doctor
CREATE TABLE `appointments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `reason` VARCHAR(500) NOT NULL,
  `status` ENUM('pending','confirmed','declined','cancelled') NOT NULL DEFAULT 'pending',
  `doctor_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appt_patient` (`patient_id`),
  KEY `idx_appt_doctor_slot` (`doctor_id`,`appointment_date`,`appointment_time`),
  CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data
-- Admin   : admin@moseshealthcare.com   / Admin@123
-- Doctors : dr.mwangi@moseshealthcare.com, dr.achieng@moseshealthcare.com / Doctor@123
-- Patient : patient@example.com         / Patient@123
INSERT INTO `specialties` (`id`,`name`) VALUES
 (1,'General Medicine'),(2,'Pediatrics'),(3,'Cardiology'),(4,'Dermatology'),
 (5,'Gynecology'),(6,'Orthopedics'),(7,'Dentistry');

INSERT INTO `users` (`id`,`full_name`,`email`,`phone`,`password`,`role`) VALUES
 (1,'System Administrator','admin@moseshealthcare.com','0700000001','$2y$12$ErCyrE4kWe2a3ynEE43PTug1T1I2CIf6trbpxmJ8pt4ubPDtU.yqq','admin'),
 (2,'Dr. Peter Mwangi','dr.mwangi@moseshealthcare.com','0700000002','$2y$12$nITeg727QEssGRgtdIqbu.7mMfbAOmopgGUzYYpKcKtaTqgOqc4By','doctor'),
 (3,'Dr. Grace Achieng','dr.achieng@moseshealthcare.com','0700000003','$2y$12$nITeg727QEssGRgtdIqbu.7mMfbAOmopgGUzYYpKcKtaTqgOqc4By','doctor'),
 (4,'Jane Wanjiru','patient@example.com','0711000000','$2y$12$qK70Z2lrvunp..cz6LmgLOt7KuetEu5aBOnPDEyKSCxCyd1wMUY1i','patient');

INSERT INTO `doctors` (`user_id`,`specialty_id`,`bio`,`is_available`,`available_days`,`start_time`,`end_time`) VALUES
 (2,1,'General practitioner with 10 years of experience.',1,'Mon,Tue,Wed,Thu,Fri','08:00:00','17:00:00'),
 (3,2,'Paediatrician caring for infants and children.',1,'Mon,Wed,Fri','09:00:00','15:00:00');

INSERT INTO `patients` (`user_id`,`date_of_birth`,`gender`,`address`) VALUES
 (4,'1995-04-12','Female','Nakuru, Kenya');