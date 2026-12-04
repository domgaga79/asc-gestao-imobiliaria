<?php

namespace App\Crm;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class LeadDistributor
{
    /**
     * Select the next active broker for a channel. Call inside the transaction
     * that creates the lead so the cursor and assignment commit together.
     */
    public function next(string $channel, User $actor): ?User
    {
        if ($actor->role === 'corretor') {
            return $actor;
        }

        if (!in_array($channel, ['opportunities', 'prospects'], true)) {
            throw new \InvalidArgumentException('Canal de distribuição inválido.');
        }

        $cursor = DB::table('lead_assignment_cursors')
            ->where('channel', $channel)
            ->lockForUpdate()
            ->first();

        if (!$cursor) {
            throw new \LogicException('Cursor de distribuição não inicializado.');
        }

        $eligible = User::query()->where('role', 'corretor')->where('active', true);
        $next = (clone $eligible)->where('id', '>', (int) ($cursor->last_user_id ?? 0))
            ->orderBy('id')->first();
        $next ??= (clone $eligible)->orderBy('id')->first();

        if (!$next) {
            return null;
        }

        DB::table('lead_assignment_cursors')->where('channel', $channel)->update([
            'last_user_id' => $next->id,
            'updated_at' => now(),
        ]);

        return $next;
    }
}
