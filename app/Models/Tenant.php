<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = ['name', 'slug', 'status'];

    public function cinemas(): HasMany
    {
        return $this->hasMany(Cinema::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
