<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guests opening the root URL are sent to the login page.
     */
    public function test_the_root_url_redirects_guests_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    /**
     * Every migration runs on the in-memory SQLite test database.
     */
    public function test_all_migrations_run_on_the_test_database(): void
    {
        $migrationFileCount = count(glob(database_path('migrations/*.php')));

        $this->assertSame($migrationFileCount, DB::table('migrations')->count());
    }
}
