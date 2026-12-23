<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClosedPeriodRequest;
use App\Http\Requests\ScheduleRequest;
use App\Http\Resources\ClosedPeriodResource;
use App\Http\Resources\ScheduleResource;
use App\Models\ClosedPeriod;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('schedules/Index', [
            'schedules' => ScheduleResource::collection(Schedule::orderBy('day_of_week')->get())->resolve(),
            'closedPeriods' => ClosedPeriodResource::collection(
                ClosedPeriod::where(function ($q) {
                    $q->where('date', '>=', today())
                        ->orWhere('repeats_yearly', true);
                })->orderBy('date')->get()
            )->resolve(),
        ]);
    }

    public function update(ScheduleRequest $request): RedirectResponse
    {
        if (! $request->user()->can('schedule.update')) {
            return back()->with('error', 'No tienes permiso para editar el schedule.');
        }

        foreach ($request->validated('schedules') as $data) {
            Schedule::where('id', $data['id'])->update([
                'is_closed' => $data['is_closed'],
                'opens_at' => $data['is_closed'] ? null : ($data['opens_at'] ?? null),
                'closes_at' => $data['is_closed'] ? null : ($data['closes_at'] ?? null),
            ]);
        }

        return redirect()->route('schedules.index');
    }

    public function storeClosure(ClosedPeriodRequest $request): RedirectResponse
    {
        if (! $request->user()->can('schedule.create')) {
            return back()->with('error', 'No tienes permiso para crear cierres.');
        }

        $data = $request->validated();

        ClosedPeriod::create([
            'date' => $data['date'],
            'starts_at' => $data['all_day'] ? null : $data['starts_at'],
            'ends_at' => $data['all_day'] ? null : $data['ends_at'],
            'reason' => $data['reason'] ?? null,
            'repeats_yearly' => $data['repeats_yearly'] ?? false,
        ]);

        return redirect()->route('schedules.index');
    }

    public function updateClosure(ClosedPeriodRequest $request, ClosedPeriod $closedPeriod): RedirectResponse
    {
        if (! $request->user()->can('schedule.update')) {
            return back()->with('error', 'No tienes permiso para editar cierres.');
        }

        $data = $request->validated();

        $closedPeriod->update([
            'date' => $data['date'],
            'starts_at' => $data['all_day'] ? null : $data['starts_at'],
            'ends_at' => $data['all_day'] ? null : $data['ends_at'],
            'reason' => $data['reason'] ?? null,
            'repeats_yearly' => $data['repeats_yearly'] ?? false,
        ]);

        return redirect()->route('schedules.index');
    }

    public function destroyClosure(ClosedPeriod $closedPeriod, Request $request): RedirectResponse
    {
        if (! $request->user()->can('schedule.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar cierres.');
        }

        $closedPeriod->delete();

        return redirect()->route('schedules.index');
    }
}
