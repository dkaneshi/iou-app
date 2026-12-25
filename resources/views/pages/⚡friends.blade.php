<?php

use App\Enums\FriendshipStatus;
use App\Models\Friendship;
use App\Models\User;
use App\Notifications\FriendRequestNotification;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Friends')] class extends Component
{
    public string $search = '';

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function searchResults(): Collection
    {
        $term = trim($this->search);

        if (mb_strlen($term) < 2) {
            return new Collection;
        }

        $like = '%'.str_replace('%', '', $term).'%';
        $exactEmail = Str::lower($term);

        return User::query()
            ->where('id', '!=', Auth::id())
            ->whereNotNull('username')
            ->where(function ($query) use ($like, $exactEmail): void {
                $query->where('username', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('email', $exactEmail);
            })
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    /**
     * Preload friendship rows for all search results in a single query.
     *
     * @return array<int, Friendship>
     */
    #[Computed]
    public function searchRelations(): array
    {
        $meId = (int) Auth::id();
        $ids = $this->searchResults->pluck('id')->all();

        if ($ids === []) {
            return [];
        }

        $pairKeys = array_map(fn (int $id): string => Friendship::pairKey($meId, $id), $ids);

        return Friendship::query()
            ->whereIn('pair_key', $pairKeys)
            ->get()
            ->keyBy(fn (Friendship $f): int => $f->requester_id === $meId ? $f->addressee_id : $f->requester_id)
            ->all();
    }

    /**
     * @return Collection<int, Friendship>
     */
    #[Computed]
    public function incomingRequests(): Collection
    {
        return Auth::user()
            ->receivedFriendRequests()
            ->where('status', FriendshipStatus::Pending)
            ->with('requester')
            ->latest()
            ->get();
    }

    /**
     * @return Collection<int, Friendship>
     */
    #[Computed]
    public function outgoingRequests(): Collection
    {
        return Auth::user()
            ->sentFriendRequests()
            ->where('status', FriendshipStatus::Pending)
            ->with('addressee')
            ->latest()
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function friends(): Collection
    {
        return Auth::user()->friends();
    }

    public function sendRequest(int $userId): void
    {
        $me = Auth::user();
        $target = User::query()->findOrFail($userId);

        if ($target->id === $me->id) {
            return;
        }

        try {
            $outcome = DB::transaction(function () use ($me, $target): string {
                $existing = Friendship::query()
                    ->where('pair_key', Friendship::pairKey($me->id, $target->id))
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    if ($existing->status === FriendshipStatus::Accepted) {
                        return 'already_friends';
                    }

                    if ($existing->status === FriendshipStatus::Pending) {
                        if ($existing->addressee_id === $me->id) {
                            $existing->update(['status' => FriendshipStatus::Accepted]);

                            return 'auto_accepted';
                        }

                        return 'already_pending';
                    }

                    // Re-open a previously declined request with current user as requester
                    $existing->update([
                        'requester_id' => $me->id,
                        'addressee_id' => $target->id,
                        'status' => FriendshipStatus::Pending,
                    ]);

                    return 'sent';
                }

                Friendship::create([
                    'requester_id' => $me->id,
                    'addressee_id' => $target->id,
                    'status' => FriendshipStatus::Pending,
                ]);

                return 'sent';
            });
        } catch (UniqueConstraintViolationException) {
            Flux::toast(variant: 'warning', text: __('A friend request is already pending.'));

            return;
        }

        if ($outcome === 'already_friends') {
            Flux::toast(variant: 'warning', text: __('You are already friends.'));

            return;
        }

        if ($outcome === 'already_pending') {
            Flux::toast(variant: 'warning', text: __('A friend request is already pending.'));

            return;
        }

        if ($outcome === 'auto_accepted') {
            $target->notify(new FriendRequestNotification($me, 'accepted'));
            Flux::toast(variant: 'success', text: __('You and :name are now friends!', ['name' => $target->name]));

            return;
        }

        $target->notify(new FriendRequestNotification($me, 'received'));

        Flux::toast(variant: 'success', text: __('Friend request sent to :name.', ['name' => $target->name]));
    }

    public function acceptRequest(int $friendshipId): void
    {
        $me = Auth::user();
        $friendship = Friendship::query()
            ->where('id', $friendshipId)
            ->where('addressee_id', $me->id)
            ->where('status', FriendshipStatus::Pending)
            ->with('requester')
            ->firstOrFail();

        $friendship->update(['status' => FriendshipStatus::Accepted]);
        $friendship->requester->notify(new FriendRequestNotification($me, 'accepted'));

        Flux::toast(variant: 'success', text: __('You and :name are now friends!', ['name' => $friendship->requester->name]));
    }

    public function declineRequest(int $friendshipId): void
    {
        $friendship = Friendship::query()
            ->where('id', $friendshipId)
            ->where('addressee_id', Auth::id())
            ->where('status', FriendshipStatus::Pending)
            ->firstOrFail();

        $friendship->update(['status' => FriendshipStatus::Declined]);

        Flux::toast(variant: 'success', text: __('Friend request declined.'));
    }

    public function cancelRequest(int $friendshipId): void
    {
        $friendship = Friendship::query()
            ->where('id', $friendshipId)
            ->where('requester_id', Auth::id())
            ->where('status', FriendshipStatus::Pending)
            ->firstOrFail();

        $friendship->delete();

        Flux::toast(variant: 'success', text: __('Friend request cancelled.'));
    }

    public function removeFriend(int $userId): void
    {
        $friendship = Auth::user()->friendshipWith($userId);

        if ($friendship !== null && $friendship->status === FriendshipStatus::Accepted) {
            $friendship->delete();
            Flux::toast(variant: 'success', text: __('Friend removed.'));
        }
    }
}; ?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <div>
        <flux:heading size="xl">{{ __('Friends') }}</flux:heading>
        <flux:subheading>{{ __('Find friends by username or email to start tracking IOUs together.') }}</flux:subheading>
    </div>

    {{-- Search Users --}}
    <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            :label="__('Find people')"
            placeholder="{{ __('Search by username or email address...') }}"
            clearable
        />

        @if (mb_strlen(trim($search)) >= 2)
            <div class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->searchResults as $person)
                    @php
                        $relation = $this->searchRelations[$person->id] ?? null;
                    @endphp
                    <div wire:key="search-{{ $person->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="flex items-center gap-3">
                            <flux:avatar :src="$person->avatar" :name="$person->name" :initials="$person->initials()" size="sm" />
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $person->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ '@'.$person->username }}
                                </div>
                            </div>
                        </div>

                        <div>
                            @if ($relation?->status === \App\Enums\FriendshipStatus::Accepted)
                                <flux:badge color="green">{{ __('Friends') }}</flux:badge>
                            @elseif ($relation?->status === \App\Enums\FriendshipStatus::Pending && $relation->requester_id === auth()->id())
                                <flux:badge color="amber">{{ __('Request Sent') }}</flux:badge>
                            @elseif ($relation?->status === \App\Enums\FriendshipStatus::Pending)
                                <flux:button size="sm" variant="primary" wire:click="acceptRequest({{ $relation->id }})">
                                    {{ __('Accept Request') }}
                                </flux:button>
                            @else
                                <flux:button size="sm" variant="primary" icon="user-plus" wire:click="sendRequest({{ $person->id }})">
                                    {{ __('Add Friend') }}
                                </flux:button>
                            @endif
                        </div>
                    </div>
                @empty
                    <flux:text class="py-4 text-center">{{ __('No users found matching ":term".', ['term' => $search]) }}</flux:text>
                @endforelse
            </div>
        @endif
    </div>

    {{-- Incoming Friend Requests --}}
    @if ($this->incomingRequests->isNotEmpty())
        <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-5 dark:border-amber-800/60 dark:bg-amber-950/20">
            <flux:heading size="lg" class="mb-3">{{ __('Incoming Friend Requests') }}</flux:heading>
            <div class="divide-y divide-amber-200/70 dark:divide-amber-800/40">
                @foreach ($this->incomingRequests as $request)
                    <div wire:key="incoming-{{ $request->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="flex items-center gap-3">
                            <flux:avatar :src="$request->requester->avatar" :name="$request->requester->name" :initials="$request->requester->initials()" size="sm" />
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $request->requester->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ '@'.$request->requester->username }} · {{ $request->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <flux:button size="sm" variant="primary" wire:click="acceptRequest({{ $request->id }})">
                                {{ __('Accept') }}
                            </flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="declineRequest({{ $request->id }})">
                                {{ __('Decline') }}
                            </flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Friends List --}}
    <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-3 flex items-center justify-between">
            <flux:heading size="lg">{{ __('Your Friends') }} ({{ $this->friends->count() }})</flux:heading>
        </div>

        @if ($this->friends->isEmpty())
            <flux:text class="py-6 text-center">
                {{ __('You have no friends added yet. Search above to send your first friend request!') }}
            </flux:text>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($this->friends as $friend)
                    <div wire:key="friend-{{ $friend->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="flex items-center gap-3">
                            <flux:avatar :src="$friend->avatar" :name="$friend->name" :initials="$friend->initials()" size="sm" />
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $friend->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ '@'.$friend->username }} · {{ $friend->email }}
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <flux:button size="sm" variant="subtle" :href="route('dashboard', ['lender' => $friend->id])" wire:navigate>
                                {{ __('New IOU') }}
                            </flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="removeFriend({{ $friend->id }})" wire:confirm="{{ __('Remove :name from your friends?', ['name' => $friend->name]) }}">
                                {{ __('Remove') }}
                            </flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Outgoing Requests --}}
    @if ($this->outgoingRequests->isNotEmpty())
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="lg" class="mb-3">{{ __('Sent Requests') }}</flux:heading>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($this->outgoingRequests as $request)
                    <div wire:key="outgoing-{{ $request->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="flex items-center gap-3">
                            <flux:avatar :src="$request->addressee->avatar" :name="$request->addressee->name" :initials="$request->addressee->initials()" size="sm" />
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $request->addressee->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ '@'.$request->addressee->username }} · {{ __('Sent') }} {{ $request->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                        <flux:button size="sm" variant="ghost" wire:click="cancelRequest({{ $request->id }})">
                            {{ __('Cancel') }}
                        </flux:button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
