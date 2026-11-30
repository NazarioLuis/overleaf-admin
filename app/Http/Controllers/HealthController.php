<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

final class HealthController extends Controller
{
    public function __invoke()
    {
        try {
            DB::connection('sqlite')->select('select 1');

            return response()->json(['status' => 'ok']);
        } catch (\Throwable) {
            return response()->json(['status' => 'unavailable'], 503);
        }
    }
}
