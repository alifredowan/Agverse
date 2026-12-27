<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Authenticator-app codes (TOTP) and single-use recovery codes. */
class TwoFactor
{
    /** Starts setup with a new secret. Nothing is enforced until a code confirms it. */
    public static function begin(User $user): array
    {
        $engine = new Google2FA;
        $secret = $engine->generateSecretKey(32);
        self::reset($user);
        $user->forceFill(['two_factor_secret' => $secret])->save();

        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd)))
            ->writeString($engine->getQRCodeUrl('AGverse Admin', $user->email, $secret));

        return ['secret' => $secret, 'qr' => 'data:image/svg+xml;base64,'.base64_encode($svg)];
    }

    /** Turns 2FA on. Returns the recovery codes, which are stored hashed and cannot be shown again. */
    public static function confirm(User $user, string $code): ?array
    {
        if (! $user->two_factor_secret || $user->hasTwoFactor() || ! self::verifyApp($user, $code)) {
            return null;
        }
        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map(self::hashCode(...), $codes),
        ])->save();

        return $codes;
    }

    /** Accepts an app code or a recovery code, each of them once only. */
    public static function verify(User $user, string $code): bool
    {
        $code = Str::lower(trim($code));

        // The row lock stops one code being used by two sign-ins at the same moment.
        return DB::transaction(function () use ($user, $code) {
            $user = User::lockForUpdate()->find($user->id);
            if (! $user?->hasTwoFactor()) {
                return false;
            }
            if (preg_match('/^\d{3}\s?\d{3}$/', $code)) {
                return self::verifyApp($user, $code);
            }
            if (! preg_match('/^[a-z0-9]{5}-[a-z0-9]{5}$/', $code)) {
                return false;
            }
            $hashes = $user->two_factor_recovery_codes ?? [];
            foreach ($hashes as $index => $hash) {
                if (hash_equals($hash, self::hashCode($code))) {
                    unset($hashes[$index]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();

                    return true;
                }
            }

            return false;
        });
    }

    public static function reset(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null, 'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null, 'two_factor_last_used' => null,
        ])->save();
    }

    /** Recovery codes are long and random, so a fast hash is safe here, unlike for passwords. */
    private static function hashCode(string $code): string
    {
        return hash('sha256', $code);
    }

    private static function verifyApp(User $user, string $code): bool
    {
        $code = preg_replace('/\s/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        // Only codes newer than the last accepted one count, so an observed code cannot be replayed.
        $used = (new Google2FA)->verifyKeyNewer($user->two_factor_secret, $code, (int) $user->two_factor_last_used);
        if ($used === false) {
            return false;
        }
        $user->forceFill(['two_factor_last_used' => (int) $used])->save();

        return true;
    }
}
