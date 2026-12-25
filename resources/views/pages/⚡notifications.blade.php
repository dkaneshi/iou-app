<?php

use Flux\Flux;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Notifications')] class extends Component
{
    /**
     * @return DatabaseNotificationCollection<int, DatabaseNotification>
     */
    #[Computed]
    public function notifications(): DatabaseNotificationCollection
    {
        return Auth::user()->notifications()->latest()->limit(50)->get();
    }

    public function markAsRead(string $notificationId): void
    {
        $notification = Auth::user()->notifications()->find($notificationId);

        if ($notification !== null && $notification->unread()) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
        Flux::toast(variant: 'success', text: __('All notifications marked as read.'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">{{ __('Notifications') }}</flux:heading>
            <flux:subheading>{{ __('Friend requests, IOU updates, and payment reminders.') }}</flux:subheading>
        </div>

        @if ($this->notifications->contains(fn ($n) => $n->unread()))
            <flux:button size="sm" variant="subtle" wire:click="markAllAsRead">
                {{ __('Mark all as read') }}
            </flux:button>
        @endif
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @forelse ($this->notifications as $notification)
            <div
                wire:key="notif-{{ $notification->id }}"
                class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-200 p-4 last:border-b-0 dark:border-zinc-700 {{ $notification->unread() ? 'bg-sky-50/50 dark:bg-sky-950/20' : '' }}"
            >
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        @if ($notification->unread())
                            <span class="size-2 rounded-full bg-sky-500"></span>
                        @endif
                        <span class="font-medium text-zinc-900 dark:text-white">
                            {{ $notification->data['title'] ?? __('Notification') }}
                        </span>
                    </div>
                    <flux:text class="text-sm">{{ $notification->data['body'] ?? '' }}</flux:text>
                    @if (! empty($notification->data['note']))
                        <flux:text class="text-xs italic">{{ __('Note:') }} "{{ $notification->data['note'] }}"</flux:text>
                    @endif
                    <div class="text-xs text-zinc-400">{{ $notification->created_at->diffForHumans() }}</div>
                </div>

                <div class="flex items-center gap-2">
                    @if (! empty($notification->data['url']))
                        <flux:button size="sm" variant="subtle" :href="$notification->data['url']" wire:navigate>
                            {{ __('View') }}
                        </flux:button>
                    @endif
                    @if ($notification->unread())
                        <flux:button size="sm" variant="ghost" wire:click="markAsRead('{{ $notification->id }}')">
                            {{ __('Mark read') }}
                        </flux:button>
                    @endif
                </div>
            </div>
        @empty
            <flux:text class="p-8 text-center">{{ __('You have no notifications yet.') }}</flux:text>
        @endforelse
    </div>
</div>
