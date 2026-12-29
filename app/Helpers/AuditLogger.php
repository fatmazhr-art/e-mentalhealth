<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

class AuditLogger
{
    public static function log($actor, $action, $object, $result, $details = null)
    {
        DB::table('audit_logs')->insert([
            'actor'     => $actor,
            'action'    => $action,
            'object'    => $object,
            'timestamp' => now(),
            'result'    => $result,
            'details'   => $details ? json_encode($details) : null,
        ]);
    }
}
