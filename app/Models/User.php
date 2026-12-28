<?php

namespace App\Models;

use App\Enums\ProfileFocus;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'business_id',
        'role',
        'focus',
        'avatar',
        'birth_date',
        'gender',
        'weight',
        'height',
        'bio',
        'health_insurance_provider',
        'health_insurance_plan',
        'health_insurance_member_number',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'focus' => 'training',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'weight' => 'decimal:2',
            'focus' => ProfileFocus::class,
        ];
    }

    /**
     * Get user's age
     */
    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? $this->birth_date->age : null;
    }

    /**
     * Get avatar URL
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }

        // Fallback a iniciales
        return '';
    }

    /**
     * Get gender label
     */
    public function getGenderLabelAttribute(): string
    {
        return match ($this->gender) {
            'male' => 'Masculino',
            'female' => 'Femenino',
            'other' => 'Otro',
            'prefer_not_to_say' => 'Prefiero no decir',
            default => '-',
        };
    }

    /**
     * Los coaches siempre trabajan con el foco de entrenamiento.
     */
    public function prioritizesHealth(): bool
    {
        return $this->focus === ProfileFocus::Health && ! in_array($this->role, ['coach', 'admin'], true);
    }

    public function healthInsuranceName(): ?string
    {
        return trim($this->health_insurance_provider.' '.$this->health_insurance_plan) ?: null;
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function workouts()
    {
        return $this->hasMany(Workout::class);
    }

    public function races()
    {
        return $this->hasMany(Race::class);
    }

    public function goals()
    {
        return $this->hasMany(Goal::class);
    }

    public function medicalDocuments(): HasMany
    {
        return $this->hasMany(MedicalDocument::class);
    }

    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    public function medicalDocumentGroups(): HasMany
    {
        return $this->hasMany(MedicalDocumentGroup::class);
    }

    public function medicalOrders(): HasMany
    {
        return $this->hasMany(MedicalOrder::class);
    }

    public function shoes(): HasMany
    {
        return $this->hasMany(Shoe::class);
    }

    public function medicalAppointments(): HasMany
    {
        return $this->hasMany(MedicalAppointment::class);
    }

    public function medicalAppointmentTasks(): HasManyThrough
    {
        return $this->hasManyThrough(MedicalAppointmentTask::class, MedicalAppointment::class);
    }
}
