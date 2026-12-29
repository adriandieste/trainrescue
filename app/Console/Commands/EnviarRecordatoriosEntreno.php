<?php

namespace App\Console\Commands;

use App\Models\Workout;
use App\Notifications\WorkoutAsignadoNotification;
use App\Support\WorkoutNotifier;
use Illuminate\Console\Command;

class EnviarRecordatoriosEntreno extends Command
{
    protected $signature = 'workouts:send-reminders';

    protected $description = 'Avisa a los socorristas de los entrenos que tienen mañana';

    public function handle(): int
    {
        $tomorrow = now(config('app.local_timezone'))->addDay()->toDateString();

        $workouts = Workout::query()
            ->where('is_template', false)
            ->whereIn('target_scope', ['club', 'grupo'])
            ->whereDate('workout_date', $tomorrow)
            ->where(fn ($query) => $query
                ->whereNull('reminder_sent_for')
                ->orWhereDate('reminder_sent_for', '!=', $tomorrow))
            ->get();

        foreach ($workouts as $workout) {
            // Se marca antes de enviar: si algo falla a medias, es preferible no repetir avisos.
            $workout->update(['reminder_sent_for' => $tomorrow]);

            $users = $workout->recipients()->get();
            WorkoutNotifier::send($users, $workout, WorkoutAsignadoNotification::RECORDATORIO);

            $this->line("{$workout->title}: {$users->count()} socorrista(s).");
        }

        $this->info("Recordatorios enviados: {$workouts->count()} entreno(s) para el {$tomorrow}.");

        return self::SUCCESS;
    }
}
