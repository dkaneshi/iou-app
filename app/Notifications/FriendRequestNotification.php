<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FriendRequestNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly User $actor,
        public readonly string $event, // 'received' | 'accepted'
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->line($this->body())
            ->action('View Friends', route('friends'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'friend_'.$this->event,
            'actor_id' => $this->actor->id,
            'title' => $this->title(),
            'body' => $this->body(),
            'url' => route('friends', absolute: false),
        ];
    }

    private function title(): string
    {
        return match ($this->event) {
            'accepted' => "{$this->actor->name} accepted your friend request",
            default => "New friend request from {$this->actor->name}",
        };
    }

    private function body(): string
    {
        $handle = $this->actor->username ? "@{$this->actor->username}" : $this->actor->email;

        return match ($this->event) {
            'accepted' => "{$this->actor->name} ({$handle}) is now your friend on IOU Friends. You can now create IOUs together.",
            default => "{$this->actor->name} ({$handle}) wants to connect with you on IOU Friends.",
        };
    }
}
