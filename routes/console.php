<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => DB::table('request_receipts')->where('expires_at', '<', now())->delete())
    ->daily()->name('cleanup-request-receipts');
