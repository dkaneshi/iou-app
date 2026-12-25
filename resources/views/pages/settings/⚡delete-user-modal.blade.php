<?php

use App\Concerns\PasswordValidationRules;
use App\Enums\IouStatus;
use App\Livewire\Actions\Logout;
use App\Models\Iou;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    public string $confirmEmail = '';

    #[Computed]
    public function hasPassword(): bool
    {
        return filled(Auth::user()->password);
    }

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $user = Auth::user();

        if ($this->hasPassword) {
            $this->validate([
                'password' => $this->currentPasswordRules(),
            ]);
        } else {
            $this->validate([
                'confirmEmail' => ['required', 'string', Rule::in([$user->email])],
            ], [
                'confirmEmail.in' => __('The email address does not match your account.'),
            ]);
        }

        $hasOpenIous = Iou::query()
            ->where(function ($query) use ($user): void {
                $query->where('borrower_id', $user->id)
                    ->orWhere('lender_id', $user->id);
            })
            ->whereIn('status', [
                IouStatus::PendingApproval,
                IouStatus::Active,
                IouStatus::PendingConfirmation,
            ])
            ->exists();

        if ($hasOpenIous) {
            $this->addError('deleteUser', __('You cannot delete your account while you have open IOUs. Please settle or close them first.'));

            return;
        }

        tap($user, $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

            <flux:subheading>
                @if ($this->hasPassword)
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                @else
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please type your email address (:email) to confirm.', ['email' => auth()->user()->email]) }}
                @endif
            </flux:subheading>
        </div>

        @error('deleteUser')
            <flux:callout variant="danger" :heading="$message" />
        @enderror

        @if ($this->hasPassword)
            <flux:input wire:model="password" :label="__('Password')" type="password" viewable />
        @else
            <flux:input wire:model="confirmEmail" :label="__('Confirm your email address')" type="email" :placeholder="auth()->user()->email" />
        @endif

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </div>
    </form>
</flux:modal>
