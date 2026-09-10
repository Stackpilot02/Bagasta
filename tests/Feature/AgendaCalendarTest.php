<?php

namespace Tests\Feature;

use App\Domain\Agenda\Models\AgendaEvent;
use App\Livewire\Portal\Agenda\AgendaIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AgendaCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected User $viewerUser;
    protected User $managerUser;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('agenda.view', 'web');
        Permission::findOrCreate('agenda.manage', 'web');

        $this->viewerUser = User::factory()->create(['username' => 'agenda_viewer']);
        $this->viewerUser->givePermissionTo('agenda.view');

        $this->managerUser = User::factory()->create(['username' => 'agenda_manager']);
        $this->managerUser->givePermissionTo(['agenda.view', 'agenda.manage']);
    }

    public function test_user_can_navigate_calendar_months(): void
    {
        Livewire::actingAs($this->viewerUser)
            ->test(AgendaIndex::class)
            ->assertSet('year', now()->year)
            ->assertSet('month', now()->month)
            ->call('nextMonth')
            ->assertSet('month', now()->month === 12 ? 1 : now()->month + 1)
            ->call('prevMonth')
            ->assertSet('month', now()->month)
            ->call('goToToday')
            ->assertSet('year', now()->year)
            ->assertSet('month', now()->month);
    }

    public function test_user_can_select_date_and_see_events(): void
    {
        $today = now()->format('Y-m-d');
        AgendaEvent::create([
            'title' => 'Rapat Evaluasi Bulanan',
            'starts_at' => $today . ' 09:00:00',
            'ends_at' => $today . ' 11:00:00',
            'category' => 'rapat',
            'location' => 'Ruang Rapat Utama',
            'created_by' => $this->managerUser->id,
        ]);

        Livewire::actingAs($this->viewerUser)
            ->test(AgendaIndex::class)
            ->call('selectDate', $today)
            ->assertSet('selectedDate', $today)
            ->assertSee('Rapat Evaluasi Bulanan')
            ->assertSee('Ruang Rapat Utama');
    }

    public function test_manager_can_create_and_delete_agenda_event(): void
    {
        $date = now()->format('Y-m-d');

        Livewire::actingAs($this->managerUser)
            ->test(AgendaIndex::class)
            ->call('openCreate', $date)
            ->assertSet('showForm', true)
            ->set('title', 'Pelatihan Teknis SAKERNAS')
            ->set('startsAt', $date . 'T08:30')
            ->set('endsAt', $date . 'T16:00')
            ->set('category', 'pelatihan')
            ->set('location', 'Aula BPS')
            ->set('description', 'Pelatihan petugas lapangan.')
            ->call('save')
            ->assertSet('showForm', false);

        $event = AgendaEvent::where('title', 'Pelatihan Teknis SAKERNAS')->first();
        $this->assertNotNull($event);
        $this->assertEquals('Aula BPS', $event->location);

        Livewire::actingAs($this->managerUser)
            ->test(AgendaIndex::class)
            ->call('delete', $event->id);

        $this->assertDatabaseMissing('agenda_events', ['id' => $event->id]);
    }
}
