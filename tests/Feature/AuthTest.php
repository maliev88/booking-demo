<?php

namespace Tests\Feature;

use App\Livewire\Login;
use App\Livewire\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registration(string $phone = '8 (900) 123-45-67')
    {
        return Livewire::test(Register::class)
            ->set(['firstName' => 'Анна', 'lastName' => 'Смирнова', 'phone' => $phone])
            ->call('sendCode');
    }

    public function test_registers_without_business_name(): void
    {
        $this->registration()->assertSet('codeSent', true)->set('code', '0000')->call('submit')->assertRedirect('/schedule');

        $user = User::query()->sole();
        $this->assertSame('+79001234567', $user->phone);
        $this->assertNull($user->business_name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_requires_name_and_valid_phone(): void
    {
        Livewire::test(Register::class)->call('sendCode')->assertHasErrors(['firstName', 'lastName', 'phone'])->assertSet('codeSent', false);
        $this->registration('123')->assertHasErrors('phone')->assertSet('codeSent', false);
    }

    public function test_wrong_code_does_not_create_user(): void
    {
        $this->registration()->set('code', '1111')->call('submit')->assertHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    public function test_five_wrong_codes_lock_the_phone_for_a_minute(): void
    {
        $this->user();
        $login = Livewire::test(Login::class)->set('phone', '+79001234567')->call('sendCode')->set('code', '9999');
        for ($i = 0; $i < 5; $i++) {
            $login->call('submit');
        }

        $login->set('code', '0000')->call('submit')->assertHasErrors('code');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $login->call('submit')->assertHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_existing_client_becomes_admin_and_keeps_the_account(): void
    {
        $client = $this->user();

        $this->registration()->set(['code' => '0000', 'businessName' => 'Студия'])->call('submit');

        $this->assertDatabaseCount('users', 1);
        $this->assertSame(['Иван', 'Студия'], [$client->refresh()->first_name, $client->business_name]);
    }

    public function test_login_finds_account_in_any_phone_format(): void
    {
        $user = $this->user();

        Livewire::test(Login::class)->set('phone', '8 900 123-45-67')->call('sendCode')->set('code', '0000')->call('submit')->assertRedirect('/my');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_unknown_phone_shows_error(): void
    {
        Livewire::test(Login::class)->set('phone', '+79001234567')->call('sendCode')->set('code', '0000')->call('submit')->assertHasErrors('phone');
        $this->assertGuest();
    }

    public function test_private_pages_require_login(): void
    {
        foreach (['/schedule', '/my', '/webhooks'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->get('/')->assertOk();
    }
}
