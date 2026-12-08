<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CalendarEventController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'event_date' => ['required', 'date_format:Y-m-d'],
            'event_time' => ['nullable', 'date_format:H:i'],
        ]);

        $validated['created_by'] = $request->user()->id;
        $event = CalendarEvent::create($validated);

        return redirect()
            ->route('dashboard', ['calendar_month' => $event->event_date->format('Y-m')])
            ->with('success', 'បានបន្ថែមព្រឹត្តិការណ៍ក្នុងប្រតិទិនដោយជោគជ័យ!');
    }

    public function destroy(Request $request, CalendarEvent $calendarEvent): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $month = $calendarEvent->event_date->format('Y-m');
        $calendarEvent->delete();

        return redirect()
            ->route('dashboard', ['calendar_month' => $month])
            ->with('success', 'បានលុបព្រឹត្តិការណ៍ចេញពីប្រតិទិនដោយជោគជ័យ!');
    }
}
