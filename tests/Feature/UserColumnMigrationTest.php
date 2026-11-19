<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserColumnMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_uses_normalized_snake_case_columns(): void
    {
        $columns = Schema::getColumnListing('users');

        $this->assertContains('first_name', $columns);
        $this->assertContains('last_name', $columns);
        $this->assertContains('address', $columns);
        $this->assertNotContains('firstName', $columns);
        $this->assertNotContains('lastName', $columns);
        $this->assertNotContains('adress', $columns);
    }

    public function test_users_role_index_is_removed_without_removing_the_role_column(): void
    {
        $indexNames = array_column(Schema::getIndexes('users'), 'name');

        $this->assertContains('role', Schema::getColumnListing('users'));
        $this->assertNotContains('users_role_index', $indexNames);
    }
}
