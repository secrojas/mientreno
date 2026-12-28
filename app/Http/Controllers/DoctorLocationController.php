<?php

namespace App\Http\Controllers;

use App\Enums\CoverageType;
use App\Http\Requests\DoctorLocationRequest;
use App\Models\Doctor;
use App\Models\DoctorLocation;
use Illuminate\Http\RedirectResponse;

class DoctorLocationController extends Controller
{
    public function store(DoctorLocationRequest $request, Doctor $doctor): RedirectResponse
    {
        $location = new DoctorLocation($request->validated());
        $this->stampCoverage($location, $request);
        $doctor->locations()->save($location);

        return back()->with('status', 'location-created');
    }

    public function update(DoctorLocationRequest $request, DoctorLocation $location): RedirectResponse
    {
        $location->fill($request->validated());
        $this->stampCoverage($location, $request);
        $location->save();

        return back()->with('status', 'location-updated');
    }

    public function destroy(DoctorLocation $location): RedirectResponse
    {
        abort_if($location->doctor->user_id !== auth()->id(), 403);

        $location->delete();

        return back()->with('status', 'location-deleted');
    }

    /**
     * Registra con qué obra social y en qué fecha se verificó la cobertura,
     * solo cuando alguno de esos dos datos cambia.
     */
    private function stampCoverage(DoctorLocation $location, DoctorLocationRequest $request): void
    {
        if ($location->coverage === CoverageType::Unknown) {
            $location->coverage_insurance = null;
            $location->coverage_verified_at = null;

            return;
        }

        if ($location->exists && ! $location->isDirty(['coverage', 'coverage_verified_at'])) {
            return;
        }

        $location->coverage_insurance = $request->user()->healthInsuranceName();
        $location->coverage_verified_at ??= today();
    }
}
