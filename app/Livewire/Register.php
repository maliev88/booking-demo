<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfirmsPhone;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Регистрация')]
class Register extends Component
{
    use ConfirmsPhone;

    public string $firstName = '';

    public string $lastName = '';

    public string $businessName = '';

    public function submit(): void
    {
        $this->validateForm();
        $phone = $this->verifiedPhone();

        $user = User::query()->firstOrCreate(['phone' => $phone], [
            'first_name' => trim($this->firstName),
            'last_name' => trim($this->lastName),
        ]);

        if (trim($this->businessName) !== '') {
            $user->update(['business_name' => trim($this->businessName)]);
        }

        Auth::login($user, remember: true);
        $this->redirectRoute('schedule');
    }

    protected function validateForm(): void
    {
        $this->validate([
            'firstName' => 'required|string|max:100',
            'lastName' => 'required|string|max:100',
            'businessName' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30',
        ]);
        $this->normalizedPhone();
    }

    public function render()
    {
        return view('livewire.register');
    }
}
