<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** La recherche en texte intégral n'existe que sur MySQL : les tests (SQLite) gardent la recherche simple. */
    public function up(): void
    {
        if (! $this->supported()) {
            return;
        }

        Schema::table('tickets', function ($table) {
            $table->fullText('title', 'tickets_title_fulltext');
        });
    }

    public function down(): void
    {
        if (! $this->supported()) {
            return;
        }

        Schema::table('tickets', function ($table) {
            $table->dropFullText('tickets_title_fulltext');
        });
    }

    private function supported(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }
};
