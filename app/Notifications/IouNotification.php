<?php

namespace App\Notifications;

use App\Models\Iou;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IouNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Iou $iou,
        public readonly string $event,
        public readonly ?string $note = null,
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
        $mail = (new MailMessage)
            ->subject($this->title($notifiable))
            ->line($this->body($notifiable));

        if ($this->note !== null && $this->note !== '') {
            $mail->line('Note: "'.$this->note.'"');
        }

        return $mail->action('Open IOU Friends', url($this->url()));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'iou_id' => $this->iou->id,
            'event' => 'iou_'.$this->event,
            'title' => $this->title($notifiable),
            'body' => $this->body($notifiable),
            'note' => $this->note,
            'url' => $this->url(),
        ];
    }

    private function title(object $notifiable): string
    {
        $amount = $this->iou->formattedAmount();

        return match ($this->event) {
            'requested' => "New IOU request for {$amount}",
            'approved' => "IOU for {$amount} approved",
            'declined' => "IOU request for {$amount} declined",
            'paid' => "Payment confirmation needed for {$amount}",
            'closed' => "IOU for {$amount} closed",
            'disputed' => "Payment disputed for {$amount}",
            'reminder_approaching' => "Upcoming IOU due soon ({$amount})",
            'reminder_due' => "IOU due today ({$amount})",
            'reminder_overdue' => "Gentle reminder: IOU past due ({$amount})",
            default => "IOU update ({$amount})",
        };
    }

    private function body(object $notifiable): string
    {
        $this->iou->loadMissing(['borrower', 'lender']);
        $borrower = $this->iou->borrower->name;
        $lender = $this->iou->lender->name;
        $amount = $this->iou->formattedAmount();
        $desc = $this->iou->description;
        $due = $this->iou->due_date->format('M j, Y');
        $isBorrower = $notifiable instanceof User && $notifiable->id === $this->iou->borrower_id;

        return match ($this->event) {
            'requested' => "{$borrower} created an IOU for {$amount} (\"{$desc}\") due {$due}. Approve it to make it active.",
            'approved' => "{$lender} approved your IOU for {$amount} (\"{$desc}\"), due {$due}.",
            'declined' => "{$lender} declined your IOU request for {$amount} (\"{$desc}\").",
            'paid' => "{$borrower} marked the {$amount} IOU (\"{$desc}\") as paid. Please confirm receipt.",
            'closed' => "{$lender} confirmed receipt of {$amount} (\"{$desc}\"). This IOU is now closed.",
            'disputed' => "{$lender} did not confirm payment for {$amount} (\"{$desc}\") and returned it to active.",
            'reminder_approaching' => "Your {$amount} IOU to {$lender} (\"{$desc}\") is due on {$due}.",
            'reminder_due' => "Your {$amount} IOU to {$lender} (\"{$desc}\") is due today ({$due}).",
            'reminder_overdue' => $isBorrower
                ? "Friendly reminder: your {$amount} IOU to {$lender} (\"{$desc}\") was due on {$due}."
                : "Friendly reminder: {$borrower}'s {$amount} IOU to you (\"{$desc}\") was due on {$due}.",
            default => "Update on {$amount} IOU (\"{$desc}\").",
        };
    }

    private function url(): string
    {
        return $this->event === 'closed'
            ? route('history', absolute: false)
            : route('dashboard', absolute: false);
    }
}
