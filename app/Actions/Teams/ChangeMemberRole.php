<?php

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Membership;
use Illuminate\Support\Facades\DB;

class ChangeMemberRole
{
    public function __construct(private EnsureTeamKeepsAnAdmin $guard) {}

    public function handle(Membership $membership, TeamRole $role): void
    {
        DB::transaction(function () use ($membership, $role) {
            if ($role !== TeamRole::Admin) {
                $this->guard->handle($membership);
            }

            $membership->update(['role' => $role]);
        });
    }
}
