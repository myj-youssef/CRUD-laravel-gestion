<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Protection contre les attaques Cross-Site Request Forgery (CSRF).
 */
final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * Génère ou retourne le jeton CSRF de la session active.
     */
    public static function token(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION[self::SESSION_KEY];
    }

    /**
     * Vérifie la validité du jeton CSRF soumis.
     */
    public static function verify(?string $submittedToken): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION[self::SESSION_KEY]) || empty($submittedToken)) {
            return false;
        }
        return hash_equals((string) $_SESSION[self::SESSION_KEY], $submittedToken);
    }

    /**
     * Génère directement le champ HTML caché `<input type="hidden" name="csrf_token" ...>`.
     */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }
}
