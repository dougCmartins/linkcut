<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffMove\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the owner: the loan ended on its date and the barber is back at the unit they came from, with its agenda. */
final class LoanReturnedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $barberName,
        public readonly string $unitName,
        public readonly string $lastDay,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('team_mail.loan_returned.subject', ['name' => $this->barberName, 'unit' => $this->unitName]))
            ->line(__('team_mail.loan_returned.intro', ['name' => $this->barberName, 'unit' => $this->unitName, 'date' => $this->lastDay]))
            ->line(__('team_mail.loan_returned.next'));
    }
}
