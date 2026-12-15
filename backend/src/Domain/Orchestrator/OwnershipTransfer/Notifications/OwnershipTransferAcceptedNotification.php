<?php

declare(strict_types=1);

namespace Domain\Orchestrator\OwnershipTransfer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells both people the account changed hands: the new owner and the previous one (now a barber). */
final class OwnershipTransferAcceptedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly bool $forNewOwner,
        public readonly string $otherName,
        public readonly string $shopName,
        public readonly string $date,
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
        $key = $this->forNewOwner ? 'accepted_new_owner' : 'accepted_previous_owner';
        $replace = ['other' => $this->otherName, 'shop' => $this->shopName, 'date' => $this->date];

        return (new MailMessage)
            ->subject(__("ownership_mail.{$key}.subject", $replace))
            ->greeting(__('team_mail.greeting', ['name' => (string) ($notifiable->name ?? '')]))
            ->line(__("ownership_mail.{$key}.intro", $replace))
            ->line(__("ownership_mail.{$key}.detail", $replace));
    }
}
