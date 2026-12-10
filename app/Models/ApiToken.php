<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A token a mailbox owner hands to an integration (the ORYKSA connector, a script)
 * to use the mailbox API with "Authorization: Bearer". Only its hash is stored;
 * the token itself is shown once, when created.
 */
class ApiToken extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'name', 'token_hash', 'prefix', 'last_used_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Creates a token for the user and returns [model, plain token]. */
    public static function issue(User $user, string $name): array
    {
        $plain = 'omk_'.Str::random(40);
        $token = static::create([
            'user_id' => $user->id,
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'prefix' => substr($plain, 0, 12),
        ]);

        return [$token, $plain];
    }

    public static function findByPlain(string $plain): ?self
    {
        if (! str_starts_with($plain, 'omk_') || strlen($plain) !== 44) {
            return null;
        }

        return static::where('token_hash', hash('sha256', $plain))->first();
    }

    public function summary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'prefix' => $this->prefix.'…',
            'created_at' => $this->created_at?->toIso8601String(),
            'last_used_at' => $this->last_used_at?->toIso8601String(),
        ];
    }
}
