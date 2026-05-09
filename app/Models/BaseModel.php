<?php

namespace App\Models;

use App\Models\Concerns\HasAudit;
use Illuminate\Database\Eloquent\Model;

class BaseModel extends Model
{
    use HasAudit;

    protected $guarded = [
        'id',
        'created_by',
        'updated_by',
        'deleted_by',
        'restored_by',
    ];

    protected function casts(): array
    {
        return [
            'restored_at' => 'datetime',
        ];
    }

    public function scopeSaved($query)
    {
        return $query->where('status', 'saved');
    }
}
