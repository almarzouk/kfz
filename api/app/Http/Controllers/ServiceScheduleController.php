<?php

namespace App\Http\Controllers;

use App\Http\Resources\ServiceSchedules\ServiceScheduleResource;
use App\Models\ServiceSchedule;
use App\Models\Vehicle;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ServiceScheduleController extends Controller
{
    public function index(Vehicle $vehicle): AnonymousResourceCollection
    {
        $this->authorize('vehicles.view');

        $schedules = ServiceSchedule::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereNotNull('next_due_at')
            ->orderBy('next_due_at')
            ->get();

        return ServiceScheduleResource::collection($schedules);
    }
}
