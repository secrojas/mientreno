<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const RUNNING_TYPES = ['easy_run', 'intervals', 'tempo', 'long_run', 'recovery', 'race', 'training_run'];

    public function up(): void
    {
        Schema::table('workouts', function (Blueprint $table) {
            $table->enum('type', [...self::RUNNING_TYPES, 'functional'])->change();
            $table->string('discipline', 20)->default('running')->after('type');
            $table->time('start_time')->nullable()->after('date');
            $table->unsignedSmallInteger('calories')->nullable()->after('avg_heart_rate');
            $table->unsignedSmallInteger('cadence')->nullable()->after('calories');
        });
    }

    public function down(): void
    {
        DB::table('workouts')->where('type', 'functional')->update(['type' => 'training_run']);

        Schema::table('workouts', function (Blueprint $table) {
            $table->enum('type', self::RUNNING_TYPES)->change();
            $table->dropColumn(['discipline', 'start_time', 'calories', 'cadence']);
        });
    }
};
