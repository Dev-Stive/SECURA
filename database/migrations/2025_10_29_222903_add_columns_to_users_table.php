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
            $table->string('noms')->after('id');
            $table->string('telephone')->nullable();
            $table->string('status')->default('non envoye');
            $table->dropColumn('name');
            $table->dropColumn('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('noms');
            $table->dropColumn('telephone');
            $table->dropColumn('status');
            $table->string('name');
            $table->string('password');
        });
    }
};
