<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Sends notifications without ever breaking the request: if email
 * delivery fails (e.g. SMTP not set up), the in-app copy is still kept.
 */
class Notifier
{
    /** @param iterable<User>|User $users */
    public static function send(iterable|User $users, Notification $notification): void
    {
        foreach ($users instanceof User ? [$users] : $users as $user) {
            try {
                $user->notify($notification);
            } catch (\Throwable $e) {
                // The database channel runs first, so the in-app copy is already saved.
                Log::warning("Notification email to user {$user->id} failed: ".$e->getMessage());
            }
        }
    }

    /** Active admins, optionally leaving one user out (e.g. the one who acted). */
    public static function admins(?User $except = null)
    {
        return User::where('role', 'admin')->where('is_active', true)
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->get();
    }
}
