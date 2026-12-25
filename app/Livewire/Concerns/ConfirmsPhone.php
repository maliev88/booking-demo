<?php

namespace App\Livewire\Concerns;

use App\Services\PhoneCode;
use App\Support\Phone;
use Illuminate\Validation\ValidationException;

/** Два шага формы: данные с телефоном, затем код. Данные и код проверяются вместе на втором шаге. */
trait ConfirmsPhone
{
    public string $phone = '';

    public string $code = '';

    public bool $codeSent = false;

    public function sendCode(): void
    {
        $this->validateForm();
        $this->reset('code');
        $this->codeSent = true;
    }

    public function changeDetails(): void
    {
        $this->reset('code', 'codeSent');
        $this->resetValidation();
    }

    protected function normalizedPhone(): string
    {
        return Phone::normalize($this->phone)
            ?? throw ValidationException::withMessages(['phone' => 'Введите номер в формате +7 900 123-45-67.']);
    }

    protected function verifiedPhone(): string
    {
        $phone = $this->normalizedPhone();
        app(PhoneCode::class)->verify($phone, $this->code);

        return $phone;
    }

    abstract protected function validateForm(): void;
}
