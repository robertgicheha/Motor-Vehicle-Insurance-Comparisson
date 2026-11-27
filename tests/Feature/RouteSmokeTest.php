<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Hits every parameter-less GET route as each kind of visitor and asserts
 * nothing blows up with a server error.
 */
class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    /** Routes that call external services or stream binaries; exercised elsewhere. */
    private const SKIP = ['up', 'storage/{path}', 'sanctum/csrf-cookie', 'logout'];

    private function getRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods()) && ! str_contains($r->uri(), '{') && ! in_array($r->uri(), self::SKIP))
            ->map(fn ($r) => '/'.ltrim($r->uri(), '/'))
            ->unique()->values()->all();
    }

    private function crawl(?User $user): array
    {
        $failures = [];
        foreach ($this->getRoutes() as $uri) {
            $client = $user ? $this->actingAs($user) : $this;
            $status = $client->get($uri)->getStatusCode();
            if ($status >= 500) {
                $failures[] = "$status $uri";
            }
        }

        return $failures;
    }

    public function test_guest_never_gets_server_errors(): void
    {
        $this->assertSame([], $this->crawl(null));
    }

    public function test_user_never_gets_server_errors(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->assertSame([], $this->crawl($user));
    }

    public function test_admin_never_gets_server_errors(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $this->assertSame([], $this->crawl($user));
    }

    public function test_admin_area_is_forbidden_to_regular_users(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
    }

    public function test_guest_is_redirected_from_admin(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }
}
