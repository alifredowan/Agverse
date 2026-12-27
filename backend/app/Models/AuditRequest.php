<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditRequest extends Model
{
    public function getConnectionName(): ?string
    {
        return config('database.leads_connection', 'mysql');
    }

    protected $fillable = [
        'reference_id',
        'full_name',
        'email',
        'phone',
        'farm_name',
        'location',
        'farm_size',
        'interest',
        'notes',
        'preferred_date',
        'preferred_time',
        'status',
        'read_at',
        'admin_note',
    ];

    protected $casts = ['read_at' => 'datetime', 'preferred_date' => 'date:Y-m-d'];
}
