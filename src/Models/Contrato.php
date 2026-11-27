<?php
declare(strict_types=1);

namespace App\Models;

use App\Model;

class Contrato extends Model
{
    protected string $table = 'contratos';
    protected string $primaryKey = 'idcontrato';


    public function count(): int
    {
        $stmt = $this->db()->query("SELECT COUNT(*) FROM {$this->table}");
        return (int) $stmt->fetchColumn();
    }
}
