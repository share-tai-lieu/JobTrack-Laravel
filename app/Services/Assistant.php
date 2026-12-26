<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Assistant
{
    public static function enabled(): bool
    {
        return str_starts_with((string) config('assistant.url'), 'https://') && config('assistant.key') && config('assistant.model');
    }

    // Each feature supplies a validator and a database write. No model text is rendered directly.
    public function run(User $owner, string $feature, string $key, string $prompt, string $input, callable $validate, callable $persist): void
    {
        abort_unless(self::enabled(), 404);
        $event = ['user_id' => $owner->id, 'feature' => $feature, 'request_key' => $key];
        $id = (string) Str::uuid();
        $started = microtime(true);
        $reserved = DB::transaction(function () use ($owner, $event, $id) {
            User::where('status', 'active')->lockForUpdate()->findOrFail($owner->id);
            $usage = DB::table('ai_usage_events');
            $prior = (clone $usage)->where($event)->first();
            if ($prior?->status === 'completed') {
                return false;
            }
            if ($prior?->status === 'reserved' && now()->lt($prior->reserved_until)) {
                throw ValidationException::withMessages(['ai' => 'Yêu cầu đang được xử lý.']);
            }
            $limit = config('assistant.'.(Membership::isProFor($owner->id) ? 'pro' : 'free'));
            $period = now('UTC')->startOfMonth()->toDateString();
            $used = (clone $usage)->where('user_id', $owner->id)->where('period_start', $period)
                ->where(fn ($q) => $q->where('status', 'completed')->orWhere(fn ($q) => $q->where('status', 'reserved')->where('reserved_until', '>', now())))->sum('units');
            if ($used >= $limit) {
                throw ValidationException::withMessages(['ai' => 'Đã hết lượt AI tháng này. Bạn vẫn có thể dùng bộ lọc và đối chiếu theo từ khóa.']);
            }
            $usage->updateOrInsert($event, ['id' => $id, 'status' => 'reserved', 'model' => config('assistant.model'), 'period_start' => $period, 'prompt_version' => 'selection-1', 'consented_at' => now(), 'reserved_until' => now()->addMinute(), 'created_at' => now(), 'updated_at' => now()]);

            return true;
        });
        if (! $reserved) {
            return;
        }
        try {
            $response = Http::withToken(config('assistant.key'))->timeout(20)->withoutRedirecting()->post(config('assistant.url'), [
                'model' => config('assistant.model'), 'messages' => [['role' => 'system', 'content' => $prompt], ['role' => 'user', 'content' => $input]],
            ]);
            $text = $response->json('choices.0.message.content');
            if (! $response->successful() || ! is_string($text) || strlen($text) > 6000) {
                throw new \UnexpectedValueException;
            }
            $result = $validate(json_decode($text, true, 8, JSON_THROW_ON_ERROR));
            if ($result === null) {
                throw new \UnexpectedValueException;
            }
            DB::transaction(function () use ($result, $id, $owner, $persist, $started) {
                User::where('status', 'active')->lockForUpdate()->findOrFail($owner->id);
                $row = DB::table('ai_usage_events')->where('id', $id)->where('status', 'reserved')->where('reserved_until', '>', now());
                $row->lockForUpdate()->firstOrFail();
                $persist($result);
                $row->update(['status' => 'completed', 'elapsed_ms' => (int) ((microtime(true) - $started) * 1000), 'updated_at' => now()]);
            });
        } catch (\Throwable) {
            DB::table('ai_usage_events')->where('id', $id)->where('status', 'reserved')->update(['status' => 'released', 'updated_at' => now()]);
            throw ValidationException::withMessages(['ai' => "AI chưa trả kết quả hợp lệ. Không trừ lượt. Mã tra cứu $id"]);
        }
    }
}
