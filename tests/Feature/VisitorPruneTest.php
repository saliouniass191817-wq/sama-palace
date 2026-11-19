<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VisitorPruneTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_prune_removes_only_records_older_than_ninety_days(): void
    {
        $now = now();
        $records = [
            [
                'visitor_hash' => str_repeat('a', 64),
                'visited_on' => $now->copy()->subDays(91)->toDateString(),
                'scope_key' => 'site',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'visitor_hash' => str_repeat('b', 64),
                'visited_on' => $now->copy()->subDays(90)->toDateString(),
                'scope_key' => 'site',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];
        DB::table('visitor_visits')->insert($records);

        $this->artisan('visitors:prune')->assertExitCode(0);

        $this->assertDatabaseMissing('visitor_visits', ['visitor_hash' => str_repeat('a', 64)]);
        $this->assertDatabaseHas('visitor_visits', ['visitor_hash' => str_repeat('b', 64)]);
    }
}
