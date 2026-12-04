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
}