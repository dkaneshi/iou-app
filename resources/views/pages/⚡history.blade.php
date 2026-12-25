<?php

use App\Enums\IouStatus;
use App\Models\Iou;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('IOU History')] class extends Component
{
    use WithPagination;

    public string $filter = 'closed';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Iou>
     */
    #[Computed]
    public function ious(): LengthAwarePaginator
    {
        $userId = Auth::id();
        $statuses = match ($this->filter) {
            'declined' => [IouStatus::Declined],
            'all' => [IouStatus::Closed, IouStatus::Declined],
            default => [IouStatus::Closed],
        };

        return Iou::query()
            ->where(function ($query) use ($userId): void {
                $query->where('borrower_id', $userId)
                    ->orWhere('lender_id', $userId);
            })
            ->whereIn('status', $statuses)
            ->with(['borrower', 'lender'])
            ->latest('updated_at')
            ->paginate(25);
    }
}; ?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">{{ __('History & Archive') }}</flux:heading>
            <flux:subheading>{{ __('All settled and archived IOUs with your friends.') }}</flux:subheading>
        </div>

        <div class="flex items-center gap-2">
            <flux:button size="sm" :variant="$filter === 'closed' ? 'primary' : 'subtle'" wire:click="$set('filter', 'closed')">
                {{ __('Closed') }}
            </flux:button>
            <flux:button size="sm" :variant="$filter === 'declined' ? 'primary' : 'subtle'" wire:click="$set('filter', 'declined')">
                {{ __('Declined') }}
            </flux:button>
            <flux:button size="sm" :variant="$filter === 'all' ? 'primary' : 'subtle'" wire:click="$set('filter', 'all')">
                {{ __('All') }}
            </flux:button>
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @forelse ($this->ious as $iou)
            @php
                $wasBorrower = $iou->borrower_id === auth()->id();
                $other = $wasBorrower ? $iou->lender : $iou->borrower;
            @endphp
            <div wire:key="history-{{ $iou->id }}" class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-200 p-4 last:border-b-0 dark:border-zinc-700">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-zinc-900 dark:text-white">{{ $iou->description }}</span>
                        <flux:badge size="sm" :color="$iou->status->badgeColor()">{{ $iou->status->label() }}</flux:badge>
                    </div>
                    <div class="text-sm text-zinc-600 dark:text-zinc-300">
                        {{ $wasBorrower ? __('You owed') : __('Owed to you by') }}
                        <strong>{{ $other->name }}</strong>
                        <span class="text-xs text-zinc-500">{{ '@'.$other->username }}</span>
                    </div>
                    <div class="text-xs text-zinc-400">
                        {{ __('Due') }} {{ $iou->due_date->format('M j, Y') }}
                        @if ($iou->closed_at)
                            · {{ __('Settled') }} {{ $iou->closed_at->format('M j, Y') }}
                        @endif
                    </div>
                </div>

                <div class="text-right">
                    <div class="text-lg font-bold text-zinc-900 dark:text-white">{{ $iou->formattedAmount() }}</div>
                </div>
            </div>
        @empty
            <flux:text class="p-8 text-center">{{ __('No archived IOUs yet.') }}</flux:text>
        @endforelse
    </div>

    @if ($this->ious->hasPages())
        <div>
            {{ $this->ious->links() }}
        </div>
    @endif
</div>
