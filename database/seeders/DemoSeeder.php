<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    // Fixed identifiers make this reference data repeatable without modifying an existing account.
    private function id(int $n): string
    {
        return sprintf('07000000-0000-4000-8000-%012d', $n);
    }

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \LogicException('Demo data is for isolated local and test environments only.');
        }
        DB::transaction(function () {
            $at = Carbon::parse('2026-06-15 03:00:00', 'UTC');
            $owners = [];
            foreach ([1 => 'An', 2 => 'Bình'] as $i => $name) {
                $owner = User::find($this->id($i));
                if (! $owner) {
                    $owner = new User(['name' => 'Demo '.$name, 'email' => 'demo-'.$i.'@example.test', 'password' => Str::random(48)]);
                    $owner->id = $this->id($i);
                    $owner->save();
                }
                $owners[$i] = $owner;
            }
            $rows = [
                1 => ['Mây Studio', 'Frontend Developer', 'TopCV', '01', 'Applied', false],
                2 => ['Lime Creative', 'Product Designer', 'TopCV', '02', 'Offer', true],
                3 => ['Nova Tech', 'Frontend Engineer', 'LinkedIn', '10', 'Interview', true],
                4 => ['Bình Minh', 'UI Designer', null, '12', 'Rejected', true],
                5 => ['Hạt Nắng', 'Web Developer', 'TopCV', null, 'Saved', false],
                6 => ['Đã xóa', 'QA', 'TopCV', '03', 'Applied', false],
                7 => ['Công ty của Bình', 'Designer', 'LinkedIn', '01', 'Offer', false],
            ];
            foreach ($rows as $i => [$company,$position,$source,$day,$status,$response]) {
                $owner = $owners[$i === 7 ? 2 : 1];
                $id = $this->id(100 + $i);
                if (Application::withTrashed()->whereKey($id)->exists()) {
                    continue;
                }
                $date = $day ? '2026-06-'.$day : null;
                $job = $owner->applications()->make(compact('company', 'position', 'status', 'source') + [
                    'applied_at' => $date, 'source_normalized' => $source ? mb_strtolower($source) : null,
                    'deadline_at' => $i === 5 ? '2026-06-17 10:00:00' : null,
                ]);
                $job->id = $id;
                $job->created_at = $date ?? $at;
                $job->updated_at = $at;
                $job->save();
                $seq = 0;
                $event = function ($kind, $from = null, $to = null, $date = null) use (&$seq, $i, $job, $owner, $at) {
                    $seq++;
                    $row = $job->events()->make(['user_id' => $owner->id, 'seq' => $seq, 'event_key' => $this->id(2000 + $i * 10 + $seq),
                        'kind' => $kind, 'from_status' => $from, 'to_status' => $to, 'effective_date' => $date, 'occurred_at' => $at]);
                    $row->id = $this->id(1000 + $i * 10 + $seq);
                    $row->created_at = $at;
                    $row->save();
                };
                $event('created', null, 'Saved');
                if ($date) {
                    $event('submitted', null, null, $date);
                }
                if ($i === 2) {
                    $event('status_changed', 'Saved', 'Interview');
                }
                if ($status !== 'Saved') {
                    $event('status_changed', $i === 2 ? 'Interview' : 'Saved', $status);
                }
                if ($response) {
                    $event('response_received');
                }
                if ($i === 6) {
                    $event('trashed');
                    $job->deleted_at = $at;
                    $job->save();
                }
                foreach (match ($i) {
                    2 => ['06', '09'],3 => ['16'],default => []
                } as $k => $roundDay) {
                    $round = $job->interviews()->make(['title' => 'Vòng '.($k + 1), 'starts_at' => '2026-06-'.$roundDay.' 02:00:00',
                        'timezone' => 'Asia/Ho_Chi_Minh', 'duration_minutes' => 60, 'format' => 'Online', 'status' => $i === 2 ? 'Completed' : 'Scheduled']);
                    $round->id = $this->id(3000 + $i * 10 + $k);
                    $round->save();
                }
            }
            if (! $owners[1]->resumes()->whereKey($this->id(4000))->exists()) {
                $cv = $owners[1]->resumes()->make(['name' => 'CV Frontend', 'is_master' => true]);
                $cv->id = $this->id(4000);
                $cv->save();
                $version = $cv->versions()->make(['user_id' => $owners[1]->id, 'number' => 1, 'origin' => 'manual',
                    'snapshot' => ['schema_version' => 1, 'title' => 'Demo An', 'summary' => 'Lập trình giao diện', 'skills' => 'React']]);
                $version->id = $this->id(4001);
                $version->save();
            }
        });
    }
}
