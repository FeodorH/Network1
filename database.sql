-- Создание базы данных (если ещё не создана)
CREATE DATABASE IF NOT EXISTS `myBD` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Переключаемся на созданную БД
USE `myBD`;

-- Таблица заявок
CREATE TABLE IF NOT EXISTS `applications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fullname` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `birthdate` DATE NOT NULL,
    `gender` ENUM('male', 'female') NOT NULL,
    `bio` TEXT NOT NULL,
    `agreement` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Таблица языков программирования (справочник)
CREATE TABLE IF NOT EXISTS `languages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE INDEX `name_UNIQUE` (`name` ASC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Наполняем справочник языков
INSERT INTO `languages` (`name`) VALUES
('Pascal'), ('C'), ('C++'), ('JavaScript'), ('PHP'),
('Python'), ('Java'), ('Haskell'), ('Clojure'), ('Prolog'), ('Scala')
ON DUPLICATE KEY UPDATE `name` = `name`;

-- Таблица связи "заявка-языки"
CREATE TABLE IF NOT EXISTS `application_languages` (
    `application_id` INT UNSIGNED NOT NULL,
    `language_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`application_id`, `language_id`),
    INDEX `fk_application_languages_language_idx` (`language_id` ASC),
    CONSTRAINT `fk_application_languages_application`
        FOREIGN KEY (`application_id`)
        REFERENCES `applications` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_application_languages_language`
        FOREIGN KEY (`language_id`)
        REFERENCES `languages` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Проверяем, что всё создалось
SHOW TABLES;