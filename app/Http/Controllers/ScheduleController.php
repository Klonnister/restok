<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClosedPeriodRequest;
use App\Http\Requests\ScheduleRequest;
use App\Http\Resources\ClosedPeriodResource;
use App\Http\Resources\ScheduleResource;
use App\Models\ClosedPeriod;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('schedules/Index', [
            'schedules'     => ScheduleResource::collection(Schedule::orderBy('day_of_week')->get())->resolve(),
            'closedPeriods' => ClosedPeriodResource::collection(ClosedPeriod::where('date', '>=', today())->orderBy('date')->get())->resolve(),
        ]);
    }

    public function update(ScheduleRequest $request): RedirectResponse
    {
        foreach ($request->validated('schedules') as $data) {
            Schedule::where('id', $data['id'])->update([
                'is_closed' => $data['is_closed'],
                'opens_at'  => $data['is_closed'] ? null : ($data['opens_at']  ?? null),
                'closes_at' => $data['is_closed'] ? null : ($data['closes_at'] ?? null),
            ]);
        }

        return redirect()->route('schedules.index');
    }

    public function storeClosure(ClosedPeriodRequest $request): RedirectResponse
    {
        $data = $request->validated();

        ClosedPeriod::create([
            'date'      => $data['date'],
            'starts_at' => $data['all_day'] ? null : $data['starts_at'],
            'ends_at'   => $data['all_day'] ? null : $data['ends_at'],
            'reason'    => $data['reason'] ?? null,
        ]);

        return redirect()->route('schedules.index');
    }

    public function updateClosure(ClosedPeriodRequest $request, ClosedPeriod $closedPeriod): RedirectResponse
    {
        $data = $request->validated();

        $closedPeriod->update([
            'date'      => $data['date'],
            'starts_at' => $data['all_day'] ? null : $data['starts_at'],
            'ends_at'   => $data['all_day'] ? null : $data['ends_at'],
            'reason'    => $data['reason'] ?? null,
        ]);

        return redirect()->route('schedules.index');
    }

    public function destroyClosure(ClosedPeriod $closedPeriod): RedirectResponse
    {
        $closedPeriod->delete();

        return redirect()->route('schedules.index');
    }
}
