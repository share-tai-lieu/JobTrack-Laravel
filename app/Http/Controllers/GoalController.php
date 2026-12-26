<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GoalController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate(array_fill_keys(
            ['weekly_applications', 'monthly_interviews', 'target_offers'],
            'nullable|integer|min:1|max:2147483647'
        ));
        DB::table('analytics_goals')->upsert([
            ['user_id' => $request->user()->id, ...$data, 'updated_at' => now()],
        ], ['user_id']);

        return back()->with('ok', 'Đã cập nhật mục tiêu ứng tuyển.');
    }
}
