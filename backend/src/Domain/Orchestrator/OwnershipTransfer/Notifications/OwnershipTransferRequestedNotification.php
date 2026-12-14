<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the chosen barber that the owner asked to hand over the account. */
final class OwnershipTransferRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $ownerName,
        public readonly string $shopName,
        public readonly string $expiresOn,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $replace = ['owner' => $this->ownerName, 'shop' => $this->shopName, 'date' => $this->expiresOn];

        return (new MailMessage)
            ->subject(__('ownership_mail.requested.subject', $replace))
            ->greeting(__('team_mail.greeting', ['name' => (string) ($notifiable->name ?? '')]))
            ->line(__('ownership_mail.requested.intro', $replace))
            ->line(__('ownership_mail.requested.action', $replace))
            ->line(__('ownership_mail.requested.ignore'));
    }
}
