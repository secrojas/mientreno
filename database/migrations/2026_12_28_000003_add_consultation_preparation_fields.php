<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_appointments', function (Blueprint $table) {
            $table->text('questions')->nullable()->after('reason');
        });

        Schema::table('medical_document_groups', function (Blueprint $table) {
            $table->foreignId('medical_appointment_id')->nullable()->after('doctor_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('medical_document_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('medical_appointment_id');
        });

        Schema::table('medical_appointments', function (Blueprint $table) {
            $table->dropColumn('questions');
        });
    }
};
