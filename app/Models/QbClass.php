<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QbClass extends Model
{
    protected $table = 'qb_classes';

    protected $fillable = [
        'school_id',
        'name',
    ];

    public function subjects(): HasMany
    {
        return $this->hasMany(QbSubject::class, 'class_name', 'name')
            ->where('school_id', $this->school_id);
    }
}
