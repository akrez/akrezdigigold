<?php

namespace App\Services;

use App\Mail\LoginCodeMail;
use App\Models\LoginToken;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class LoginCodeService extends Service
{
    const CODE_LENGTH = 6;

    const MAX_GENERATION_ATTEMPTS = 10;

    /**
     * Issue a fresh one-time login code and deliver it to the identifier.
     *
     * The identifier is an email address today; it is expected to also accept
     * phone numbers once SMS delivery is wired up.
     */
    public function send(string $identifier): void
    {
        $identifier = $this->normalize($identifier);

        $code = $this->generateCode();

        LoginToken::query()->where('expires_at', '<', now())->delete();
        LoginToken::query()->where('identifier', $identifier)->delete();

        LoginToken::create([
            'identifier' => $identifier,
            'code' => LoginToken::hashCode($code),
            'expires_at' => now()->addMinutes((int) config('auth.login.code_ttl')),
        ]);

        Mail::to($identifier)->send(new LoginCodeMail($code, $this->loginLink($identifier, $code)));
    }

    /**
     * Exchange a matching one-time code for the user it belongs to.
     */
    public function verify(string $identifier, string $code): ?User
    {
        $identifier = $this->normalize($identifier);

        $token = LoginToken::query()
            ->where('identifier', $identifier)
            ->where('code', LoginToken::hashCode(trim($code)))
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $token) {
            return null;
        }

        $token->consume();

        return User::query()->firstOrCreate(
            ['email' => $identifier],
            [
                'name' => Str::before($identifier, '@'),
                'password' => Str::random(32),
            ],
        );
    }

    /**
     * Generate a one-time code that is not already waiting to be used.
     */
    protected function generateCode(): string
    {
        for ($attempt = 0; $attempt < self::MAX_GENERATION_ATTEMPTS; $attempt++) {
            $code = $this->randomCode();

            $inUse = LoginToken::query()
                ->where('code', LoginToken::hashCode($code))
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->exists();

            if (! $inUse) {
                return $code;
            }
        }

        return $this->randomCode();
    }

    /**
     * Generate a numeric code with leading zeroes preserved.
     */
    protected function randomCode(): string
    {
        return str_pad(
            (string) random_int(0, (10 ** self::CODE_LENGTH) - 1),
            self::CODE_LENGTH,
            '0',
            STR_PAD_LEFT,
        );
    }

    /**
     * Build the clickable link carried by the email.
     *
     * It points at the home page, where the sign-in modal reads the code and
     * address and signs the visitor in.
     */
    protected function loginLink(string $identifier, string $code): string
    {
        return route('home', ['code' => $code, 'email' => $identifier]);
    }

    protected function normalize(string $identifier): string
    {
        return mb_strtolower(trim($identifier));
    }
}
