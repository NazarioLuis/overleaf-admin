<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class Audit
{
    public static function record(string $action, ?string $subject = null): void
    {
        DB::connection('sqlite')->table('manager_audits')->insert([
            'actor_id' => auth()->id(), 'action' => $action, 'subject_id' => $subject,
            'ip_address' => request()->ip(), 'created_at' => now('UTC'),
        ]);
    }
}
