<?php

namespace App\Modules\Reports\Notifications;

use App\Modules\Reports\Models\ReportExport;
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
        $url = rtrim((string) config('app.staff_url'), '/').'/reports';

        return (new MailMessage)
            ->subject('Fleet report export ready')
            ->line('Your '.$this->export->report.' report export is ready.')
            ->line('Period: '.$this->export->from_date->toDateString().' to '.$this->export->to_date->toDateString())
            ->line('Format: '.strtoupper($this->export->format))
            ->action('Open Reports', $url)
            ->line('The file is kept for 30 days.');
    }
}
