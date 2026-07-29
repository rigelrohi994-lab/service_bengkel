<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuthHelper;
use App\Models\User;

/**
 * Controller Autentikasi
 * Menangani login, logout, dan registrasi
 * 
 * @package ServiceBengkel\Controllers
 */
class AuthController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
    }

    /**
     * Proses login
     */
    public function login(): void
    {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            Session::setFlash('error', 'Username dan password harus diisi.');
            $this->redirect(BASE_URL . '/login.php');
        }

        if ($this->userModel->login($username, $password)) {
            Session::regenerate();
            Session::toast('Selamat datang, ' . Session::get('nama') . '!', 'success');

            // Redirect sesuai role
            $role = Session::get('role');
            switch ($role) {
                case 'admin':
                    $this->redirect(BASE_URL . '/admin/dashboard.php');
                    break;
                case 'kasir':
                    $this->redirect(BASE_URL . '/kasir/dashboard.php');
                    break;
                case 'pelanggan':
                    $this->redirect(BASE_URL . '/pelanggan/dashboard.php');
                    break;
                default:
                    Session::destroy();
                    Session::setFlash('error', 'Role tidak dikenali.');
                    $this->redirect(BASE_URL . '/login.php');
            }
        } else {
            Session::setFlash('error', 'Username atau password salah.');
            $this->redirect(BASE_URL . '/login.php');
        }
    }

    /**
     * Proses logout
     */
    public function logout(): void
    {
        Session::destroy();
        Session::setFlash('success', 'Anda telah berhasil logout.');
        $this->redirect(BASE_URL . '/login.php');
    }

    /**
     * API Login - Mengembalikan JSON untuk Postman / frontend
     */
    public function apiLogin(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';

        if (empty($username) || empty($password)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Username dan password harus diisi.'
            ], 400);
        }

        if ($this->userModel->login($username, $password)) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Login berhasil.',
                'data'    => [
                    'user_id'  => Session::get('user_id'),
                    'username' => Session::get('username'),
                    'nama'     => Session::get('nama'),
                    'role'     => Session::get('role'),
                ]
            ]);
        } else {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Username atau password salah.'
            ], 401);
        }
    }

    /**
     * API Check Session - Cek status login
     */
    public function apiCheckSession(): void
    {
        if (AuthHelper::check()) {
            $this->jsonResponse([
                'logged_in' => true,
                'user'      => AuthHelper::user()
            ]);
        } else {
            $this->jsonResponse([
                'logged_in' => false,
                'user'      => null
            ]);
        }
    }

    /**
     * API Get CSRF Token
     */
    public function apiGetToken(): void
    {
        $token = $this->generateCsrf();
        $this->jsonResponse([
            'success' => true,
            'token'   => $token
        ]);
    }
}
