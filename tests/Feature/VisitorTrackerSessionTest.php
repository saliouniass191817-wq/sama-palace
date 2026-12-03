<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VisitorTrackerSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_page_views_write_once_per_scope_in_the_same_session_and_day(): void
    {
        $owner = User::factory()->create();
        $shop = Shop::create([
            'user_id' => $owner->id,
            'name' => 'Tracked Shop',
            'slug' => 'tracked-shop',
            'phone' => '+221770000020',
        ]);
        $visitorWrites = 0;
        DB::listen(function (QueryExecuted $query) use (&$visitorWrites): void {
            // insertOrIgnore() compiles differently per driver: "insert or ignore"
            // (SQLite), "insert ignore" (MySQL) or "insert ... on conflict do nothing"
            // (PostgreSQL). Count any insert into the table.
            if (preg_match('/^insert\b.*?\binto [`"]?visitor_visits[`"]?/i', $query->sql) === 1) {
                $visitorWrites++;
            }
        });

        $this->recordVisit(route('home'));
        $this->recordVisit(route('shops.public', $shop->slug));
        $this->recordVisit(route('shops.public', $shop->slug));

        $this->assertSame(2, $visitorWrites);
        $this->assertDatabaseCount('visitor_visits', 2);
    }

    private function recordVisit(string $url): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])
            ->withHeader('User-Agent', 'Mozilla/5.0')
            ->get($url)
            ->assertOk();
    }
}
