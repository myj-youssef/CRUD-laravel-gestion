<?php
declare(strict_types=1);

/**
 * Point d'entrée de configuration ( rétrocompatible avec l'architecture TP07 )
 * Charge le bootstrap orienté objet et expose `$pdo` ainsi que les fonctions utilitaires.
 */

require_once __DIR__ . '/app/bootstrap.php';

use App\Config\Database;

$pdo = Database::getConnection();

require_once __DIR__ . '/functions.php';
