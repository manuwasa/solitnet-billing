<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Services\FakeRouterOsService;
use App\Services\RouterOsService;
use App\Services\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * TicketStatus enum cast: index renders status labels (Blade coverage) and the
 * reply/close transitions move the enum correctly through the controller.
 */
class TicketStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(RouterOsService::class, FakeRouterOsService::class);
    }

    private function actingTenantUser(): Tenant
    {
        $tenant = $this->makeTenant();
        $user = User::create([
            'name' => 'Operator', 'email' => Str::random(8).'@example.com', 'password' => 'secret',
        ]);
        $user->tenant_id = $tenant->id;
        $user->save();

        $this->actingAs($user);
        app(Tenancy::class)->set($tenant->id);

        return $tenant;
    }

    private function ticket(TicketStatus $status = TicketStatus::Open): Ticket
    {
        return Ticket::create([
            'customer_name' => 'Budi', 'subject' => 'Internet mati', 'message' => 'Tolong dicek',
            'priority' => 'normal', 'status' => $status,
        ]);
    }

    public function test_index_renders_status_label(): void
    {
        $this->actingTenantUser();
        $this->ticket(TicketStatus::Open);

        $this->get('/tickets')->assertOk()->assertSee('Terbuka');
    }

    public function test_reply_moves_open_ticket_to_in_progress(): void
    {
        $this->actingTenantUser();
        $ticket = $this->ticket(TicketStatus::Open);

        $this->post(route('tickets.reply', $ticket), ['message' => 'Sedang dicek teknisi'])
            ->assertRedirect();

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
    }

    public function test_update_status_to_closed_sets_closed_at(): void
    {
        $this->actingTenantUser();
        $ticket = $this->ticket(TicketStatus::Open);

        $this->patch(route('tickets.status', $ticket), ['status' => 'closed'])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Closed, $ticket->status);
        $this->assertNotNull($ticket->closed_at);
    }
}
