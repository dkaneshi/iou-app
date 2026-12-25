<?php

use App\Enums\IouStatus;
use App\Models\Iou;
use App\Models\User;
use App\Notifications\IouNotification;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component
{
    #[Url]
    public ?int $lender = null;

    public bool $showCreateModal = false;

    public string $lenderId = '';

    public string $amount = '';

    public string $currency = 'USD';

    public string $description = '';

    public string $dueDate = '';

    public bool $showDisputeModal = false;

    public ?int $disputingIouId = null;

    public string $disputeNote = '';

    public function mount(): void
    {
        $this->dueDate = today()->addDays(7)->toDateString();

        if ($this->lender !== null && Auth::user()->isFriendsWith($this->lender)) {
            $this->lenderId = (string) $this->lender;
            $this->showCreateModal = true;
        }
    }

    public function setTimeframe(string $preset): void
    {
        $this->dueDate = match ($preset) {
            'friday' => today()->isFriday() ? today()->toDateString() : today()->next(Carbon::FRIDAY)->toDateString(),
            'week' => today()->addWeek()->toDateString(),
            'month_end' => today()->endOfMonth()->toDateString(),
            default => today()->addDays(7)->toDateString(),
        };
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function friends(): Collection
    {
        return Auth::user()->friends();
    }

    /**
     * @return Collection<int, Iou>
     */
    #[Computed]
    public function moneyIOwe(): Collection
    {
        return Auth::user()
            ->borrowedIous()
            ->whereIn('status', [IouStatus::PendingApproval, IouStatus::Active, IouStatus::PendingConfirmation])
            ->with('lender')
            ->orderBy('due_date')
            ->get();
    }

    /**
     * @return Collection<int, Iou>
     */
    #[Computed]
    public function moneyOwedToMe(): Collection
    {
        return Auth::user()
            ->lentIous()
            ->whereIn('status', [IouStatus::PendingApproval, IouStatus::Active, IouStatus::PendingConfirmation])
            ->with('borrower')
            ->orderBy('due_date')
            ->get();
    }

    public function createIou(): void
    {
        $isJpy = $this->currency === 'JPY';

        $validated = $this->validate([
            'lenderId' => ['required', 'integer', 'exists:users,id'],
            'amount' => $isJpy
                ? ['required', 'integer', 'min:1', 'max:1000000']
                : ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'currency' => ['required', 'in:USD,EUR,GBP,CAD,AUD,JPY'],
            'description' => ['required', 'string', 'max:255'],
            'dueDate' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $me = Auth::user();
        $lender = User::query()->findOrFail((int) $validated['lenderId']);

        if (! $me->isFriendsWith($lender)) {
            $this->addError('lenderId', __('You can only create an IOU with an accepted friend.'));

            return;
        }

        $iou = Iou::create([
            'borrower_id' => $me->id,
            'lender_id' => $lender->id,
            'amount_cents' => (int) round(((float) $validated['amount']) * 100),
            'currency' => $validated['currency'],
            'description' => trim($validated['description']),
            'due_date' => $validated['dueDate'],
            'status' => IouStatus::PendingApproval,
        ]);

        $lender->notify(new IouNotification($iou, 'requested'));

        $this->reset(['lenderId', 'amount', 'description', 'showCreateModal']);
        $this->currency = 'USD';
        $this->dueDate = today()->addDays(7)->toDateString();

        Flux::toast(variant: 'success', text: __('IOU request sent to :name for approval.', ['name' => $lender->name]));
    }

    public function approveIou(int $iouId): void
    {
        $iou = Iou::query()
            ->where('id', $iouId)
            ->where('lender_id', Auth::id())
            ->where('status', IouStatus::PendingApproval)
            ->with('borrower')
            ->firstOrFail();

        $updated = Iou::query()
            ->whereKey($iou->id)
            ->where('status', IouStatus::PendingApproval)
            ->update([
                'status' => IouStatus::Active,
                'approved_at' => now(),
            ]);

        if ($updated !== 1) {
            return;
        }

        $iou->borrower->notify(new IouNotification($iou, 'approved'));

        Flux::toast(variant: 'success', text: __('IOU approved and is now active.'));
    }

    public function declineIou(int $iouId): void
    {
        $iou = Iou::query()
            ->where('id', $iouId)
            ->where('lender_id', Auth::id())
            ->where('status', IouStatus::PendingApproval)
            ->with('borrower')
            ->firstOrFail();

        $updated = Iou::query()
            ->whereKey($iou->id)
            ->where('status', IouStatus::PendingApproval)
            ->update(['status' => IouStatus::Declined]);

        if ($updated !== 1) {
            return;
        }

        $iou->borrower->notify(new IouNotification($iou, 'declined'));

        Flux::toast(variant: 'success', text: __('IOU request declined.'));
    }

    public function markAsPaid(int $iouId): void
    {
        $iou = Iou::query()
            ->where('id', $iouId)
            ->where('borrower_id', Auth::id())
            ->where('status', IouStatus::Active)
            ->with('lender')
            ->firstOrFail();

        $updated = Iou::query()
            ->whereKey($iou->id)
            ->where('status', IouStatus::Active)
            ->update([
                'status' => IouStatus::PendingConfirmation,
                'paid_at' => now(),
                'dispute_note' => null,
            ]);

        if ($updated !== 1) {
            return;
        }

        $iou->lender->notify(new IouNotification($iou, 'paid'));

        Flux::toast(variant: 'success', text: __('Marked as paid! Waiting for :name to confirm.', ['name' => $iou->lender->name]));
    }

    public function confirmPayment(int $iouId): void
    {
        $iou = Iou::query()
            ->where('id', $iouId)
            ->where('lender_id', Auth::id())
            ->where('status', IouStatus::PendingConfirmation)
            ->with('borrower')
            ->firstOrFail();

        $updated = Iou::query()
            ->whereKey($iou->id)
            ->where('status', IouStatus::PendingConfirmation)
            ->update([
                'status' => IouStatus::Closed,
                'closed_at' => now(),
            ]);

        if ($updated !== 1) {
            return;
        }

        $iou->borrower->notify(new IouNotification($iou, 'closed'));

        Flux::toast(variant: 'success', text: __('Payment confirmed! IOU closed and moved to history.'));
    }

    public function openDisputeModal(int $iouId): void
    {
        $this->disputingIouId = $iouId;
        $this->disputeNote = '';
        $this->showDisputeModal = true;
    }

    public function disputePayment(): void
    {
        $this->validate([
            'disputeNote' => ['nullable', 'string', 'max:500'],
        ]);

        $iou = Iou::query()
            ->where('id', $this->disputingIouId)
            ->where('lender_id', Auth::id())
            ->where('status', IouStatus::PendingConfirmation)
            ->with('borrower')
            ->firstOrFail();

        $note = trim($this->disputeNote) ?: null;

        $updated = Iou::query()
            ->whereKey($iou->id)
            ->where('status', IouStatus::PendingConfirmation)
            ->update([
                'status' => IouStatus::Active,
                'paid_at' => null,
                'dispute_note' => $note,
            ]);

        if ($updated !== 1) {
            return;
        }

        $iou->borrower->notify(new IouNotification($iou, 'disputed', $note));

        $this->reset(['disputingIouId', 'disputeNote', 'showDisputeModal']);

        Flux::toast(variant: 'warning', text: __('Closure rejected. IOU returned to active.'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('IOU Dashboard') }}</flux:heading>
            <flux:subheading>{{ __('Track what you owe friends and what friends owe you.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="$set('showCreateModal', true)" data-test="new-iou-button">
            {{ __('New IOU') }}
        </flux:button>
    </div>

    {{-- Summary Cards --}}
    @php
        $formatTotals = static function ($ious): string {
            $byCurrency = $ious
                ->whereIn('status', [\App\Enums\IouStatus::Active, \App\Enums\IouStatus::PendingConfirmation])
                ->groupBy('currency')
                ->map(fn ($group, string $currency) => \App\Models\Iou::formatCents((int) $group->sum('amount_cents'), $currency));

            return $byCurrency->isEmpty() ? '$0.00' : $byCurrency->implode(' · ');
        };
    @endphp
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm">{{ __('Money I Owe (Active)') }}</flux:text>
            <div class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">
                {{ $formatTotals($this->moneyIOwe) }}
            </div>
            <flux:text class="mt-1 text-xs">
                {{ trans_choice(':count open IOU|:count open IOUs', $this->moneyIOwe->count()) }}
            </flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-sm">{{ __('Money Owed to Me (Active)') }}</flux:text>
            <div class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">
                {{ $formatTotals($this->moneyOwedToMe) }}
            </div>
            <flux:text class="mt-1 text-xs">
                {{ trans_choice(':count open IOU|:count open IOUs', $this->moneyOwedToMe->count()) }}
            </flux:text>
        </div>
    </div>

    {{-- Two-column Dashboard --}}
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Money I Owe --}}
        <section class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Money I Owe') }}</flux:heading>

            @forelse ($this->moneyIOwe as $iou)
                @php
                    $cardHighlight = $iou->isOverdue()
                        ? 'border-red-300 bg-red-50/60 dark:border-red-800/70 dark:bg-red-950/20'
                        : ($iou->isApproachingDue()
                            ? 'border-amber-300 bg-amber-50/60 dark:border-amber-800/70 dark:bg-amber-950/20'
                            : 'border-zinc-200 dark:border-zinc-700');
                @endphp
                <div wire:key="owe-{{ $iou->id }}" class="rounded-lg border p-4 {{ $cardHighlight }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-zinc-900 dark:text-white">
                                {{ $iou->lender->name }}
                                <span class="text-xs font-normal text-zinc-500">{{ '@'.$iou->lender->username }}</span>
                            </div>
                            <div class="text-sm text-zinc-600 dark:text-zinc-300">{{ $iou->description }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-zinc-900 dark:text-white">{{ $iou->formattedAmount() }}</div>
                            <flux:badge size="sm" :color="$iou->status->badgeColor()">{{ $iou->status->label() }}</flux:badge>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <div class="flex items-center gap-2">
                            <span>{{ __('Due') }} {{ $iou->due_date->format('M j, Y') }}</span>
                            @if ($iou->isOverdue())
                                <flux:badge size="sm" color="red">{{ __('Overdue') }}</flux:badge>
                            @elseif ($iou->isApproachingDue())
                                <flux:badge size="sm" color="amber">{{ __('Due Soon') }}</flux:badge>
                            @endif
                        </div>

                        @if ($iou->status === \App\Enums\IouStatus::Active)
                            <flux:button size="sm" variant="primary" wire:click="markAsPaid({{ $iou->id }})">
                                {{ __('Mark as Paid') }}
                            </flux:button>
                        @endif
                    </div>

                    @if ($iou->dispute_note)
                        <div class="mt-2 rounded bg-red-100/70 px-3 py-1.5 text-xs text-red-800 dark:bg-red-900/40 dark:text-red-200">
                            <strong>{{ __('Lender note:') }}</strong> {{ $iou->dispute_note }}
                        </div>
                    @endif
                </div>
            @empty
                <flux:text class="py-8 text-center">{{ __('You don\'t owe anyone right now.') }}</flux:text>
            @endforelse
        </section>

        {{-- Money Owed to Me --}}
        <section class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Money Owed to Me') }}</flux:heading>

            @forelse ($this->moneyOwedToMe as $iou)
                @php
                    $cardHighlight = $iou->isOverdue()
                        ? 'border-red-300 bg-red-50/60 dark:border-red-800/70 dark:bg-red-950/20'
                        : ($iou->isApproachingDue()
                            ? 'border-amber-300 bg-amber-50/60 dark:border-amber-800/70 dark:bg-amber-950/20'
                            : 'border-zinc-200 dark:border-zinc-700');
                @endphp
                <div wire:key="owed-{{ $iou->id }}" class="rounded-lg border p-4 {{ $cardHighlight }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-zinc-900 dark:text-white">
                                {{ $iou->borrower->name }}
                                <span class="text-xs font-normal text-zinc-500">{{ '@'.$iou->borrower->username }}</span>
                            </div>
                            <div class="text-sm text-zinc-600 dark:text-zinc-300">{{ $iou->description }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-zinc-900 dark:text-white">{{ $iou->formattedAmount() }}</div>
                            <flux:badge size="sm" :color="$iou->status->badgeColor()">{{ $iou->status->label() }}</flux:badge>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <div class="flex items-center gap-2">
                            <span>{{ __('Due') }} {{ $iou->due_date->format('M j, Y') }}</span>
                            @if ($iou->isOverdue())
                                <flux:badge size="sm" color="red">{{ __('Overdue') }}</flux:badge>
                            @elseif ($iou->isApproachingDue())
                                <flux:badge size="sm" color="amber">{{ __('Due Soon') }}</flux:badge>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($iou->status === \App\Enums\IouStatus::PendingApproval)
                                <flux:button size="sm" variant="primary" wire:click="approveIou({{ $iou->id }})">
                                    {{ __('Approve') }}
                                </flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="declineIou({{ $iou->id }})">
                                    {{ __('Decline') }}
                                </flux:button>
                            @elseif ($iou->status === \App\Enums\IouStatus::PendingConfirmation)
                                <flux:button size="sm" variant="primary" wire:click="confirmPayment({{ $iou->id }})">
                                    {{ __('Confirm Paid') }}
                                </flux:button>
                                <flux:button size="sm" variant="danger" wire:click="openDisputeModal({{ $iou->id }})">
                                    {{ __('Dispute') }}
                                </flux:button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <flux:text class="py-8 text-center">{{ __('Nobody owes you money right now.') }}</flux:text>
            @endforelse
        </section>
    </div>

    {{-- Create IOU Modal --}}
    <flux:modal wire:model="showCreateModal" class="max-w-lg">
        <form wire:submit="createIou" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Create a New IOU') }}</flux:heading>
                <flux:subheading>{{ __('Record money you owe a friend. They will be asked to approve it.') }}</flux:subheading>
            </div>

            @if ($this->friends->isEmpty())
                <flux:text>
                    {{ __('You need at least one friend before creating an IOU.') }}
                    <flux:link :href="route('friends')" wire:navigate>{{ __('Add friends now') }}</flux:link>
                </flux:text>
            @else
                <flux:select wire:model="lenderId" :label="__('Friend you owe')" placeholder="{{ __('Select a friend...') }}" required>
                    @foreach ($this->friends as $friend)
                        <flux:select.option value="{{ $friend->id }}">
                            {{ $friend->name }} ({{ '@'.$friend->username }})
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <flux:input
                            wire:model="amount"
                            :label="__('Amount')"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="25.00"
                            required
                        />
                    </div>
                    <flux:select wire:model="currency" :label="__('Currency')">
                        <flux:select.option value="USD">USD ($)</flux:select.option>
                        <flux:select.option value="EUR">EUR (€)</flux:select.option>
                        <flux:select.option value="GBP">GBP (£)</flux:select.option>
                        <flux:select.option value="CAD">CAD</flux:select.option>
                        <flux:select.option value="AUD">AUD</flux:select.option>
                        <flux:select.option value="JPY">JPY (¥)</flux:select.option>
                    </flux:select>
                </div>

                <flux:input
                    wire:model="description"
                    :label="__('What is this for?')"
                    type="text"
                    placeholder="{{ __('e.g., Lunch, Movie tickets') }}"
                    required
                />

                <div class="space-y-2">
                    <flux:input
                        wire:model="dueDate"
                        :label="__('Due date')"
                        type="date"
                        min="{{ today()->toDateString() }}"
                        required
                    />
                    <div class="flex flex-wrap gap-2">
                        <flux:button size="xs" variant="subtle" type="button" wire:click="setTimeframe('friday')">
                            {{ __('By this Friday') }}
                        </flux:button>
                        <flux:button size="xs" variant="subtle" type="button" wire:click="setTimeframe('week')">
                            {{ __('In 1 week') }}
                        </flux:button>
                        <flux:button size="xs" variant="subtle" type="button" wire:click="setTimeframe('month_end')">
                            {{ __('End of month') }}
                        </flux:button>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" type="button" wire:click="$set('showCreateModal', false)">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button variant="primary" type="submit" data-test="submit-iou-button">
                        {{ __('Send IOU Request') }}
                    </flux:button>
                </div>
            @endif
        </form>
    </flux:modal>

    {{-- Dispute Payment Modal --}}
    <flux:modal wire:model="showDisputeModal" class="max-w-md">
        <form wire:submit="disputePayment" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ __('Dispute Payment') }}</flux:heading>
                <flux:subheading>{{ __('Return this IOU to Active and optionally leave a note for your friend.') }}</flux:subheading>
            </div>

            <flux:textarea
                wire:model="disputeNote"
                :label="__('Note (optional)')"
                rows="3"
                placeholder="{{ __('e.g., Haven\'t received the Venmo transfer yet.') }}"
            />

            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" type="button" wire:click="$set('showDisputeModal', false)">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button variant="danger" type="submit">
                    {{ __('Reject & Return to Active') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
