<?php

namespace App\Models;

use App\Enums\CoverageType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorLocation extends Model
{
    /** @use HasFactory<\Database\Factories\DoctorLocationFactory> */
    use HasFactory;

    public const MODALITIES = ['in_person' => 'Presencial', 'virtual' => 'Virtual'];

    protected $fillable = [
        'doctor_id',
        'name',
        'address',
        'phone',
        'schedule',
        'modality',
        'booking_method',
        'booking_url',
        'coverage',
        'coverage_note',
        'coverage_insurance',
        'coverage_verified_at',
        'consultation_fee',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'modality' => 'in_person',
        'coverage' => 'unknown',
    ];

    protected function casts(): array
    {
        return [
            'coverage' => CoverageType::class,
            'coverage_verified_at' => 'date',
            'consultation_fee' => 'decimal:2',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * La cobertura se verificó con una obra social distinta a la que el usuario tiene hoy.
     */
    public function isCoverageOutdatedFor(User $user): bool
    {
        return $this->coverage !== CoverageType::Unknown
            && filled($this->coverage_insurance)
            && $this->coverage_insurance !== $user->healthInsuranceName();
    }
}
