<?php

namespace Tests\Feature;

use App\Enums\SupportStatus;
use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSupportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->customer = User::factory()->create(['full_name' => 'Amina Ali']);
    }

    private function ticket(array $attributes = []): SupportMessage
    {
        return $this->customer->supportMessages()->create($attributes + [
            'subject' => 'Late order', 'message' => 'Where is it?', 'status' => SupportStatus::Open,
        ]);
    }

    public function test_message_reaches_the_admin_and_the_reply_reaches_the_customer(): void
    {
        $this->actingAs($this->customer)->post('/support', ['subject' => 'Late order', 'message' => 'Where is it?']);
        $ticket = SupportMessage::firstOrFail();
        $this->assertDatabaseHas('notifications', ['user_id' => $this->admin->id, 'title' => 'New support message']);

        $this->actingAs($this->admin)->get('/admin/support')->assertOk()->assertSee('Late order')->assertSee('Amina Ali');
        $this->patch(route('admin.support.update', $ticket), ['status' => 'resolved', 'admin_response' => 'Two minutes away.'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notifications', ['user_id' => $this->customer->id, 'title' => 'Support replied to your message']);
        $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $this->admin->id, 'action' => 'support.reply']);
        $this->actingAs($this->customer)->get('/support')->assertSee('Two minutes away.')->assertSee('Resolved');
    }

    public function test_resolving_needs_a_reply(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->admin)->patch(route('admin.support.update', $ticket), ['status' => 'resolved'])
            ->assertSessionHasErrorsIn("ticket{$ticket->id}", 'admin_response');

        $this->assertSame(SupportStatus::Open, $ticket->fresh()->status);
    }

    public function test_empty_reply_keeps_the_one_already_sent(): void
    {
        $ticket = $this->ticket(['admin_response' => 'On its way.', 'status' => SupportStatus::Resolved]);

        $this->actingAs($this->admin)->patch(route('admin.support.update', $ticket), ['status' => 'closed', 'admin_response' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('On its way.', $ticket->fresh()->admin_response);
        $this->assertSame(SupportStatus::Closed, $ticket->fresh()->status);
    }

    public function test_inbox_filters_by_status_and_search(): void
    {
        $this->ticket();
        $this->ticket(['subject' => 'Refund question', 'status' => SupportStatus::Closed]);

        $this->actingAs($this->admin)->get('/admin/support?status=closed')->assertSee('Refund question')->assertDontSee('Late order');
        $this->get('/admin/support?q=Late')->assertSee('Late order')->assertDontSee('Refund question');
    }

    public function test_only_admins_can_open_or_answer(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->customer)->get('/admin/support')->assertForbidden();
        $this->patch(route('admin.support.update', $ticket), ['status' => 'closed'])->assertForbidden();
    }
}
