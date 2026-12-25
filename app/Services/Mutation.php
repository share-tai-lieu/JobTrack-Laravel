<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class Mutation
{
    // Serialize writes per owner. A second click sees the receipt before checking the entity version.
    public static function run(User $owner, string $scope, array $data, Closure $write): string
    {
        return DB::transaction(function () use ($owner, $scope, $data, $write) {
            User::whereKey($owner->id)->where('status', 'active')->lockForUpdate()->firstOrFail();
            $key = ['user_id' => $owner->id, 'scope' => $scope, 'request_key' => $data['request_key']];
            unset($data['request_key']);
            ksort($data);
            $fingerprint = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
            $receipt = DB::table('request_receipts')->where($key)->first();
            if ($receipt) {
                abort_unless(hash_equals($receipt->fingerprint, $fingerprint), 409, 'Yêu cầu đã được xử lý với nội dung khác. Hãy mở lại biểu mẫu.');

                return $receipt->result_id;
            }
            $id = $write($data);
            DB::table('request_receipts')->insert([...$key, 'fingerprint' => $fingerprint,
                'result_id' => $id, 'result_code' => 302, 'expires_at' => now()->addDays(2)]);

            return $id;
        }, 3);
    }

    public static function checkVersion(int $version, int $current): void
    {
        abort_if($version !== $current, 409, 'Một cửa sổ khác đã cập nhật dữ liệu. Mở lại bản mới nhất trước khi lưu.');
    }
}
