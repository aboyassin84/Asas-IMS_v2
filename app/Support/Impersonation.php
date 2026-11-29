<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class Impersonation
{
    public const SESSION_ID = 'impersonator_id';
    public const SESSION_NAME = 'impersonator_name';

    public static function active(): bool
    {
        return session()->has(self::SESSION_ID);
    }

    public static function actorId(): ?int
    {
        $id = session(self::SESSION_ID);

        return $id ? (int) $id : null;
    }

    public static function actorName(): ?string
    {
        return session(self::SESSION_NAME);
    }

    public static function allowed(?User $user): bool
    {
        if (!$user || self::active()) {
            return false;
        }

        return $user->can('users.view')
            || $user->can('permissions.view')
            || $user->can('منظومة');
    }

    public static function isProtectedAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return (int) $user->id === 1 || $user->role === 'admin';
    }

    public static function canViewTarget(?User $actor, User $target): bool
    {
        if (!$actor || $target->id === $actor->id) {
            return false;
        }

        if (self::isProtectedAdmin($target) && !self::isProtectedAdmin($actor)) {
            return false;
        }

        return true;
    }

    public static function start(User $target): void
    {
        $actor = Auth::user();
        if (!$actor || !self::canViewTarget($actor, $target)) {
            abort(403);
        }

        Auth::login($target, false);

        session([
            self::SESSION_ID => $actor->id,
            self::SESSION_NAME => $actor->name,
        ]);

        Log::info('Impersonation started (view only)', [
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'target_id' => $target->id,
            'target_name' => $target->name,
        ]);
    }

    public static function stop(): ?User
    {
        $actorId = self::actorId();
        if (!$actorId) {
            return Auth::user();
        }

        $targetId = Auth::id();
        $actor = User::find($actorId);

        session()->forget([self::SESSION_ID, self::SESSION_NAME]);

        if ($actor) {
            Auth::login($actor, false);
        }

        Log::info('Impersonation stopped', [
            'actor_id' => $actorId,
            'target_id' => $targetId,
        ]);

        return $actor;
    }
}
