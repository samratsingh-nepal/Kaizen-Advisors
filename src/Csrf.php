<?php
declare(strict_types=1);

class Csrf
{
    private const TOKEN_KEY = '_csrf_token';
    private const TOKEN_LENGTH = 32;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Generate (or return existing) CSRF token for the session.
     */
    public function getToken(): string
    {
        if (empty($_SESSION[self::TOKEN_KEY])) {
            $_SESSION[self::TOKEN_KEY] = bin2hex(random_bytes(self::TOKEN_LENGTH));
        }
        return $_SESSION[self::TOKEN_KEY];
    }

    /**
     * Render a hidden input field containing the token.
     */
    public function field(): string
    {
        $token = htmlspecialchars($this->getToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    /**
     * Validate a token submitted via POST or a custom header.
     * Throws on failure so callers can catch and handle it.
     */
    public function validate(?string $submittedToken = null): void
    {
        $token = $submittedToken
            ?? $_POST[self::TOKEN_KEY]
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

        if (
            empty($token)
            || empty($_SESSION[self::TOKEN_KEY])
            || !hash_equals($_SESSION[self::TOKEN_KEY], $token)
        ) {
            http_response_code(403);
            throw new \RuntimeException('CSRF validation failed.');
        }
    }

    /**
     * Rotate the token (call after each state-changing request).
     */
    public function rotate(): string
    {
        $_SESSION[self::TOKEN_KEY] = bin2hex(random_bytes(self::TOKEN_LENGTH));
        return $_SESSION[self::TOKEN_KEY];
    }
}