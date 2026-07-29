<?php
namespace App\Core;

use PDO;

/**
 * Base Model
 * Semua model akan mewarisi class ini untuk operasi database CRUD dasar
 * 
 * @package ServiceBengkel\Core
 */
abstract class BaseModel
{
    protected Database $db;
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $hidden = ['password'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Ambil semua data
     */
    public function all(string $orderBy = 'DESC'): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY {$this->primaryKey} {$orderBy}";
        return $this->db->fetchAll($sql);
    }

    /**
     * Ambil data berdasarkan ID
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id";
        $result = $this->db->fetchOne($sql, ['id' => $id]);
        return $result ?: null;
    }

    /**
     * Ambil data dengan kondisi WHERE
     */
    public function where(string $column, mixed $value, string $operator = '='): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} {$operator} :value ORDER BY {$this->primaryKey} DESC";
        return $this->db->fetchAll($sql, ['value' => $value]);
    }

    /**
     * Ambil satu data dengan kondisi WHERE
     */
    public function findWhere(string $column, mixed $value, string $operator = '='): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} {$operator} :value LIMIT 1";
        $result = $this->db->fetchOne($sql, ['value' => $value]);
        return $result ?: null;
    }

    /**
     * Insert data baru
     */
    public function create(array $data): int
    {
        // Filter hanya kolom yang ada di fillable
        $filteredData = array_intersect_key($data, array_flip($this->fillable));
        
        if (empty($filteredData)) {
            throw new \InvalidArgumentException("Data tidak valid untuk tabel {$this->table}");
        }

        return $this->db->insert($this->table, $filteredData);
    }

    /**
     * Update data
     */
    public function update(int $id, array $data): int
    {
        $filteredData = array_intersect_key($data, array_flip($this->fillable));
        
        if (empty($filteredData)) {
            throw new \InvalidArgumentException("Data tidak valid untuk update");
        }

        return $this->db->update(
            $this->table,
            $filteredData,
            "{$this->primaryKey} = :id",
            ['id' => $id]
        );
    }

    /**
     * Delete data
     */
    public function delete(int $id): int
    {
        return $this->db->delete($this->table, "{$this->primaryKey} = :id", ['id' => $id]);
    }

    /**
     * Count total data
     */
    public function count(string $condition = '1=1', array $params = []): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE {$condition}";
        $result = $this->db->fetchOne($sql, $params);
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Paginate data
     */
    public function paginate(int $page = 1, int $perPage = 10, string $condition = '1=1', array $params = []): array
    {
        $total = $this->count($condition, $params);
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM {$this->table} WHERE {$condition} 
                ORDER BY {$this->primaryKey} DESC 
                LIMIT {$perPage} OFFSET {$offset}";
        
        $data = $this->db->fetchAll($sql, $params);

        return [
            'data'        => $data,
            'currentPage' => $page,
            'perPage'     => $perPage,
            'total'       => $total,
            'totalPages'  => $totalPages,
            'hasPrev'     => $page > 1,
            'hasNext'     => $page < $totalPages,
        ];
    }
}
