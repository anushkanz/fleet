<?php

namespace App\Modules\Access\Notifications;

use App\Models\User;
use App\Modules\Translations\Support\StaffTranslator;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordLinkNotification extends Notification
{
    public function __construct(#[\SensitiveParameter] public string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.users.expire', 60);
        $translator = app(StaffTranslator::class);

        return (new MailMessage)
            ->subject($translator->line($notifiable, 'email.password.subject'))
            ->line($translator->line($notifiable, 'email.password.line', ['minutes' => $minutes]))
            ->action($translator->line($notifiable, 'email.password.action'), $this->url($notifiable));
    }

    public function url(User $notifiable): string
    {
        return rtrim((string) config('app.staff_url'), '/').'/set-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);
    }
}
