<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

final class DeliveryLog extends AbstractModel
{
    protected string $table = 'delivery_logs';
    protected array $fillable = ['student_id', 'user_id', 'action', 'ip_address'];
}