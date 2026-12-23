<?php

namespace App\Notifications;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for all app notifications: always stored for the 🔔 bell,
 * and emailed when the user has email notifications turned on.
 */
abstract class AppNotification extends Notification
{
    abstract public function title(): string;

    abstract public function message(): string;

    abstract public function url(): string;

    /** Emoji shown in the bell list. */
    public function icon(): string
    {
        return '🔔';
    }

    /** Extra lines for the email body only. */
    protected function mailLines(): array
    {
        return [];
    }

    public function via(object $notifiable): array
    {
        return $notifiable->email_notifications ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title().' — '.config('app.name'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->message());

        foreach ($this->mailLines() as $line) {
            $mail->line($line);
        }

        return $mail->action(__('Open in :app', ['app' => config('app.name')]), $this->url())
            ->salutation('— '.config('app.name'));
    }

    /** Title or message of a stored notification in the current language. */
    public static function text(DatabaseNotification $notification, string $field): string
    {
        return $notification->data[app()->getLocale()][$field] ?? $notification->data[$field] ?? '';
    }

    public function toArray(object $notifiable): array
    {
        return [
            ...in_locale('en', fn () => ['title' => $this->title(), 'message' => $this->message()]),
            // Kept in both languages, so the list follows the reader's current choice.
            'bn' => in_locale('bn', fn () => ['title' => $this->title(), 'message' => $this->message()]),
            'url' => $this->url(),
            'icon' => $this->icon(),
        ];
    }
}
