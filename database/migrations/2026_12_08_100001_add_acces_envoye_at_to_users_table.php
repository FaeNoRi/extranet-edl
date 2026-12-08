<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retours de test (décembre 2026, lot 2) : l'envoi du lien d'accès n'a plus lieu à
 * l'import, l'administrateur le déclenche après vérification. On garde la date du
 * dernier envoi par e-mail pour savoir qui l'a déjà reçu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('acces_envoye_at')->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('acces_envoye_at');
        });
    }
};
