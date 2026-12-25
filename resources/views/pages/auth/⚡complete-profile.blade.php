<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::auth')] #[Title('Choose your username')] class extends Component
{
    use ProfileValidationRules;

    public string $username = '';

    public function mount(): void
    {
        $user = Auth::user();

        if ($user !== null && filled($user->username)) {
            $this->redirectRoute('dashboard', navigate: true);
        }
    }

    public function save(): void
    {
        $user = Auth::user();
        $this->username = Str::lower(trim($this->username));

        $validated = $this->validate([
            'username' => $this->usernameRules($user->id),
        ]);

        $user->update(['username' => $validated['username']]);

        $this->redirectRoute('dashboard', navigate: true);
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header
        :title="__('Choose a username')"
        :description="__('Pick a unique username so your friends can find you on IOU Friends.')"
    />

    <form wire:submit="save" class="flex flex-col gap-6">
        <flux:input
            wire:model="username"
            :label="__('Username')"
            type="text"
            required
            autofocus
            placeholder="alex_dev"
            description="{{ __('3–30 characters: letters, numbers, dashes, or underscores.') }}"
        />

        <flux:button variant="primary" type="submit" class="w-full" data-test="complete-profile-button">
            {{ __('Continue to Dashboard') }}
        </flux:button>
    </form>
</div>
