<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Models;

use Illuminate\Database\Eloquent\Model;
use Laraverse\LaravelAuth\Enums\OtpPurpose;

class Otp extends Model
{
    protected $fillable = [
        'email',
        'purpose',
        'code',
        'expires_at',
        'consumed_at',
        'attempts',
    ];

    protected $hidden = [
        'code',
    ];

    protected function casts(): array
    {
        return [
            'purpose' => OtpPurpose::class,
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}
