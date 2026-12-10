<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_create_technicians(): void
    {
        $requester = User::factory()->create(['role' => 'user']);
        $administrator = User::factory()->create(['role' => 'admin']);
        $details = [
            'name' => 'Campus Technician',
            'email' => 'technician@example.test',
            'phone' => '+251911000000',
            'specialty' => 'Electrical',
            'assigned_buildings' => ['Thomas Edison Dorm'],
            'password' => 'technician-password',
            'password_confirmation' => 'technician-password',
        ];

        $this->actingAs($requester)->post(route('admin.agents.store'), $details)->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => $details['email']]);

        $this->actingAs($administrator)->from(route('admin.analytics'))
            ->post(route('admin.agents.store'), $details)
            ->assertRedirectToRoute('admin.analytics');

        $this->assertDatabaseHas('users', ['email' => $details['email'], 'role' => 'technician']);
    }

    public function test_only_the_assigned_technician_can_update_ticket_status(): void
    {
        $ticket = $this->createAssignedTicket();
        $otherTechnician = User::factory()->create([
            'role' => 'technician',
            'assigned_buildings' => json_encode([$ticket->building]),
        ]);
        $details = ['status' => 'in_progress'];

        $this->actingAs($otherTechnician)
            ->patch(route('tickets.updateStatus', $ticket), $details)
            ->assertForbidden();
        $this->assertSame('assigned', $ticket->fresh()->status);

        $this->actingAs($ticket->assignedTechnician)->from(route('tickets.show', $ticket))
            ->patch(route('tickets.updateStatus', $ticket), $details)
            ->assertRedirectToRoute('tickets.show', $ticket);
        $this->assertSame('in_progress', $ticket->fresh()->status);

        $this->patchJson(route('tickets.updateStatus', $ticket), ['status' => 'resolved'])
            ->assertUnprocessable()->assertJsonValidationErrors('resolution_evidence');

        $this->patchJson(route('tickets.updateStatus', $ticket), ['status' => 'closed'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    public function test_only_the_requester_can_confirm_a_resolved_ticket(): void
    {
        $ticket = $this->createAssignedTicket();
        $details = ['action' => 'confirm'];

        $this->actingAs($ticket->user)
            ->patch(route('tickets.verify', $ticket), $details)
            ->assertForbidden();

        $ticket->update(['status' => 'resolved']);

        $this->actingAs($ticket->assignedTechnician)
            ->patch(route('tickets.verify', $ticket), $details)
            ->assertForbidden();
        $this->assertSame('resolved', $ticket->fresh()->status);

        $this->actingAs($ticket->user)->from(route('tickets.show', $ticket))
            ->patch(route('tickets.verify', $ticket), $details)
            ->assertRedirectToRoute('tickets.show', $ticket);
        $this->assertSame('closed', $ticket->fresh()->status);
    }

    private function createAssignedTicket(): Ticket
    {
        $requester = User::factory()->create(['role' => 'user']);
        $technician = User::factory()->create(['role' => 'technician']);
        $category = Category::create(['name' => 'Electrical', 'slug' => 'electrical', 'sla_hours' => 2]);

        return Ticket::create([
            'user_id' => $requester->id,
            'assigned_technician_id' => $technician->id,
            'category_id' => $category->id,
            'subject' => 'Dorm light outage',
            'description' => 'The corridor light is out.',
            'building' => 'Thomas Edison Dorm',
            'specific_location' => 'Ground floor corridor',
            'status' => 'assigned',
        ]);
    }
}
