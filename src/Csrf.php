<?php
declare(strict_types=1);

namespace PharmaSync;

/** CSRF protection: every form carries a token that is checked on POST (NFR-02). */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verify(?string $submitted): bool
    {
        $expected = $_SESSION['csrf'] ?? '';
        return is_string($submitted) && $expected !== '' && hash_equals($expected, $submitted);
    }
}
