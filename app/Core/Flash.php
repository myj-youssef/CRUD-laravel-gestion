<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Gestionnaire de notifications éphémères (Flash Messages) en session.
 */
final class Flash
{
    private const SESSION_KEY = 'flash_messages';

    /**
     * Ajoute un message flash ('success', 'danger', 'warning', 'info').
     */
    public static function set(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION[self::SESSION_KEY] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    /**
     * Récupère et consomme le message flash en attente.
     *
     * @return array{type: string, message: string}|null
     */
    public static function get(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION[self::SESSION_KEY]) && is_array($_SESSION[self::SESSION_KEY])) {
            $flash = $_SESSION[self::SESSION_KEY];
            unset($_SESSION[self::SESSION_KEY]);
            return $flash;
        }
        return null;
    }
}
