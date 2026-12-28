<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class Gravatar
{
    private const TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /** @return array{mime: string, body: string}|null */
    public static function photo(string $email): ?array
    {
        $email = mb_strtolower(trim($email));
        if (! config('avatars.gravatar') || $email === '') {
            return null;
        }
        $hash = hash('sha256', $email);

        // A miss is remembered too (as an empty list), so a mail list does not ask again each time.
        $found = Cache::get('gravatar_'.$hash);
        if ($found === null) {
            $found = [];
            try {
                $response = Http::timeout(4)->get('https://www.gravatar.com/avatar/'.$hash, ['s' => 160, 'd' => '404']);
                $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
                if ($response->successful() && in_array($mime, self::TYPES, true) && strlen($response->body()) <= 512 * 1024) {
                    $found = ['mime' => $mime, 'body' => base64_encode($response->body())];
                }
            } catch (Throwable) {
                // Gravatar unreachable: the initials stay, and it is asked again in a while.
                Cache::put('gravatar_'.$hash, [], now()->addMinutes(10));

                return null;
            }
            // An hour: a changed photo shows up the same day without asking Gravatar for every list.
            Cache::put('gravatar_'.$hash, $found, now()->addHour());
        }

        return $found ? ['mime' => $found['mime'], 'body' => base64_decode($found['body'])] : null;
    }
}
