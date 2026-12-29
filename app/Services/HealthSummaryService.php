<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\MedicalDocumentType;
use App\Models\MedicalAppointment;
use App\Models\MedicalAppointmentTask;
use App\Models\MedicalDocument;
use App\Models\MedicalOrder;
use App\Models\User;
use Illuminate\Support\Collection;

class HealthSummaryService
{
    /**
     * @return array{
     *     upcomingAppointments: Collection<int, MedicalAppointment>,
     *     awaitingFollowUp: int,
     *     alerts: Collection<int, MedicalDocument>,
     *     fitnessCertificate: ?MedicalDocument,
     *     recentDocuments: Collection<int, MedicalDocument>,
     *     recentOrders: Collection<int, MedicalOrder>,
     *     totals: array{documents: int, orders: int, doctors: int}
     * }
     */
    public function for(User $user): array
    {
        $documents = $user->medicalDocuments()
            ->with('doctor')
            ->orderByDesc('issued_at')
            ->orderByDesc('created_at')
            ->get();

        return [
            'upcomingAppointments' => $user->medicalAppointments()
                ->upcoming()
                ->with('doctor')
                ->orderBy('scheduled_at')
                ->limit(3)
                ->get(),
            'awaitingFollowUp' => $user->medicalAppointments()->awaitingFollowUp()->count(),
            'alerts' => $this->alerts($documents),
            'fitnessCertificate' => $documents->firstWhere('type', MedicalDocumentType::FitnessCertificate),
            'recentDocuments' => $documents->take(5),
            'recentOrders' => $user->medicalOrders()
                ->with('doctor')
                ->orderByDesc('issued_at')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'totals' => [
                'documents' => $documents->count(),
                'orders' => $user->medicalOrders()->count(),
                'doctors' => $user->doctors()->count(),
            ],
        ];
    }

    /**
     * Turnos del mes (o de los próximos 30 días) y pendientes que vencen en ese lapso o ya vencieron.
     *
     * @return array{appointments: Collection<int, MedicalAppointment>, tasks: Collection<int, MedicalAppointmentTask>}
     */
    public function agenda(User $user): array
    {
        $now = MedicalAppointment::localNow();
        $from = $now->copy()->startOfMonth();
        $to = $now->copy()->endOfMonth()->max($now->copy()->addDays(30)->endOfDay());

        return [
            'appointments' => $user->medicalAppointments()
                ->where('status', '!=', AppointmentStatus::Cancelled)
                ->whereBetween('scheduled_at', [$from, $to])
                ->with('doctor')
                ->orderBy('scheduled_at')
                ->get(),
            'tasks' => MedicalAppointmentTask::query()
                ->whereHas('appointment', fn ($query) => $query->where('user_id', $user->id))
                ->whereNull('completed_at')
                ->where(fn ($query) => $query->whereNull('due_date')->orWhereDate('due_date', '<=', $to))
                ->orderBy('due_date')
                ->get(),
        ];
    }

    /**
     * Vencidos o por vencer, mirando solo el vencimiento más lejano de cada tipo:
     * un certificado renovado silencia al anterior.
     *
     * @param  Collection<int, MedicalDocument>  $documents
     * @return Collection<int, MedicalDocument>
     */
    private function alerts(Collection $documents): Collection
    {
        return $documents
            ->whereNotNull('expires_at')
            ->sortByDesc('expires_at')
            ->unique(fn (MedicalDocument $document) => $document->type->value)
            ->filter(fn (MedicalDocument $document) => $document->isExpired() || $document->isExpiringSoon())
            ->sortBy('expires_at')
            ->values();
    }
}
