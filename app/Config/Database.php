<?php
declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;

/**
 * Gestionnaire de connexion PDO (Singleton) avec vérification et migration automatique du schéma.
 */
final class Database
{
    private static ?PDO $instance = null;
    private static bool $schemaChecked = false;

    private function __construct() {}

    /**
     * Retourne l'instance active de connexion PDO.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Tentative de création automatique de la base si elle n'existe pas encore
                if ((int) $e->getCode() === 1049 || str_contains($e->getMessage(), 'Unknown database')) {
                    self::$instance = self::createDatabaseAndConnect($options);
                } else {
                    self::renderConnectionError($e);
                }
            }
        }

        if (!self::$schemaChecked && self::$instance !== null) {
            self::ensureSchema(self::$instance);
            self::$schemaChecked = true;
        }

        return self::$instance;
    }

    /**
     * Crée automatiquement la base `tp_php` si elle est absente sur le serveur MySQL local.
     */
    private static function createDatabaseAndConnect(array $options): PDO
    {
        try {
            $rootDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
            $pdo = new PDO($rootDsn, DB_USER, DB_PASS, $options);
            $dbNameQuoted = '`' . str_replace('`', '``', DB_NAME) . '`';
            $pdo->exec("CREATE DATABASE IF NOT EXISTS {$dbNameQuoted} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE {$dbNameQuoted}");
            return $pdo;
        } catch (PDOException $e) {
            self::renderConnectionError($e);
        }
    }

    /**
     * Garantit que la table `personne` et ses colonnes académiques existent (auto-migration douce).
     */
    private static function ensureSchema(PDO $pdo): void
    {
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `personne` (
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
                    UNIQUE KEY `uk_personne_email` (`email`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // Vérification des colonnes pour mise à niveau transparente d'une ancienne table `personne`
            $columnsStmt = $pdo->query("SHOW COLUMNS FROM `personne`");
            $existingColumns = array_column($columnsStmt->fetchAll(), 'Field');

            if (!in_array('id', $existingColumns, true)) {
                $pdo->exec("ALTER TABLE `personne` ADD COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE FIRST");
            }
            if (!in_array('moyenne_generale', $existingColumns, true)) {
                $pdo->exec("ALTER TABLE `personne` ADD COLUMN `moyenne_generale` DECIMAL(4,2) NOT NULL DEFAULT 12.00 AFTER `date_naissance`");
            }
            if (!in_array('mention', $existingColumns, true)) {
                $pdo->exec("ALTER TABLE `personne` ADD COLUMN `mention` VARCHAR(30) NOT NULL DEFAULT 'Assez Bien' AFTER `moyenne_generale`");
            }
            if (!in_array('cv', $existingColumns, true) && in_array('fichier_cv', $existingColumns, true)) {
                $pdo->exec("ALTER TABLE `personne` CHANGE COLUMN `fichier_cv` `cv` VARCHAR(255) DEFAULT NULL");
            }
        } catch (PDOException $e) {
            error_log('Avertissement migration schéma : ' . $e->getMessage());
        }
    }

    /**
     * Affiche un message d'erreur propre sans divulguer d'informations sensibles.
     *
     * @return never
     */
    private static function renderConnectionError(PDOException $e): void
    {
        error_log('Erreur de connexion BDD : ' . $e->getMessage());
        http_response_code(500);
        die("<div style='font-family:system-ui,-apple-system,sans-serif; padding:28px; color:#991b1b; background:#fef2f2; border:1px solid #fecaca; border-radius:12px; margin:40px auto; max-width:640px; box-shadow:0 10px 25px rgba(0,0,0,0.05);'>
                <h2 style='margin-top:0;'>Erreur de connexion à la base de données</h2>
                <p style='line-height:1.6;'>Impossible d'établir la connexion avec le serveur MySQL. Veuillez vérifier que MySQL est démarré (XAMPP / WAMP / Laragon) et que les paramètres dans <code>app/bootstrap.php</code> sont corrects.</p>
                <p style='font-size:0.9rem; color:#7f1d1d; margin-bottom:0;'>Base cible : <strong>" . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . "</strong> sur <strong>" . htmlspecialchars(DB_HOST . ':' . DB_PORT, ENT_QUOTES, 'UTF-8') . "</strong></p>
             </div>");
    }
}
