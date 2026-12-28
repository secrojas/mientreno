<?php

namespace App\Http\Controllers;

use App\Enums\CoverageType;
use App\Enums\DoctorStatus;
use App\Http\Requests\StoreDoctorRequest;
use App\Http\Requests\UpdateDoctorRequest;
use App\Models\Doctor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $all = $user->doctors()->with('locations')->orderBy('name')->get();

        $status = DoctorStatus::tryFrom((string) $request->query('status'));
        $specialty = (string) $request->query('specialty');
        $onlyCovered = $request->boolean('covered');

        $doctors = $all
            ->when($status, fn ($doctors) => $doctors->where('status', $status))
            ->when($specialty !== '', fn ($doctors) => $doctors->filter(
                fn (Doctor $doctor) => in_array($specialty, $doctor->specialtyList(), true)
            ))
            ->when($onlyCovered, fn ($doctors) => $doctors->filter(
                fn (Doctor $doctor) => $doctor->locations->contains(
                    fn ($location) => in_array($location->coverage, [CoverageType::Covers, CoverageType::Reimbursement], true)
                        && ! $location->isCoverageOutdatedFor($user)
                )
            ))
            ->values();

        $specialties = $all->flatMap(fn (Doctor $doctor) => $doctor->specialtyList())->unique()->sort()->values();

        return view('medical.doctors.index', compact('doctors', 'specialties', 'status', 'specialty', 'onlyCovered'));
    }

    public function show(Doctor $doctor): View
    {
        abort_if($doctor->user_id !== auth()->id(), 403);

        $doctor->load([
            'locations',
            'medicalAppointments' => fn ($query) => $query->orderByDesc('scheduled_at'),
            'medicalDocuments' => fn ($query) => $query->orderByDesc('issued_at'),
            'medicalOrders' => fn ($query) => $query->orderByDesc('issued_at'),
        ]);

        return view('medical.doctors.show', compact('doctor'));
    }

    public function store(StoreDoctorRequest $request): RedirectResponse
    {
        $doctor = $request->user()->doctors()->create($request->validated());

        return redirect()->route('medical.doctors.show', $doctor)->with('status', 'doctor-created');
    }

    public function update(UpdateDoctorRequest $request, Doctor $doctor): RedirectResponse
    {
        $doctor->update($request->validated());

        return back()->with('status', 'doctor-updated');
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        abort_if($doctor->user_id !== auth()->id(), 403);

        $doctor->delete();

        return redirect()->route('medical.doctors.index')->with('status', 'doctor-deleted');
    }
}
