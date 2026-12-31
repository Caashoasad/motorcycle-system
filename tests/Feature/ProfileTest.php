<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_account_roles_can_open_their_own_profile_editor(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)
                ->get(route('profile.edit'))
                ->assertOk()
                ->assertSee('Profile photos');
        }
    }

    public function test_all_account_roles_can_update_their_own_profile_details(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->role($role)->create();
            $updatedName = "{$role->label()} Account";

            $this->actingAs($user)
                ->from(route('profile.edit'))
                ->put(route('profile.update'), [
                    'full_name' => $updatedName,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ])
                ->assertRedirect(route('profile.edit'))
                ->assertSessionHasNoErrors();

            $this->assertSame($updatedName, $user->fresh()->full_name);
        }
    }

    public function test_user_can_replace_profile_and_cover_images(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $oldProfileImage = "profiles/{$user->id}/profile/old.jpg";
        $oldCoverImage = "profiles/{$user->id}/cover/old.jpg";
        Storage::disk('public')->put($oldProfileImage, 'old profile image');
        Storage::disk('public')->put($oldCoverImage, 'old cover image');
        $user->update(['profile_image' => $oldProfileImage, 'cover_image' => $oldCoverImage]);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'full_name' => 'Amina Yusuf',
                'email' => $user->email,
                'phone' => $user->phone,
                'profile_image' => UploadedFile::fake()->image('profile.png'),
                'cover_image' => UploadedFile::fake()->image('cover.jpg'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotSame($oldProfileImage, $user->profile_image);
        $this->assertNotSame($oldCoverImage, $user->cover_image);
        Storage::disk('public')->assertExists($user->profile_image);
        Storage::disk('public')->assertExists($user->cover_image);
        Storage::disk('public')->assertMissing($oldProfileImage);
        Storage::disk('public')->assertMissing($oldCoverImage);
    }

    public function test_non_image_upload_is_rejected_without_changing_the_saved_profile_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $oldProfileImage = "profiles/{$user->id}/profile/old.jpg";
        Storage::disk('public')->put($oldProfileImage, 'old profile image');
        $user->update(['profile_image' => $oldProfileImage]);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'profile_image' => UploadedFile::fake()->create('profile.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['profile_image' => 'The profile image field must be an image.']);

        $this->assertSame($oldProfileImage, $user->fresh()->profile_image);
        Storage::disk('public')->assertExists($oldProfileImage);
    }

    public function test_guest_is_redirected_to_login_from_the_profile_editor(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }
}
