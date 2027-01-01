<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: int, 1: string}> */
    public static function errorPages(): array
    {
        return [
            'not found' => [404, 'Page not found'],
            'expired' => [419, 'This page expired'],
            'throttled' => [429, 'Too many attempts'],
            'server error' => [500, 'Something went wrong'],
            'maintenance' => [503, 'Back in a moment'],
        ];
    }

    #[DataProvider('errorPages')]
    public function test_branded_error_page_renders(int $status, string $title): void
    {
        Route::get('/_error', fn () => abort($status));

        $this->get('/_error')->assertStatus($status)->assertSee($title);
    }

    public function test_forbidden_page_explains_why(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/dashboard')
            ->assertForbidden()->assertSee('You do not have access to this area.');
    }
}
