<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BACKUP = 'goals_race_backup';

    private const DATE_TOLERANCE_DAYS = 2;

    private const STATUS_LABELS = [
        'active' => 'Activo',
        'completed' => 'Completado',
        'abandoned' => 'Abandonado',
        'paused' => 'Pausado',
    ];

    public function up(): void
    {
        $goals = DB::table('goals')->where('type', 'race')->orderBy('id')->get();

        if ($goals->isNotEmpty()) {
            $plan = $this->plan($goals->all());

            $this->createBackupTable();

            DB::transaction(fn () => $this->moveGoals($plan));
        }

        if (DB::table('goals')->where('type', 'race')->exists()) {
            throw new RuntimeException('Quedan objetivos de tipo carrera sin migrar; no se modifica la columna goals.type.');
        }

        Schema::table('goals', function (Blueprint $table) {
            $table->enum('type', ['distance', 'pace', 'frequency'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('goals', function (Blueprint $table) {
            $table->enum('type', ['race', 'distance', 'pace', 'frequency'])->change();
        });

        if (! Schema::hasTable(self::BACKUP)) {
            return;
        }

        DB::transaction(function () {
            foreach (DB::table(self::BACKUP)->orderByDesc('id')->get() as $backup) {
                $this->restoreRace($backup);
                $this->restoreGoal($backup);
            }
        });

        Schema::drop(self::BACKUP);
    }

    /**
     * @param  array<int, object>  $goals
     * @return array<int, array{goal: object, race_id: int, time: ?int}>
     */
    private function plan(array $goals): array
    {
        $plan = [];
        $problems = [];

        foreach ($goals as $goal) {
            $raceId = $this->findRaceId($goal);

            if ($raceId === null) {
                $problems[] = "objetivo #{$goal->id} \"{$goal->title}\" sin una carrera única (race_id o fecha ± ".self::DATE_TOLERANCE_DAYS.' días)';

                continue;
            }

            $time = (int) round((float) (json_decode($goal->target_value, true)['time'] ?? 0));

            $plan[] = ['goal' => $goal, 'race_id' => $raceId, 'time' => $time > 0 ? $time : null];
        }

        foreach (collect($plan)->groupBy('race_id') as $raceId => $entries) {
            $hasTargetTime = (bool) DB::table('races')->where('id', $raceId)->value('target_time');

            if (! $hasTargetTime && $entries->pluck('time')->filter()->unique()->count() > 1) {
                $ids = $entries->map(fn (array $entry) => '#'.$entry['goal']->id)->implode(', ');
                $problems[] = "objetivos {$ids} apuntan a la carrera #{$raceId} con tiempos distintos y la carrera no tiene tiempo objetivo";
            }
        }

        if ($problems !== []) {
            throw new RuntimeException('No se migraron los objetivos de carrera y no se modificó nada: '.implode('; ', $problems).'.');
        }

        return $plan;
    }

    private function findRaceId(object $goal): ?int
    {
        $ownRaces = DB::table('races')->where('user_id', $goal->user_id);

        if ($goal->race_id && (clone $ownRaces)->where('id', $goal->race_id)->exists()) {
            return (int) $goal->race_id;
        }

        if (! $goal->target_date) {
            return null;
        }

        $date = Carbon::parse($goal->target_date);
        $matches = $ownRaces
            ->whereDate('date', '>=', $date->copy()->subDays(self::DATE_TOLERANCE_DAYS)->toDateString())
            ->whereDate('date', '<=', $date->copy()->addDays(self::DATE_TOLERANCE_DAYS)->toDateString())
            ->pluck('id');

        return $matches->count() === 1 ? (int) $matches->first() : null;
    }

    private function createBackupTable(): void
    {
        if (Schema::hasTable(self::BACKUP)) {
            return;
        }

        Schema::create(self::BACKUP, function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('race_id')->nullable();
            $table->string('type', 20);
            $table->string('title');
            $table->text('description')->nullable();
            $table->longText('target_value');
            $table->date('target_date')->nullable();
            $table->date('start_date')->nullable();
            $table->string('status', 20);
            $table->longText('progress')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('migrated_race_id');
            $table->integer('race_target_time_before')->nullable();
            $table->integer('race_target_time_after')->nullable();
            $table->longText('race_notes_before')->nullable();
            $table->longText('race_notes_after')->nullable();
        });
    }

    /**
     * @param  array<int, array{goal: object, race_id: int, time: ?int}>  $plan
     */
    private function moveGoals(array $plan): void
    {
        foreach ($plan as ['goal' => $goal, 'race_id' => $raceId, 'time' => $time]) {
            $race = DB::table('races')->where('id', $raceId)->lockForUpdate()->first();
            $targetTime = $race->target_time ?: $time;
            $notes = $this->appendNotes($race->notes, $goal, $time !== null && $time !== (int) $targetTime ? $time : null);

            DB::table(self::BACKUP)->updateOrInsert(['id' => $goal->id], [
                ...collect((array) $goal)->except('id')->all(),
                'migrated_race_id' => $raceId,
                'race_target_time_before' => $race->target_time,
                'race_target_time_after' => $targetTime,
                'race_notes_before' => $race->notes,
                'race_notes_after' => $notes,
            ]);

            DB::table('races')->where('id', $raceId)->update([
                'target_time' => $targetTime,
                'notes' => $notes,
                'updated_at' => now(),
            ]);

            DB::table('goals')->where('id', $goal->id)->delete();
        }
    }

    private function appendNotes(?string $notes, object $goal, ?int $differingTime): string
    {
        $status = self::STATUS_LABELS[$goal->status] ?? $goal->status;
        $lines = ["Objetivo migrado: {$goal->title} ({$status})"];

        if (filled($goal->description)) {
            $lines[] = $goal->description;
        }

        if ($differingTime !== null) {
            $lines[] = sprintf('Tiempo del objetivo: %d:%02d:%02d', intdiv($differingTime, 3600), intdiv($differingTime % 3600, 60), $differingTime % 60);
        }

        $block = implode("\n", $lines);

        return filled($notes) ? $notes."\n\n".$block : $block;
    }

    private function restoreRace(object $backup): void
    {
        $race = DB::table('races')->where('id', $backup->migrated_race_id)->first();

        if (! $race) {
            return;
        }

        $changes = [];

        if ($race->notes === $backup->race_notes_after) {
            $changes['notes'] = $backup->race_notes_before;
        }

        if ($race->target_time == $backup->race_target_time_after) {
            $changes['target_time'] = $backup->race_target_time_before;
        }

        if ($changes !== []) {
            DB::table('races')->where('id', $race->id)->update($changes);
        }
    }

    private function restoreGoal(object $backup): void
    {
        if (! DB::table('users')->where('id', $backup->user_id)->exists() || DB::table('goals')->where('id', $backup->id)->exists()) {
            return;
        }

        $goal = collect((array) $backup)->except([
            'migrated_race_id',
            'race_target_time_before',
            'race_target_time_after',
            'race_notes_before',
            'race_notes_after',
        ])->all();

        if ($goal['race_id'] && ! DB::table('races')->where('id', $goal['race_id'])->exists()) {
            $goal['race_id'] = null;
        }

        DB::table('goals')->insert($goal);
    }
};
