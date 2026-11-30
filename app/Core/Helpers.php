<?php
declare(strict_types=1);

/**
 * Fonctions d'aide globales pour les vues et contrôleurs.
 */

if (!function_exists('e')) {
    /**
     * Échappe une chaîne pour un affichage HTML sécurisé contre les failles XSS.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('calculate_mention')) {
    /**
     * Détermine la mention académique selon la moyenne générale sur 20.
     */
    function calculate_mention(float $moyenne): string
    {
        if ($moyenne >= 16.0) {
            return 'Très Bien';
        }
        if ($moyenne >= 14.0) {
            return 'Bien';
        }
        if ($moyenne >= 12.0) {
            return 'Assez Bien';
        }
        if ($moyenne >= 10.0) {
            return 'Passable';
        }
        return 'Ajourné';
    }
}

if (!function_exists('mention_badge_class')) {
    /**
     * Retourne la classe CSS associée à une mention académique.
     */
    function mention_badge_class(string $mention): string
    {
        return match ($mention) {
            'Très Bien'  => 'badge-mention-tb',
            'Bien'       => 'badge-mention-b',
            'Assez Bien' => 'badge-mention-ab',
            'Passable'   => 'badge-mention-p',
            default      => 'badge-mention-aj',
        };
    }
}

if (!function_exists('redirect')) {
    /**
     * Effectue une redirection HTTP propre et arrête le script.
     *
     * @return never
     */
    function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
