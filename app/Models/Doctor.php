<?php

namespace App\Models;

use App\Enums\DoctorStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    /** @use HasFactory<\Database\Factories\DoctorFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'specialty',
        'specialties',
        'status',
        'license_number',
        'whatsapp',
        'website',
        'referred_by',
        'phone',
        'email',
        'address',
        'notes',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'specialties' => 'array',
            'status' => DoctorStatus::class,
        ];
    }

    /**
     * `specialty` queda como el texto para mostrar de la lista `specialties`.
     */
    protected static function booted(): void
    {
        static::saving(function (Doctor $doctor): void {
            if ($doctor->isDirty('specialties')) {
                $doctor->specialty = implode(', ', $doctor->specialties ?? []) ?: null;
            } elseif ($doctor->isDirty('specialty')) {
                $doctor->specialties = filled($doctor->specialty) ? [$doctor->specialty] : [];
            }
        });
    }

    /**
     * @return list<string>
     */
    public function specialtyList(): array
    {
        return $this->specialties ?? array_values(array_filter([$this->specialty]));
    }

    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->whatsapp);

        return $digits ? 'https://wa.me/'.$digits : null;
    }

    public function locations(): HasMany
    {
        return $this->hasMany(DoctorLocation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function medicalDocuments(): HasMany
    {
        return $this->hasMany(MedicalDocument::class);
    }

    public function medicalDocumentGroups(): HasMany
    {
        return $this->hasMany(MedicalDocumentGroup::class);
    }

    public function medicalOrders(): HasMany
    {
        return $this->hasMany(MedicalOrder::class);
    }

    public function medicalAppointments(): HasMany
    {
        return $this->hasMany(MedicalAppointment::class);
    }
}
