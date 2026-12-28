<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Distingue las cuentas creadas con Google, cuya contraseña es aleatoria y el
     * usuario no conoce, de las que tienen una contraseña elegida.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('has_password')->default(true)->after('password');
        });

        // Las cuentas creadas con Google nacen con el correo ya verificado; las que se
        // registraron con contraseña y se vincularon después lo verificaron más tarde.
        DB::table('users')
            ->whereNotNull('google_id')
            ->whereNotNull('email_verified_at')
            ->whereNotNull('created_at')
            ->orderBy('id')
            ->select(['id', 'email_verified_at', 'created_at'])
            ->each(function (object $user): void {
                $seconds = abs(Carbon::parse($user->created_at)->diffInSeconds(Carbon::parse($user->email_verified_at)));

                if ($seconds <= 2) {
                    DB::table('users')->where('id', $user->id)->update(['has_password' => false]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('has_password');
        });
    }
};
