<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Guarda cuándo entró cada usuario en su club actual, para no contar como
     * faltas de asistencia las sesiones anteriores.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('club_joined_at')->nullable()->after('club_id');
        });

        // Los miembros actuales no tienen fecha de entrada registrada. Se usa la de la
        // solicitud aceptada de su club y, si no hay, la de creación de su cuenta.
        DB::table('users')
            ->whereNotNull('club_id')
            ->orderBy('id')
            ->select(['id', 'club_id', 'created_at'])
            ->each(function (object $user): void {
                $acceptedAt = DB::table('club_join_requests')
                    ->where('user_id', $user->id)
                    ->where('club_id', $user->club_id)
                    ->where('status', 'accepted')
                    ->max('updated_at');

                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['club_joined_at' => $acceptedAt ?? $user->created_at]);
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('club_joined_at');
        });
    }
};
