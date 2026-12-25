<?php

namespace App\Modules\Reminders\Notifications;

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
        $mail = (new MailMessage)
            ->subject('Fleet daily reminders')
            ->line('Missing invoices');

        if ($this->digest['missing_invoices'] === []) {
            $mail->line('None.');
        }

        foreach ($this->digest['missing_invoices'] as $invoice) {
            $mail->line($invoice['date'].' · '.$invoice['vehicle'].' · '.$invoice['description'].' · '.$invoice['amount_cents'].' cents');
        }

        $mail->line('Documents and licences at 30, 14 and 7 days');

        if ($this->digest['documents'] === [] && $this->digest['licences'] === []) {
            $mail->line('None.');
        }

        foreach ($this->digest['documents'] as $document) {
            $mail->line($document['vehicle'].' · '.$document['type'].' · '.$document['expires_on'].' · '.$document['days'].' days');
        }

        foreach ($this->digest['licences'] as $licence) {
            $mail->line($licence['driver'].' · licence · '.$licence['expires_on'].' · '.$licence['days'].' days');
        }

        return $mail;
    }
}
