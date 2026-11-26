<?php
declare(strict_types=1);

namespace Aksanti\Security;

use Aksanti\Http\HttpException;
use Aksanti\Repositories\AdminRepository;

final class Auth
{
    private AdminRepository $admins;

    public function __construct(AdminRepository $admins)
    {
        $this->admins = $admins;
    }

    public function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    public function status(): array
    {
        $admin = null;
        if (!empty($_SESSION['admin_id'])) {
            $admin = $this->admins->findById((int) $_SESSION['admin_id']);
            if ($admin === null) {
                unset($_SESSION['admin_id']);
            }
        }

        return [
            'authenticated' => $admin !== null,
            'admin' => $admin,
            'csrf_token' => $this->csrfToken(),
            'environment' => defined('APP_ENV') ? APP_ENV : 'update',
        ];
    }

    public function requireAdmin(): array
    {
        if (empty($_SESSION['admin_id'])) {
            throw new HttpException(401, 'Inicie sessão para continuar.');
        }
        $admin = $this->admins->findById((int) $_SESSION['admin_id']);
        if ($admin === null) {
            unset($_SESSION['admin_id']);
            throw new HttpException(401, 'A sessão expirou. Inicie sessão novamente.');
        }
        return $admin;
    }

    public function verifyCsrf(): void
    {
        $provided = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = (string) ($_SESSION['csrf_token'] ?? '');
        if ($provided === '' || $expected === '' || !hash_equals($expected, $provided)) {
            throw new HttpException(419, 'A sessão expirou. Actualize a página e tente novamente.');
        }
    }

    public function login(string $email, string $password): array
    {
        if (strlen($password) > 4096 || strlen($email) > 190) {
            throw new HttpException(401, 'E-mail ou palavra-passe incorrectos.');
        }
        $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            throw new HttpException(429, 'Demasiadas tentativas. Aguarde alguns minutos e tente novamente.');
        }

        $admin = $this->admins->findByEmail(mb_strtolower(trim($email), 'UTF-8'));
        if ($admin === null || !password_verify($password, $admin['password_hash'])) {
            $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['login_attempts'] = $attempts;
            if ($attempts >= 5) {
                $_SESSION['login_locked_until'] = time() + 900;
                $_SESSION['login_attempts'] = 0;
            }
            throw new HttpException(401, 'E-mail ou palavra-passe incorrectos.');
        }

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        return ['id' => (int) $admin['id'], 'name' => $admin['name'], 'email' => $admin['email']];
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parameters = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parameters['path'], $parameters['domain'], $parameters['secure'], $parameters['httponly']);
        }
        session_destroy();
    }
}
