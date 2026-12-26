<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplicationRequest;
use App\Models\Application;
use App\Services\ApplicationWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Ramsey\Uuid\Uuid;

class ImportController extends Controller
{
    private const COLUMNS = ['company', 'position', 'source', 'job_code', 'url', 'location', 'job_description', 'notes', 'status', 'applied_at', 'next_action', 'next_action_at'];

    private const LABELS = ['Vị trí' => 'position', 'Công ty' => 'company', 'Nguồn' => 'source', 'Địa điểm' => 'location',
        'Trạng thái' => 'status', 'Bước tiếp theo' => 'next_action', 'Thời hạn' => 'next_action_at', 'Ngày nộp' => 'applied_at', 'Liên kết' => 'url'];

    public function preview(Request $request, ApplicationWorkflow $workflow)
    {
        $file = $request->validate(['csv' => 'required|file|max:1024'])['csv'];
        $content = $file->get();
        if (! mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")) {
            throw ValidationException::withMessages(['csv' => 'Hãy lưu tệp dưới dạng CSV UTF-8.']);
        }
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, str_starts_with($content, "\xEF\xBB\xBF") ? substr($content, 3) : $content);
        rewind($stream);
        $header = array_map(fn ($v) => self::LABELS[trim((string) $v)] ?? trim((string) $v), fgetcsv($stream, escape: '') ?: []);
        if (array_diff(['company', 'position'], $header) || array_diff($header, self::COLUMNS) || count(array_unique($header)) !== count($header)) {
            throw ValidationException::withMessages(['csv' => 'Cần company và position. Kiểm tra tên cột, cột trùng hoặc cột chưa hỗ trợ.']);
        }

        $batch = (string) Str::uuid();
        $rows = $valid = $seen = [];
        for ($line = 2; ($values = fgetcsv($stream, escape: '')) !== false; $line++) {
            if ($values === [null]) {
                continue;
            }
            if (count($rows) >= 200) {
                throw ValidationException::withMessages(['csv' => 'Tối đa 200 hồ sơ mỗi lần nhập.']);
            }
            if (count($values) !== count($header)) {
                $rows[$line] = ['error' => 'Số cột không khớp hàng tiêu đề.'];

                continue;
            }
            $row = array_combine($header, array_map(fn ($v) => trim($v) === '' ? null : trim($v), $values));
            $row['status'] = array_flip(Application::LABELS)[$row['status'] ?? ''] ?? $row['status'] ?? 'Saved';
            if (($row['applied_at'] ?? null) === 'Chưa nộp') {
                $row['applied_at'] = null;
            }
            foreach (['applied_at', 'next_action_at'] as $field) {
                if (isset($row[$field])) {
                    $row[$field] = preg_replace('/^(\d\d)\/(\d\d)\/(\d{4})(?: (\d\d:\d\d))?$/', $field === 'applied_at' ? '$3-$2-$1' : '$3-$2-$1T$4', $row[$field]);
                }
            }
            $row['request_key'] = Uuid::uuid5($batch, (string) $line)->toString();
            $rows[$line] = $row;
            try {
                $data = $this->validateRow($request, $row);
                $url = $workflow->normalizeUrl($data['url'] ?? null);
                $source = mb_strtolower($data['source'] ?? '');
                $code = mb_strtolower($data['job_code'] ?? '');
                $keys = array_filter([$url, $source !== '' && $code !== '' ? "$source\0$code" : null]);
                if ($keys && in_array($data['status'], Application::ACTIVE, true)) {
                    $match = $request->user()->applications()->whereIn('status', Application::ACTIVE)
                        ->where(function ($q) use ($url, $source, $code) {
                            if ($url) {
                                $q->where('normalized_url', $url);
                            }
                            if ($source !== '' && $code !== '') {
                                $q->orWhere(['source_normalized' => $source, 'job_code_normalized' => $code]);
                            }
                        });
                    if (array_intersect_key($seen, array_flip($keys)) || $match->exists()) {
                        $rows[$line]['error'] = 'Trùng đường dẫn hoặc mã tin cùng nguồn.';

                        continue;
                    }
                    $seen += array_fill_keys($keys, true);
                }
                $valid[$line] = $data;
            } catch (ValidationException $e) {
                $rows[$line]['error'] = collect($e->errors())->flatten()->first();
            }
        }
        fclose($stream);
        if (! $rows) {
            throw ValidationException::withMessages(['csv' => 'Không có hồ sơ trong tệp.']);
        }
        Cache::put("csv:{$request->user()->id}:$batch", $valid, now()->addMinutes(15));

        return view('applications.import', compact('rows', 'batch', 'valid'));
    }

    public function confirm(Request $request, ApplicationWorkflow $workflow)
    {
        $input = $request->validate(['batch' => 'required|uuid', 'lines' => 'required|array|min:1|max:200', 'lines.*' => 'integer|distinct|min:2']);
        $key = "csv:{$request->user()->id}:{$input['batch']}";
        $valid = Cache::get($key);
        if (! $valid || array_diff($input['lines'], array_keys($valid))) {
            return to_route('applications.import.index')->withErrors(['csv' => 'Đợt nhập hết hạn hoặc dòng không hợp lệ. Hãy xem trước lại.']);
        }
        $saved = 0;
        $failures = [];
        foreach ($input['lines'] as $line) {
            try {
                $workflow->save($request->user(), $this->validateRow($request, $valid[$line]));
                $saved++;
            } catch (ValidationException $e) {
                $failures[$line] = collect($e->errors())->flatten()->first();
            }
        }
        Cache::forget($key);
        $request->session()->forget('duplicate');

        return to_route('applications.import.index')->with('ok', "Đã lưu $saved hồ sơ.")->with('failures', $failures);
    }

    private function validateRow(Request $request, array $row): array
    {
        $rules = ApplicationRequest::createFrom($request)->rules();
        $data = Validator::make($row, $rules, ['company.required' => 'Thiếu công ty.', 'position.required' => 'Thiếu vị trí.',
            'status.in' => 'Trạng thái không hợp lệ.', 'url.url' => 'Đường dẫn cần bắt đầu bằng http:// hoặc https://.'])->validate();
        $requiresDate = ! in_array($data['status'], ['Saved', 'Withdrawn'], true);
        if ($requiresDate !== isset($data['applied_at'])) {
            throw ValidationException::withMessages(['applied_at' => 'Ngày nộp không khớp trạng thái hồ sơ.']);
        }

        return $data;
    }
}
