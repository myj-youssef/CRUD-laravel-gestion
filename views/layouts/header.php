<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Flash;

$flash = Flash::get();
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? APP_NAME) ?> — CRUD PHP Avancé</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <div class="app-shell">
        <header class="topbar">
            <div class="topbar-brand">
                <a href="index.php" class="brand-link">
                    <span class="brand-icon">🎓</span>
                    <div>
                        <span class="brand-title">Portail Académique &amp; RH</span>
                        <span class="brand-subtitle">Architecture PHP Avancé (PDO • MVC • Sécurité CSRF)</span>
                    </div>
                </a>
            </div>
            <nav class="topbar-nav">
                <a href="index.php" class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>">
                    📋 Annuaire
                </a>
                <a href="ajouter.php" class="nav-link <?= $currentScript === 'ajouter.php' ? 'active' : '' ?>">
                    ➕ Nouveau Dossier
                </a>
                <a href="graphe.php" class="nav-link <?= $currentScript === 'graphe.php' ? 'active' : '' ?>">
                    📊 Statistiques &amp; Graphes
                </a>
                <a href="export.php" class="nav-link" title="Exporter la liste en CSV (Excel)">
                    📥 Export CSV
                </a>
            </nav>
        </header>

        <main class="page">
            <?php if ($flash !== null): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                    <span class="alert-icon">
                        <?php if ($flash['type'] === 'success'): ?>✅
                        <?php elseif ($flash['type'] === 'danger'): ?>⚠️
                        <?php elseif ($flash['type'] === 'warning'): ?>🔔
                        <?php else: ?>ℹ️<?php endif; ?>
                    </span>
                    <div class="alert-content"><?= e($flash['message']) ?></div>
                </div>
            <?php endif; ?>
