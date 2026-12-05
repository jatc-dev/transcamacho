<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Models\Usuario;
use App\Security\LoginThrottle;

class AuthController extends Controller
{
    public function login(): void
    {
        if (!empty($_SESSION['id_usuario'])) {
            $this->redirect('/panel');
        }
        echo $this->render('auth/login', ['csrf_token' => $this->csrfToken()]);
    }

    public function authenticate(): void
    {
        $usuario = trim((string) ($this->input('usuario') ?? ''));
        $password = (string) ($this->input('password') ?? '');

        $csrf = (string) ($this->input('csrf_token') ?? '');
        if (!$this->validateCsrf($csrf)) {
            http_response_code(400);
            echo $this->render('auth/error', ['message' => 'Token CSRF inválido.']);
            return;
        }

        if ($usuario === '' || $password === '') {
            echo $this->render('auth/login', [
                'csrf_token' => $this->csrfToken(),
                'error' => 'Debe llenar todos los campos',
            ]);
            return;
        }

        $throttle = $_SESSION['login_throttle'] ?? [];
        if (LoginThrottle::isLocked($throttle, time())) {
            echo $this->render('auth/login', ['csrf_token' => $this->csrfToken(), 'error' => 'Demasiados intentos. Intente de nuevo más tarde.', 'usuario' => $usuario]);
            return;
        }

        $usuarioModel = new Usuario();
        $user = $usuarioModel->findByUsuarioOrEmail($usuario);

        $storedHash = $user['password'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $passwordMatches = password_verify($password, (string) $storedHash);
        if ($user === null || (int) ($user['activacion'] ?? 0) !== 1 || !$passwordMatches) {
            $_SESSION['login_throttle'] = LoginThrottle::recordFailure($throttle, time());
            echo $this->render('auth/login', ['csrf_token' => $this->csrfToken(), 'error' => 'Usuario o contraseña no válidos.', 'usuario' => $usuario]);
            return;
        }
        unset($_SESSION['login_throttle']);

        if ($user === null) {
            echo $this->render('auth/login', [
                'csrf_token' => $this->csrfToken(),
                'error' => 'El nombre de usuario o correo electrónico no existe',
                'usuario' => $usuario,
            ]);
            return;
        }

        if ((int) ($user['activacion'] ?? 0) !== 1) {
            echo $this->render('auth/login', [
                'csrf_token' => $this->csrfToken(),
                'error' => 'El usuario no está activo',
                'usuario' => $usuario,
            ]);
            return;
        }

        if (!password_verify($password, $user['password'])) {
            echo $this->render('auth/login', [
                'csrf_token' => $this->csrfToken(),
                'error' => 'La contraseña es incorrecta',
                'usuario' => $usuario,
            ]);
            return;
        }

        $usuarioModel->actualizarUltimaSesion((int) $user['id']);

        session_regenerate_id(true);
        $_SESSION['id_usuario'] = (int) $user['id'];
        $_SESSION['nombre_usuario'] = $user['nombre'];
        $_SESSION['tipo_usuario'] = $user['tipo_usuario'];
        $_SESSION['tiempo'] = time();

        $this->redirect('/panel');
    }

    public function logout(): void
    {
        $this->requireAuth();
        $this->requireCsrf();
        session_unset();
        session_destroy();
        $this->redirect('/login');
    }
}
