<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

final class Student extends AbstractModel
{
    protected string $table = 'students';
    protected array $fillable = [
        'class_id',
        'enrollment',
        'name',
        'search_name',
        'cpf',
        'delivered_at',
        'delivered_by',
    ];

    public function upsert(array $data): int
    {
        return $this->query(
            'INSERT INTO students (class_id, enrollment, name, search_name, cpf)
             VALUES (:class_id, :enrollment, :name, :search_name, :cpf) AS new
             ON DUPLICATE KEY UPDATE
                 name = new.name,
                 search_name = new.search_name,
                 cpf = COALESCE(new.cpf, students.cpf)',
            [
                'class_id' => $data['class_id'],
                'enrollment' => $data['enrollment'],
                'name' => $data['name'],
                'search_name' => $data['search_name'],
                'cpf' => $data['cpf'],
            ]
        )->rowCount();
    }
}