<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Un compte de démonstration porte sa date d'expiration ; les autres comptes gardent la colonne vide. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('demo_expires_at')->nullable()->index()->after('notification_preferences');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('demo_expires_at');
        });
    }
};
