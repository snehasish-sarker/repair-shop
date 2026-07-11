<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Business extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'email',
        'phone',
        'address',
        'status',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BusinessSubscription::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owners(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('user_type', 'owner');
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)
            ->where('user_type', 'owner');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('user_type', 'staff');
    }
}