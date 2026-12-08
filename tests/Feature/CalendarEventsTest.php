<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_staff_can_view_shared_calendar_events(): void
    {
        $staff = User::factory()->create([
            'username' => 'calendar-staff',
            'is_active' => true,
        ]);
        CalendarEvent::create([
            'title' => 'Staff meeting',
            'event_date' => now()->toDateString(),
        ]);

        $this->actingAs($staff)
            ->get(route('dashboard', ['calendar_month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Staff meeting')
            ->assertDontSee('រក្សាទុកព្រឹត្តិការណ៍');
    }

    public function test_non_admin_cannot_create_or_delete_calendar_events(): void
    {
        $staff = User::factory()->create([
            'username' => 'calendar-staff',
            'is_active' => true,
        ]);
        $event = CalendarEvent::create([
            'title' => 'Staff meeting',
            'event_date' => now()->toDateString(),
        ]);

        $this->actingAs($staff)
            ->post(route('calendar-events.store'), [
                'title' => 'Unauthorized event',
                'event_date' => now()->toDateString(),
            ])
            ->assertForbidden();

        $this->delete(route('calendar-events.destroy', $event))
            ->assertForbidden();

        $this->assertDatabaseHas('calendar_events', ['id' => $event->id]);
    }

    public function test_admin_can_create_and_delete_calendar_events(): void
    {
        $admin = User::factory()->create([
            'username' => 'calendar-admin',
            'is_active' => true,
        ]);
        $admin->roles()->attach(Role::where('name', 'admin')->firstOrFail());
        $eventDate = now()->addWeek()->toDateString();

        $this->actingAs($admin)
            ->get(route('dashboard', ['calendar_month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('រក្សាទុកព្រឹត្តិការណ៍');

        $this->actingAs($admin)
            ->post(route('calendar-events.store'), [
                'title' => 'Pharmacy training',
                'event_date' => $eventDate,
                'event_time' => '09:30',
                'description' => 'Staff training session',
            ])
            ->assertRedirect(route('dashboard', ['calendar_month' => substr($eventDate, 0, 7)]));

        $event = CalendarEvent::where('title', 'Pharmacy training')->firstOrFail();
        $this->assertSame($admin->id, $event->created_by);

        $this->delete(route('calendar-events.destroy', $event))
            ->assertRedirect(route('dashboard', ['calendar_month' => substr($eventDate, 0, 7)]));

        $this->assertDatabaseMissing('calendar_events', ['id' => $event->id]);
    }
}
