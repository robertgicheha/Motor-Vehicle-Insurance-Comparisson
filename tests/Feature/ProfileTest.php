<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_profile_update_marks_profile_completed(): void
    {
        $user = User::factory()->create(['profile_completed' => false]);

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue($user->fresh()->profile_completed);
    }

    public function test_profile_update_rejects_non_image_avatar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'avatar' => UploadedFile::fake()->create('evil.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['avatar']);
    }
}
