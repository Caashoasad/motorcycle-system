<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Locale;
use App\Support\StoredText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_see_the_default_language_until_they_choose_another(): void
    {
        config(['mdms.default_locale' => 'so']);

        $this->get('/login')->assertOk()->assertSee('<html lang="so">', false)->assertSee('Ku soo dhawow mar kale');

        $this->from('/login')->get('/language/en')->assertRedirect('/login')->assertCookie(Locale::COOKIE, 'en');
        $this->withCookie(Locale::COOKIE, 'en')->get('/login')->assertSee('<html lang="en">', false)->assertSee('Welcome back');
    }

    public function test_unknown_languages_are_refused(): void
    {
        $this->get('/language/fr')->assertNotFound();
        $this->withCookie(Locale::COOKIE, 'fr')->get('/login')->assertOk()->assertSee('Welcome back');
    }

    public function test_customers_get_errors_and_saved_notifications_in_somali(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        app(Notifier::class)->send($customer->id, 'Order MD-1 delivered', 'Food Order received. We will notify you as it progresses.');

        $this->actingAs($customer)->withCookie(Locale::COOKIE, 'so');

        $this->get('/notifications')->assertOk()
            ->assertSee('Dalabka MD-1 waa la keenay')
            ->assertSee('Dalab cunto waa na soo gaaray.');
        $this->post('/customer/addresses', [])->assertSessionHasErrors(['full_address' => 'Fadlan buuxi cinwaanka oo dhan.']);
    }

    #[DataProvider('staffDashboards')]
    public function test_staff_dashboards_follow_the_chosen_language(UserRole $role, string $url, string $somali, string $english): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);

        $this->withCookie(Locale::COOKIE, 'so')->get($url)->assertOk()->assertSee('<html lang="so"', false)->assertSee($somali);
        $this->withCookie(Locale::COOKIE, 'en')->get($url)->assertOk()->assertSee('<html lang="en"', false)->assertSee($english);
    }

    public function test_unknown_pages_show_the_error_in_the_chosen_language(): void
    {
        $this->withCookie(Locale::COOKIE, 'so')->get('/no-such-page')->assertNotFound()->assertSee('Bogga lama helin');
        $this->getJson('/api/no-such-page')->assertNotFound()->assertJsonStructure(['message']);
    }

    /** @return array<string, array{UserRole, string, string, string}> */
    public static function staffDashboards(): array
    {
        return [
            'admin' => [UserRole::Admin, '/admin/dashboard', 'Xaaladda darawallada', 'Driver status'],
            'driver' => [UserRole::Driver, '/driver/dashboard', 'Fadlan la xiriir caawimaadda', 'Please contact support'],
            'merchant' => [UserRole::Merchant, '/merchant/dashboard', 'Akoonkani ganacsi kuma diiwaangashana', 'No business profile found for this account'],
        ];
    }

    #[DataProvider('savedSentences')]
    public function test_saved_sentences_are_recognised(string $saved, string $expected): void
    {
        app()->setLocale('so');

        $this->assertSame($expected, StoredText::translate($saved));
    }

    /** @return array<string, array{string, string}> */
    public static function savedSentences(): array
    {
        return [
            'status label is translated too' => ['Order MD-1: Preparing', 'Dalabka MD-1: La diyaarinayo'],
            'activity log entry' => ['Set driver #4 Ali Omar to blocked', 'Darawal #4 Ali Omar waxaa laga dhigay: La xiray'],
            'typed reason is kept' => ['Declined by the shop: Out of rice', 'Dukaanku wuu diiday: Out of rice'],
            'declined without a reason' => ['Ali declined the job. Looking for another driver.', 'Ali wuu diiday. Darawal kale ayaa la raadinayaa.'],
            'unknown text is left alone' => ['Please call first', 'Please call first'],
        ];
    }
}
