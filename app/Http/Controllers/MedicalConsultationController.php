<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrepareConsultationRequest;
use App\Models\MedicalAppointment;
use App\Models\MedicalDocument;
use App\Models\ReportShare;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MedicalConsultationController extends Controller
{
    public function edit(MedicalAppointment $appointment): View
    {
        abort_if($appointment->user_id !== auth()->id(), 403);

        $appointment->load('doctor', 'documents', 'consultationReport.documents');
        $report = $appointment->consultationReport;
        $documents = $appointment->user->medicalDocuments()->orderByDesc('issued_at')->get();

        $selectedIds = $report
            ? $report->documents->pluck('id')->all()
            : $documents->filter(fn (MedicalDocument $document) => $appointment->documents->contains($document)
                || ($appointment->doctor_id && $document->doctor_id === $appointment->doctor_id)
                || $document->issued_at?->gte(now()->subYear()))
                ->pluck('id')->values()->all();

        return view('medical.consultation', compact('appointment', 'report', 'documents', 'selectedIds'));
    }

    public function update(PrepareConsultationRequest $request, MedicalAppointment $appointment): RedirectResponse
    {
        $appointment->update(['questions' => $request->questions]);

        $report = $appointment->consultationReport()->updateOrCreate([], [
            'user_id' => $appointment->user_id,
            'doctor_id' => $appointment->doctor_id,
            'title' => str('Consulta '.$appointment->scheduled_at->format('d/m/Y').' · '.$appointment->title())->limit(250)->toString(),
            'training_period_months' => $request->training_period_months,
        ]);

        $report->documents()->sync($request->input('document_ids', []));

        $response = back()->with('status', 'consultation-saved');

        if (! $request->boolean('share')) {
            return $response;
        }

        $share = ReportShare::createShare(
            userId: $appointment->user_id,
            reportType: 'medical_documents_group',
            year: 0,
            period: $report->id,
            hoursValid: 168,
        );

        return $response->with('share_url', $share->getShareUrl())
            ->with('share_expires_at', $share->expires_at->format('d/m/Y'));
    }
}
