<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class GoogleInvitationSource extends Model
{
    protected $connection = 'sqlite';

    protected $primaryKey = 'actor_id';

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:sP';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['url' => 'encrypted', 'enabled' => 'boolean', 'auto_invite' => 'boolean', 'interval_minutes' => 'integer',
            'last_checked_at' => 'immutable_datetime', 'next_check_at' => 'immutable_datetime', 'results' => 'encrypted:array'];
    }
}
