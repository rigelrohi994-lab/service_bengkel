<?php
namespace App\Helpers;

/**
 * Validation Helper
 * Validasi input form dan data
 * 
 * @package ServiceBengkel\Helpers
 */
class ValidationHelper
{
    private array $errors = [];

    /**
     * Validasi required field
     */
    public function required(array $data, string|array $fields): self
    {
        $fields = is_array($fields) ? $fields : [$fields];
        
        foreach ($fields as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                $this->errors[$field][] = "{$field} wajib diisi.";
            }
        }
        
        return $this;
    }

    /**
     * Validasi minimum length
     */
    public function minLength(array $data, string $field, int $length): self
    {
        if (isset($data[$field]) && strlen(trim($data[$field])) < $length) {
            $this->errors[$field][] = "{$field} minimal {$length} karakter.";
        }
        return $this;
    }

    /**
     * Validasi maksimum length
     */
    public function maxLength(array $data, string $field, int $length): self
    {
        if (isset($data[$field]) && strlen(trim($data[$field])) > $length) {
            $this->errors[$field][] = "{$field} maksimal {$length} karakter.";
        }
        return $this;
    }

    /**
     * Validasi email
     */
    public function email(array $data, string $field): self
    {
        if (isset($data[$field]) && !empty($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = "Format {$field} tidak valid.";
        }
        return $this;
    }

    /**
     * Validasi numeric
     */
    public function numeric(array $data, string $field): self
    {
        if (isset($data[$field]) && !empty($data[$field]) && !is_numeric($data[$field])) {
            $this->errors[$field][] = "{$field} harus berupa angka.";
        }
        return $this;
    }

    /**
     * Validasi minimum value
     */
    public function minValue(array $data, string $field, float $min): self
    {
        if (isset($data[$field]) && is_numeric($data[$field]) && (float)$data[$field] < $min) {
            $this->errors[$field][] = "{$field} minimal {$min}.";
        }
        return $this;
    }

    /**
     * Validasi unique di database
     */
    public function unique(array $data, string $field, string $table, string $column, ?int $exceptId = null): self
    {
        if (isset($data[$field]) && !empty($data[$field])) {
            $db = \App\Core\Database::getInstance();
            
            $sql = "SELECT COUNT(*) as total FROM {$table} WHERE {$column} = :value";
            $params = ['value' => trim($data[$field])];
            
            if ($exceptId) {
                $sql .= " AND id != :except_id";
                $params['except_id'] = $exceptId;
            }
            
            $result = $db->fetchOne($sql, $params);
            if ((int)$result['total'] > 0) {
                $this->errors[$field][] = "{$field} sudah digunakan.";
            }
        }
        return $this;
    }

    /**
     * Validasi in array
     */
    public function inArray(array $data, string $field, array $allowed): self
    {
        if (isset($data[$field]) && !in_array($data[$field], $allowed, true)) {
            $this->errors[$field][] = "Nilai {$field} tidak valid.";
        }
        return $this;
    }

    /**
     * Cek apakah validasi berhasil
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Get semua error
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Get error pertama
     */
    public function firstError(): ?string
    {
        $first = reset($this->errors);
        return $first ? $first[0] : null;
    }

    /**
     * Get error sebagai string
     */
    public function errorString(string $separator = "<br>"): string
    {
        $messages = [];
        foreach ($this->errors as $field => $errs) {
            $messages[] = implode($separator, $errs);
        }
        return implode($separator, $messages);
    }

    /**
     * Sanitize input
     */
    public static function sanitize(string $input): string
    {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return $input;
    }

    /**
     * Sanitize array input
     */
    public static function sanitizeArray(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = self::sanitize($value);
            } elseif (is_array($value)) {
                $sanitized[$key] = self::sanitizeArray($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }
}
