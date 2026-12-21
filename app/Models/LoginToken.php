<?php

namespace App\Models;

use Database\Factories\LoginTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['identifier', 'code', 'expires_at'])]
class LoginToken extends Model
{
    /** @use HasFactory<LoginTokenFactory> */
    use HasFactory;

    /**
     * Hash a plain one-time code for storage and lookup.
     */
    public static function hashCode(string $code): string
    {
        return hash('sha256', $code);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    /**
     * Determine whether the token can still be exchanged for a login.
     */
    public function isUsable(): bool
    {
        return $this->consumed_at === null && $this->expires_at->isFuture();
    }

    /**
     * Mark the token as exchanged so it cannot be reused.
     */
    public function consume(): void
    {
        $this->forceFill(['consumed_at' => now()])->save();
    }
}
