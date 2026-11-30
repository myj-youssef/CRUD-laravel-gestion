-- ============================================================================
-- SCRIPT SQL COMPLET : BASE DE DONNÉES & TABLE "personne"
-- Projet Final PHP Avancé : Architecture CRUD Orientée Objet & Sécurisée
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `tp_php`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `tp_php`;

DROP VIEW IF EXISTS `utilisateurs`;
DROP TABLE IF EXISTS `personne`;

CREATE TABLE `personne` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cin` VARCHAR(20) NOT NULL,
    `nom` VARCHAR(60) NOT NULL,
    `prenom` VARCHAR(60) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `telephone` VARCHAR(30) NOT NULL,
    `date_naissance` DATE NOT NULL,
    `moyenne_generale` DECIMAL(4,2) NOT NULL DEFAULT 10.00,
    `mention` VARCHAR(30) NOT NULL DEFAULT 'Passable',
    `cv` VARCHAR(255) DEFAULT NULL,
    `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `date_modification` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`cin`),
    UNIQUE KEY `uk_personne_id` (`id`),
    UNIQUE KEY `uk_personne_email` (`email`),
    INDEX `idx_personne_nom_prenom` (`nom`, `prenom`),
    INDEX `idx_personne_date_naissance` (`date_naissance`),
    INDEX `idx_personne_mention` (`mention`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vue de compatibilité ascendante pour les scripts interrogeant `utilisateurs`
CREATE OR REPLACE VIEW `utilisateurs` AS
SELECT
    `id`,
    `cin`,
    `nom`,
    `prenom`,
    `email`,
    `telephone`,
    `date_naissance`,
    `moyenne_generale`,
    `mention`,
    `cv` AS `fichier_cv`,
    `cv`,
    `date_creation`,
    `date_modification`
FROM `personne`;

-- Données initiales cohérentes
INSERT INTO `personne` (`cin`, `nom`, `prenom`, `email`, `telephone`, `date_naissance`, `moyenne_generale`, `mention`, `cv`) VALUES
('EE123456', 'El Alaoui', 'Youssef', 'youssef.elalaoui@example.ma', '+212653535353', '2000-01-15', 16.75, 'Très Bien', 'cv_EE123456_sample.pdf'),
('AB654321', 'Friouli', 'Sara', 'sara.friouli@example.ma', '0637482508', '2002-05-14', 14.50, 'Bien', 'cv_AB654321_sample.pdf'),
('CD987654', 'Bennani', 'Karim', 'karim.bennani@example.ma', '0612345678', '1999-11-20', 12.80, 'Assez Bien', NULL),
('BE445566', 'Chraibi', 'Salma', 'salma.chraibi@example.ma', '0661223344', '2001-03-08', 17.20, 'Très Bien', NULL),
('JT112233', 'Idrissi', 'Mehdi', 'mehdi.idrissi@example.ma', '0677889900', '1998-07-22', 11.15, 'Passable', NULL);
