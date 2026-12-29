<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fecha del entreno para la que ya se envió el recordatorio. Si el entreno
     * cambia de día, deja de coincidir y se vuelve a recordar.
     */
    public function up(): void
    {
        Schema::table('workouts', function (Blueprint $table) {
            $table->date('reminder_sent_for')->nullable()->after('workout_date');
        });
    }

    public function down(): void
    {
        Schema::table('workouts', function (Blueprint $table) {
            $table->dropColumn('reminder_sent_for');
        });
    }
};
