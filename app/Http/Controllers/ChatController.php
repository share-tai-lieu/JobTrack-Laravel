<?php

namespace App\Http\Controllers;

use App\Services\Assistant;
use App\Services\Tracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    private function scope(Request $request): array
    {
        if (! $request->session()->has('chat_id.'.$request->user()->id)) {
            $request->session()->put('chat_id.'.$request->user()->id, (string) Str::uuid());
        }

        return ['user_id' => $request->user()->id, 'session_id' => $request->session()->get('chat_id.'.$request->user()->id)];
    }

    public function history(Request $request)
    {
        $messages = DB::table('chat_messages')->where($this->scope($request))->latest()->limit(50)->get();

        return view('chat', compact('messages'));
    }

    public function clear(Request $request)
    {
        DB::table('chat_messages')->where($this->scope($request))->delete();
        $request->session()->forget('chat_id.'.$request->user()->id);

        return to_route('chat.history');
    }

    public function ask(Request $request, Assistant $assistant)
    {
        $data = $request->validate(['question' => 'required|string|max:500', 'request_key' => 'required|uuid', 'consent' => 'sometimes|accepted']);
        $owner = $request->user();
        $key = [...$this->scope($request), 'request_key' => $data['request_key']];
        $question = $data['question'];
        $persist = function (string $intent) use ($owner, $key, $question) {
            $day = today($owner->timezone)->toImmutable();
            if (in_array($intent, ['today', 'tomorrow'])) {
                if ($intent === 'tomorrow') {
                    $day = $day->addDay();
                }
                $rows = Tracking::interviews($owner)->where('status', 'Scheduled')->where('starts_at', '>=', $day->utc())->where('starts_at', '<', $day->addDay()->utc())->orderBy('starts_at')->get();
                $answer = $day->format('d/m/Y').' · '.$owner->timezone.' · '.$rows->count().' lịch phỏng vấn.';
                foreach ($rows as $row) {
                    $answer .= "\n".$row->starts_at->tz($owner->timezone)->format('H:i').' · '.$row->application->company.' · '.$row->title;
                }
                $destination = '/calendar?mode=week&day='.$day->toDateString();
            } elseif ($intent === 'submitted' || $intent === 'tracked') {
                $filters = $intent === 'submitted' ? ['metric' => 'submitted'] : [];
                $answer = 'Đến '.$day->format('d/m/Y').', bạn '.($filters ? 'đã nộp ' : 'đang theo dõi ').Tracking::filtered($owner, $filters)->count().' hồ sơ.';
                $destination = '/applications'.($filters ? '?metric=submitted' : '');
            } else {
                $answer = 'Bạn muốn xem lịch hôm nay, lịch ngày mai, tổng hồ sơ đang theo dõi hay số hồ sơ đã nộp?';
                $destination = '/dashboard';
            }
            DB::table('chat_messages')->insertOrIgnore([...$key, 'id' => Str::uuid(), 'question' => $question, 'answer' => $answer, 'destination' => $destination, 'created_at' => now(), 'updated_at' => now()]);
        };
        if (! DB::table('chat_messages')->where($key)->exists()) {
            if (isset($data['consent'])) {
                $assistant->run($owner, 'chat', $data['request_key'], 'Return only JSON {"intent":"unknown"}. Choose one intent for the user question: tomorrow (interviews tomorrow), today (interviews today), submitted (all submitted applications), tracked (all tracked jobs), unknown (anything else).', $question,
                    fn ($json) => in_array($json['intent'] ?? null, ['today', 'tomorrow', 'submitted', 'tracked', 'unknown'], true) ? $json['intent'] : null, $persist);
            } else {
                $text = Str::lower($question);
                $persist(match (true) {
                    preg_match('/\b(mai|ngày mai)\b/u', $text) && Str::contains($text, ['lịch', 'phỏng vấn']) => 'tomorrow',
                    Str::contains($text, 'hôm nay') && Str::contains($text, ['lịch', 'phỏng vấn']) => 'today',
                    Str::contains($text, ['hôm qua', 'tuần', 'tháng', 'năm', 'hôm nay', 'ngày mai']) => 'unknown',
                    Str::contains($text, 'đã nộp') => 'submitted',
                    Str::contains($text, 'theo dõi') => 'tracked',
                    default => 'unknown'
                });
            }
        }

        return to_route('chat.history');
    }
}
