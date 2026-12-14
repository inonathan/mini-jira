<?php

namespace App\Actions\Teams;

use App\Models\Membership;
use Illuminate\Support\Facades\DB;

class RemoveMember
{
    public function __construct(private EnsureTeamKeepsAnAdmin $guard) {}

    public function handle(Membership $membership): void
    {
        DB::transaction(function () use ($membership) {
            $this->guard->handle($membership);

            $membership->delete();
        });
    }
}
