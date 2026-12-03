<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rejects_attempts_after_five_requests_in_one_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login'), [
                'phone' => '+221770000000',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post(route('login'), [
            'phone' => '+221770000000',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_login_with_non_string_phone_returns_validation_error(): void
    {
        $this->post(route('login'), [
            'phone' => ['+221770000000'],
            'password' => 'wrong-password',
        ])->assertRedirect()->assertSessionHasErrors('phone');
    }

    public function test_login_rate_limit_is_scoped_to_phone_and_ip(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login'), [
                'phone' => '+221770000000',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post(route('login'), [
            'phone' => '+221770000001',
            'password' => 'wrong-password',
        ])->assertRedirect();
    }

    public function test_registration_rejects_attempts_after_five_requests_in_one_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('register'), [])->assertSessionHasErrors();
        }

        $this->post(route('register'), [])->assertTooManyRequests();
    }

    public function test_account_email_updates_are_limited_to_five_requests_per_minute(): void
    {
        $user = User::factory()->create(['email' => null]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($user)
                ->put(route('account.email.update'), ['email' => 'seller@gmail.com'])
                ->assertRedirect(route('dashboard'));
        }

        $this->actingAs($user)
            ->put(route('account.email.update'), ['email' => 'seller@gmail.com'])
            ->assertTooManyRequests();
    }

    public function test_whatsapp_order_clicks_are_throttled_and_not_logged_after_the_limit(): void
    {
        $user = User::factory()->create();
        $shop = Shop::create([
            'user_id' => $user->id,
            'name' => 'Demo Shop',
            'slug' => 'demo-shop',
            'phone' => '+221770000000',
        ]);
        $product = $shop->products()->create([
            'name' => 'Sac wax',
            'price' => 12000,
        ]);

        for ($click = 1; $click <= 30; $click++) {
            $this->get(route('orders.whatsapp', $product))->assertRedirect();
        }

        $this->get(route('orders.whatsapp', $product))->assertTooManyRequests();
        $this->assertSame(30, $product->clicks()->count());
    }
}
