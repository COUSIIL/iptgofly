<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Playlist extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'source_url',
        'last_synced_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
