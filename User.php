<?php
namespace App\Models;

use App\Core\BaseModel;
use App\Helpers\AuthHelper;

/**
 * Model User
 * Mengelola data user multi-role
 * 
 * @package ServiceBengkel\Models
 */
class User extends BaseModel
{
    protected string $table = 'users';
    protected string $primaryKey = 'id_user';
    
    protected array $fillable = [
        'username',
        'password',
        'nama',
        'role',
    ];

    protected array $hidden = ['password'];

    /**
     * Cari user berdasarkan username
     */
    public function findByUsername(string $username): ?array
    {
        return $this->findWhere('username', $username);
    }

    /**
     * Login user
     */
    public function login(string $username, string $password): bool
    {
        $user = $this->findByUsername($username);
        
        if (!$user || !AuthHelper::verifyPassword($password, $user['password'])) {
            return false;
        }

        // Set session
        \App\Core\Session::set('user_id',  $user['id_user']);
        \App\Core\Session::set('username', $user['username']);
        \App\Core\Session::set('nama',     $user['nama']);
        \App\Core\Session::set('role',     $user['role']);

        return true;
    }

    /**
     * Dapatkan semua pelanggan
     */
    public function getAllPelanggan(): array
    {
        $sql = "SELECT u.*, pd.no_telepon, pd.alamat, pd.nik,
                (SELECT COUNT(*) FROM kendaraan k WHERE k.id_user = u.id_user) as total_kendaraan
                FROM users u
                LEFT JOIN pelanggan_detail pd ON u.id_user = pd.id_user
                WHERE u.role = 'pelanggan'
                ORDER BY u.created_at DESC";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Dapatkan detail pelanggan lengkap
     */
    public function getPelangganDetail(int $id): ?array
    {
        $sql = "SELECT u.*, pd.no_telepon, pd.alamat, pd.nik
                FROM users u
                LEFT JOIN pelanggan_detail pd ON u.id_user = pd.id_user
                WHERE u.id_user = :id AND u.role = 'pelanggan'";
        
        return $this->db->fetchOne($sql, ['id' => $id]);
    }

    /**
     * Buat user baru
     */
    public function createUser(array $data, array $detailData = []): int
    {
        $this->db->beginTransaction();
        
        try {
            // Hash password
            $data['password'] = AuthHelper::hashPassword($data['password']);
            
            // Insert user
            $userId = $this->create($data);
            
            // Insert detail jika ada
            if (!empty($detailData)) {
                $detailData['id_user'] = $userId;
                $this->db->insert('pelanggan_detail', $detailData);
            }
            
            $this->db->commit();
            return $userId;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Update user
     */
    public function updateUser(int $id, array $data, array $detailData = []): int
    {
        $this->db->beginTransaction();
        
        try {
            // Jika ada password baru, hash
            if (!empty($data['password'])) {
                $data['password'] = AuthHelper::hashPassword($data['password']);
            } else {
                unset($data['password']);
            }
            
            // Update user
            $result = $this->update($id, $data);
            
            // Update detail jika ada
            if (!empty($detailData)) {
                $existingDetail = $this->db->fetchOne(
                    "SELECT id_pelanggan_detail FROM pelanggan_detail WHERE id_user = :id",
                    ['id' => $id]
                );
                
                if ($existingDetail) {
                    $this->db->update('pelanggan_detail', $detailData, 'id_user = :id', ['id' => $id]);
                } else {
                    $detailData['id_user'] = $id;
                    $this->db->insert('pelanggan_detail', $detailData);
                }
            }
            
            $this->db->commit();
            return $result;
            
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
