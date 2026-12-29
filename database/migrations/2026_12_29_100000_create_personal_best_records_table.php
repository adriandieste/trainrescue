<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Guarda todos los tiempos registrados en cada prueba. La tabla personal_bests
     * se mantiene con el mejor de ellos.
     */
    public function up(): void
    {
        Schema::create('personal_best_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('performance_test_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('time_centiseconds');
            $table->date('recorded_at');
            $table->timestamps();

            $table->index(['user_id', 'performance_test_id', 'recorded_at'], 'personal_best_records_history_index');
        });

        // Las marcas que ya existían pasan a ser el primer punto de su historial.
        DB::table('personal_bests')->orderBy('id')->each(function (object $best): void {
            DB::table('personal_best_records')->insert([
                'user_id' => $best->user_id,
                'performance_test_id' => $best->performance_test_id,
                'time_centiseconds' => $best->time_centiseconds,
                'recorded_at' => $best->recorded_at ?? substr((string) ($best->created_at ?? now()), 0, 10),
                'created_at' => $best->created_at,
                'updated_at' => $best->updated_at,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_best_records');
    }
};
