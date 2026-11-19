<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegisterEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_accepts_and_normalizes_a_valid_email(): void
    {
        $this->post(route('register'), [
            'first_name' => 'Awa',
            'last_name' => 'Diop',
            'phone' => '+221770000010',
            'email' => '  AWA@GMAIL.COM ',
            'address' => 'Dakar',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect(route('shops.create'));

        $this->assertDatabaseHas('users', [
            'phone' => '+221770000010',
            'email' => 'awa@gmail.com',
        ]);
    }

    public function test_registration_form_exposes_an_email_input(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('type="email"', false)
            ->assertSee('autocomplete="email"', false);
    }

    public function test_registration_rejects_an_invalid_email(): void
    {
        $this->from(route('register'))->post(route('register'), [
            'first_name' => 'Awa',
            'last_name' => 'Diop',
            'phone' => '+221770000011',
            'email' => 'not-an-email',
            'address' => 'Dakar',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_duplicate_email_registration_uses_the_generic_message(): void
    {
        User::factory()->create(['email' => 'existing@gmail.com']);

        $this->from(route('register'))->post(route('register'), [
            'first_name' => 'Awa',
            'last_name' => 'Diop',
            'phone' => '+221770000012',
            'email' => 'EXISTING@gmail.com',
            'address' => 'Dakar',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertSessionHasErrors([
            'email' => 'Impossible de créer un compte avec ces informations.',
        ]);
    }

    public function test_existing_user_without_email_can_add_one_from_the_dashboard(): void
    {
        $user = User::factory()->create(['email' => null]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Ajoutez votre e-mail pour pouvoir récupérer votre compte.')
            ->assertSee('autocomplete="email"', false);

        $this->put(route('account.email.update'), ['email' => '  SELLER@GMAIL.COM '])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'seller@gmail.com',
        ]);

        $this->get(route('dashboard'))->assertDontSeeText('Ajoutez votre e-mail pour pouvoir récupérer votre compte.');
    }

    public function test_email_migration_can_be_reversed_and_reapplied(): void
    {
        $migration = require database_path('migrations/2026_11_19_000001_add_email_to_users_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('users', 'email'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('users', 'email'));
    }
}
