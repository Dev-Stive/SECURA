<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Renommer la colonne name en noms
            $table->renameColumn('name', 'noms');
            
            // Ajouter les nouvelles colonnes
            $table->string('telephone')->after('email');
            $table->string('status')->after('telephone');
            
            // Supprimer les colonnes non utilisées
            $table->dropColumn('email_verified_at');
            $table->dropColumn('password');
            $table->dropColumn('remember_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Remettre les anciennes colonnes
            $table->renameColumn('noms', 'name');
            $table->dropColumn('telephone');
            $table->dropColumn('status');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
        });
    }
};
