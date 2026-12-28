<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->json('specialties')->nullable()->after('specialty');
            $table->string('status', 20)->default('active')->after('specialties');
            $table->string('license_number', 50)->nullable()->after('status');
            $table->string('whatsapp', 50)->nullable()->after('phone');
            $table->string('website', 2048)->nullable()->after('email');
            $table->string('referred_by')->nullable()->after('website');
        });

        Schema::create('doctor_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('schedule')->nullable();
            $table->string('modality', 20)->default('in_person');
            $table->string('booking_method')->nullable();
            $table->string('booking_url', 2048)->nullable();
            $table->string('coverage', 20)->default('unknown');
            $table->string('coverage_note')->nullable();
            $table->string('coverage_insurance')->nullable();
            $table->date('coverage_verified_at')->nullable();
            $table->decimal('consultation_fee', 12, 2)->nullable();
            $table->timestamps();
        });

        $this->backfill();
    }

    /**
     * Pasa la especialidad y la dirección que ya estaban cargadas a las estructuras nuevas.
     * Las columnas originales se conservan.
     */
    public function backfill(): void
    {
        foreach (DB::table('doctors')->orderBy('id')->get() as $doctor) {
            if ($doctor->specialties === null && filled($doctor->specialty)) {
                DB::table('doctors')->where('id', $doctor->id)->update([
                    'specialties' => json_encode([$doctor->specialty]),
                ]);
            }

            if (filled($doctor->address) && DB::table('doctor_locations')->where('doctor_id', $doctor->id)->doesntExist()) {
                DB::table('doctor_locations')->insert([
                    'doctor_id' => $doctor->id,
                    'name' => 'Consultorio',
                    'address' => $doctor->address,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_locations');

        Schema::table('doctors', function (Blueprint $table) {
            $table->dropColumn(['specialties', 'status', 'license_number', 'whatsapp', 'website', 'referred_by']);
        });
    }
};
