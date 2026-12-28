<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    /** Keys stored encrypted at rest. */
    public const SECRETS = ['smtp_password', 'brevo_api_key', 'vapid_private', 'cf_ai_token', 'ai_key'];

    /** More of them, added by this server's own additions (private/). */
    public static array $moreSecrets = [];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    private static function secret(string $key): bool
    {
        return in_array($key, self::SECRETS, true) || in_array($key, self::$moreSecrets, true);
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $row = static::find($key);
        if (! $row || $row->value === null || $row->value === '') {
            return $default;
        }

        return self::secret($key) ? Crypt::decryptString($row->value) : $row->value;
    }

    public static function put(string $key, ?string $value): void
    {
        $stored = $value !== null && $value !== '' && self::secret($key)
            ? Crypt::encryptString($value)
            : $value;

        static::updateOrCreate(['key' => $key], ['value' => $stored]);
    }
}
