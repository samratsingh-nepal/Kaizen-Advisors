<?php
declare(strict_types=1);

class Auth
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Attempt login. Returns true on success, false on failure.
     */
    public function login(string $email, string $password): bool
    {
        $stmt = $this->db->prepareAndExecute(
            'SELECT id, company_name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1',
            [strtolower(trim($email))]
        );
        $user = $stmt->fetch();

        if (!$user || !$user['is_active']) {
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        // Rehash if needed
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $this->db->prepareAndExecute(
                'UPDATE users SET password_hash = ? WHERE id = ?',
                [$newHash, $user['id']]
            );
        }

        // Update last_login
        $this->db->prepareAndExecute(
            'UPDATE users SET last_login = NOW() WHERE id = ?',
            [$user['id']]
        );

        // Store session
        session_regenerate_id(true);
        $_SESSION['user_id']      = $user['id'];
        $_SESSION['company_name'] = $user['company_name'];
        $_SESSION['email']        = $user['email'];
        $_SESSION['role']         = $user['role'];

        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }

    public function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public function getRole(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    public function getUserId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public function getUser(): array
    {
        return [
            'id'           => $_SESSION['user_id']      ?? null,
            'company_name' => $_SESSION['company_name'] ?? '',
            'email'        => $_SESSION['email']        ?? '',
            'role'         => $_SESSION['role']         ?? '',
        ];
    }

    /**
     * Enforce minimum role. Redirects if not met.
     * Role hierarchy: admin > client
     */
    public function checkRole(string $minRole): void
    {
        if (!$this->isLoggedIn()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }

        $hierarchy = ['client' => 1, 'admin' => 2];
        $userLevel = $hierarchy[$_SESSION['role']] ?? 0;
        $minLevel  = $hierarchy[$minRole] ?? 99;

        if ($userLevel < $minLevel) {
            http_response_code(403);
            echo '<h1>403 – Forbidden</h1>';
            exit;
        }
    }

    /**
     * Require admin role – shorthand.
     */
    public function requireAdmin(): void
    {
        $this->checkRole('admin');
    }

    /**
     * Require client (or better) role.
     */
    public function requireClient(): void
    {
        $this->checkRole('client');
    }
}