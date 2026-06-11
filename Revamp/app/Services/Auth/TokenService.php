<?php

namespace App\Services\Auth;

use App\Models\LegacyUser;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class TokenService
{
    public const ABILITY_APP = 'app';

    public const ABILITY_ADMIN = 'admin';

    /**
     * @param  list<string>  $abilities
     */
    public function issue(LegacyUser $user, string $deviceName, array $abilities = [self::ABILITY_APP]): string
    {
        return $user->createToken(
            Str::limit($deviceName, 60),
            $abilities,
        )->plainTextToken;
    }

    public function revokeCurrent(LegacyUser $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    public function revokeAll(LegacyUser $user): void
    {
        $user->tokens()->delete();
    }

    /**
     * @return list<array{id: int, name: string, abilities: list<string>, last_used_at: ?string}>
     */
    public function listTokens(LegacyUser $user): array
    {
        return $user->tokens()
            ->orderByDesc('last_used_at')
            ->get()
            ->map(fn (PersonalAccessToken $token) => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities ?? [],
                'last_used_at' => $token->last_used_at?->toIso8601String(),
            ])
            ->all();
    }

    public function revokeById(LegacyUser $user, int $tokenId): bool
    {
        return (bool) $user->tokens()->where('id', $tokenId)->delete();
    }
}
