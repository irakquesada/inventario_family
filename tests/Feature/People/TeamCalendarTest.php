<?php

namespace Tests\Feature\People;

use App\Livewire\People\TeamCalendar;
use App\Models\AbsenceRequest;
use App\Models\AbsenceType;
use App\Models\Employee;
use App\Models\TeamEvent;
use App\Models\User;
use App\Models\WorkTeam;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TeamCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_are_visible_to_organizers_and_invited_colleagues(): void
    {
        $organizer = User::factory()->create(['is_active' => true]);
        $guest = User::factory()->create(['is_active' => true, 'name' => 'Invitada de prueba']);
        $outsider = User::factory()->create(['is_active' => true]);
        $this->travelTo(now()->setDate(2026, 11, 30)->setTime(8, 0));

        Livewire::actingAs($organizer)->test(TeamCalendar::class)
            ->call('openEvent')->set('title', 'Reunión operativa')
            ->set('purpose', 'Revisar el servicio')->set('start', '2026-11-30T09:00')
            ->set('duration', '90')->set('memberSearch', 'Invitada')->assertSee('Invitada de prueba')
            ->call('addMember', $guest->id)->call('saveEvent')->assertHasNoErrors();

        $event = TeamEvent::query()->sole();
        $this->assertSame('10:30', $event->ends_at->format('H:i'));
        $this->assertSame(1, $guest->notifications()->count());
        Livewire::actingAs($guest)->test(TeamCalendar::class)->assertSee('Reunión operativa')
            ->call('changePeriod', 'week')->call('selectDay', '2026-11-30')->assertSee('Reunión operativa')
            ->call('changePeriod', 'year')->assertSee('noviembre')
            ->call('openMonth', 11)->assertSee('Reunión operativa');
        Livewire::actingAs($outsider)->test(TeamCalendar::class)->assertDontSee('Reunión operativa');
        Livewire::actingAs($organizer)->test(TeamCalendar::class)->call('openEvent', $event->id)
            ->set('title', 'Reunión actualizada')->call('saveEvent')->assertHasNoErrors()->assertSee('Reunión actualizada')
            ->call('cancelEvent', $event->id)->assertHasNoErrors();
        $this->assertModelMissing($event);
        $this->assertSame(3, $guest->notifications()->count());
    }

    public function test_vacation_visibility_requires_approval_and_shared_team_membership(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(now()->setDate(2026, 11, 30)->setTime(8, 0));
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('admin');
        $worker = User::factory()->create(['is_active' => true]);
        $peer = User::factory()->create(['is_active' => true]);
        $outsider = User::factory()->create(['is_active' => true]);

        Livewire::actingAs($admin)->test(TeamCalendar::class)->call('manageTeam')
            ->set('title', 'Turno de mañana')->call('addMember', $worker->id)
            ->call('addMember', $peer->id)->call('saveTeam')->assertHasNoErrors();

        $vacation = AbsenceType::query()->where('code', 'VACACIONES')->sole();
        foreach ([[$peer, 'Compañera visible', 'approved'], [$peer, 'Solicitud pendiente', 'pending'], [$outsider, 'Otro equipo', 'approved']] as $i => [$owner, $name, $status]) {
            // Use one employee per account; pending and approved dates can belong to the same person.
            $employee = Employee::query()->firstOrCreate(['user_id' => $owner->id], ['name' => $name, 'employee_number' => 'CAL-'.$i, 'is_active' => true]);
            AbsenceRequest::query()->create([
                'employee_id' => $employee->id, 'absence_type_id' => $vacation->id, 'starts_on' => $status === 'pending' ? '2026-11-29' : '2026-11-30',
                'ends_on' => '2026-12-01', 'requested_days' => 2, 'status' => $status, 'reason' => 'Motivo confidencial',
            ]);
        }
        $team = WorkTeam::query()->sole();
        Livewire::actingAs($worker)->test(TeamCalendar::class)->assertSee('Compañera visible')
            ->assertDontSee('Otro equipo')->assertDontSee('Motivo confidencial')
            ->call('selectDay', '2026-11-29')->assertDontSee('Compañera visible')
            ->set('teamFilter', (string) $team->id)->call('move', 1)->assertSee('Compañera visible');
        Livewire::actingAs($outsider)->test(TeamCalendar::class)->assertDontSee('Compañera visible')
            ->assertSee('Otro equipo')->call('manageTeam')->assertForbidden();
    }
}
