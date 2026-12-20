<?php

namespace App\Console\Commands;

use App\Actions\Demo\PurgeExpiredDemos;
use Illuminate\Console\Command;

class PurgeDemoCommand extends Command
{
    protected $signature = 'demo:purge';

    protected $description = 'Supprime les espaces de démonstration expirés (comptes, équipes, tickets et fichiers)';

    public function handle(PurgeExpiredDemos $purge): int
    {
        $count = $purge->handle();

        $this->info("{$count} compte(s) de démonstration supprimé(s).");

        return self::SUCCESS;
    }
}
