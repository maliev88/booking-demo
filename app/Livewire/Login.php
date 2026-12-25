<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfirmsPhone;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Вход')]
class Login extends Component
{
    use ConfirmsPhone;

    public function submit(): void
    {
        $this->validateForm();
        $user = User::query()->firstWhere('phone', $this->verifiedPhone());

        if (! $user) {
            $this->changeDetails();

            throw ValidationException::withMessages([
                'phone' => 'По этому номеру нет ни расписания, ни записей. Проверьте номер или создайте расписание.',
            ]);
        }

        Auth::login($user, remember: true);
        $this->redirectIntended(route($user->schedule()->exists() ? 'schedule' : 'my'));
    }

    protected function validateForm(): void
    {
        $this->validate(['phone' => 'required|string|max:30']);
        $this->normalizedPhone();
    }

    public function render()
    {
        return view('livewire.login');
    }
}
