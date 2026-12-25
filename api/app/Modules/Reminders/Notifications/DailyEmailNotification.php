<?php

namespace App\Modules\Reminders\Notifications;

use App\Models\User;
use App\Modules\Translations\Support\StaffTranslator;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailyEmailNotification extends Notification
{
    /**
     * @param  array{
     *     missing_invoices: list<array{date: string, vehicle: string, description: string, amount_cents: int}>,
     *     documents: list<array{vehicle: string, type: string, expires_on: string, days: int}>,
     *     licences: list<array{driver: string, expires_on: string, days: int}>
     * }  $digest
     */
    public function __construct(public array $digest) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $user = $notifiable instanceof User ? $notifiable : null;
        $translator = app(StaffTranslator::class);
        $mail = (new MailMessage)
            ->subject($translator->line($user, 'email.daily.subject'))
            ->line($translator->line($user, 'email.daily.missing'));

        if ($this->digest['missing_invoices'] === []) {
            $mail->line($translator->line($user, 'email.daily.none'));
        }

        foreach ($this->digest['missing_invoices'] as $invoice) {
            $mail->line($invoice['date'].' · '.$invoice['vehicle'].' · '.$invoice['description'].' · '.$translator->line($user, 'email.daily.cents', ['amount' => $invoice['amount_cents']]));
        }

        $mail->line($translator->line($user, 'email.daily.documents'));

        if ($this->digest['documents'] === [] && $this->digest['licences'] === []) {
            $mail->line($translator->line($user, 'email.daily.none'));
        }

        foreach ($this->digest['documents'] as $document) {
            $mail->line($document['vehicle'].' · '.$document['type'].' · '.$document['expires_on'].' · '.$translator->line($user, 'email.daily.days', ['days' => $document['days']]));
        }

        foreach ($this->digest['licences'] as $licence) {
            $mail->line($licence['driver'].' · '.$translator->line($user, 'email.daily.licence').' · '.$licence['expires_on'].' · '.$translator->line($user, 'email.daily.days', ['days' => $licence['days']]));
        }

        return $mail;
    }
}
