<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Planner extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'date',
        'is_completed'
    ];

        protected $casts = [
        'date' => 'date',
        'is_completed' => 'boolean',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    use HasFactory;
}
