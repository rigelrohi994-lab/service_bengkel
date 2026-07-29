<?php
namespace App\Controllers\Api;

use App\Helpers\ApiHelper;
use App\Helpers\AuthHelper;
use App\Models\User;

/**
 * API Controller untuk Autentikasi
 * 
 * @package ServiceBengkel\Controllers\Api
 */
class AuthApiController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * POST /api/auth/login
     * Login user
     */
    public function login(): void
    {
        $data = ApiHelper::getJsonBody();

        $errors = ApiHelper::validate($data, [
            'username' => 'required',
            'password' => 'required|min_length:6',
        ]);

        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
        }

        // Cari user
        $user = $this->userModel->findByUsername($data['username']);
        if (!$user) {
            ApiHelper::jsonError('Username atau password salah', 401);
        }

        // Verifikasi password
        if (!AuthHelper::verifyPassword($data['password'], $user['password'])) {
            ApiHelper::jsonError('Username atau password salah', 401);
        }

        // Set session
        \App\Core\Session::start();
        \App\Core\Session::set('user_id', $user['id_user']);
        \App\Core\Session::set('username', $user['username']);
        \App\Core\Session::set('nama', $user['nama']);
        \App\Core\Session::set('role', $user['role']);

        // Log aktivitas
        ApiHelper::logApi('POST', '/api/auth/login', 200);

        ApiHelper::jsonSuccess([
            'user' => [
                'id'       => (int)$user['id_user'],
                'username' => $user['username'],
                'nama'     => $user['nama'],
                'role'     => $user['role'],
            ],
        ], 'Login berhasil');
    }

    /**
     * POST /api/auth/register
     * Register user baru (role pelanggan)
     */
    public function register(): void
    {
        $data = ApiHelper::getJsonBody();

        $errors = ApiHelper::validate($data, [
            'username'   => 'required|min_length:3|max_length:50',
            'password'   => 'required|min_length:6',
            'nama'       => 'required|max_length:100',
            'no_telepon' => 'max_length:20',
            'alamat'     => 'max_length:500',
        ]);

        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
        }

        // Cek username sudah digunakan
        $existing = $this->userModel->findByUsername($data['username']);
        if ($existing) {
            ApiHelper::jsonError('Username sudah digunakan', 409);
        }

        try {
            $detailData = [];
            if (!empty($data['no_telepon'])) $detailData['no_telepon'] = $data['no_telepon'];
            if (!empty($data['alamat']))     $detailData['alamat'] = $data['alamat'];

            $userId = $this->userModel->createUser([
                'username' => $data['username'],
                'password' => $data['password'],
                'nama'     => $data['nama'],
                'role'     => 'pelanggan',
            ], $detailData);

            // Auto login setelah register
            \App\Core\Session::start();
            \App\Core\Session::set('user_id', $userId);
            \App\Core\Session::set('username', $data['username']);
            \App\Core\Session::set('nama', $data['nama']);
            \App\Core\Session::set('role', 'pelanggan');

            ApiHelper::logApi('POST', '/api/auth/register', 201);

            ApiHelper::jsonSuccess([
                'id'       => $userId,
                'username' => $data['username'],
                'nama'     => $data['nama'],
                'role'     => 'pelanggan',
            ], 'Registrasi berhasil', 201);

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal registrasi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/auth/me
     * Dapatkan data user yang sedang login
     */
    public function me(): void
    {
        $user = AuthHelper::user();
        if (!$user) {
            ApiHelper::jsonError('Belum login', 401);
        }

        // Ambil data detail dari database
        $userData = $this->userModel->find($user['id']);
        if (!$userData) {
            ApiHelper::jsonError('User tidak ditemukan', 404);
        }

        // Hapus field sensitif
        unset($userData['password']);

        ApiHelper::jsonSuccess($userData, 'Data user ditemukan');
    }

    /**
     * POST /api/auth/logout
     * Logout user
     */
    public function logout(): void
    {
        \App\Core\Session::start();
        \App\Core\Session::destroy();
        ApiHelper::jsonSuccess(null, 'Logout berhasil');
    }
}

