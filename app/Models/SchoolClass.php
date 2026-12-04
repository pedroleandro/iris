<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

final class SchoolClass extends AbstractModel
{
    protected string $table = 'classes';
    protected array $fillable = ['code', 'name', 'teacher', 'start_date', 'end_date', 'table_color'];
}