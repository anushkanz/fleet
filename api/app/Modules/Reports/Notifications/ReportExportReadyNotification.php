<?php

namespace App\Modules\Reports\Notifications;

use App\Models\User;
use App\Modules\Reports\Models\ReportExport;
use App\Modules\Translations\Support\StaffTranslator;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReportExportReadyNotification extends Notification
{
    public function __construct(public ReportExport $export) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $user = $notifiable instanceof User ? $notifiable : null;
        $translator = app(StaffTranslator::class);
        $url = rtrim((string) config('app.staff_url'), '/').'/reports';

        return (new MailMessage)
            ->subject($translator->line($user, 'email.export.subject'))
            ->line($translator->line($user, 'email.export.ready', ['report' => $this->export->report]))
            ->line($translator->line($user, 'email.export.period', [
                'from' => $this->export->from_date->toDateString(),
                'to' => $this->export->to_date->toDateString(),
            ]))
            ->line($translator->line($user, 'email.export.format', ['format' => strtoupper($this->export->format)]))
            ->action($translator->line($user, 'email.export.action'), $url)
            ->line($translator->line($user, 'email.export.kept'));
    }
}
