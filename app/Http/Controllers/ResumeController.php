<?php

namespace App\Http\Controllers;

use App\Models\ApplicationResumeLink;
use App\Models\ResumeVersion;
use App\Services\Mutation;
use Illuminate\Http\Request;

class ResumeController extends Controller
{
    public function index(Request $request)
    {
        $resumes = $request->user()->resumes()->with(['versions' => fn ($q) => $q->orderByDesc('number')])
            ->orderByDesc('is_master')->latest('updated_at')->get();

        return view('resumes.index', compact('resumes'));
    }

    public function create()
    {
        return view('resumes.form', ['version' => null]);
    }

    public function show(Request $request, string $version)
    {
        $version = ResumeVersion::where('user_id', $request->user()->id)->with('resume')->findOrFail($version);

        return view('resumes.show', compact('version'));
    }

    public function edit(Request $request, string $version)
    {
        $version = ResumeVersion::where('user_id', $request->user()->id)->with('resume')->findOrFail($version);

        return view('resumes.form', compact('version'));
    }

    public function save(Request $request, ?string $resume = null)
    {
        $owner = $request->user();
        $data = $request->validate(['request_key' => 'required|uuid', 'name' => ($resume ? 'sometimes' : 'required').'|string|max:150',
            'title' => 'required|string|max:200', 'contact' => 'nullable|string|max:500', 'summary' => 'required|string|max:5000',
            'experience' => 'nullable|string|max:15000', 'skills' => 'nullable|string|max:5000', 'education' => 'nullable|string|max:5000']);
        $id = Mutation::run($owner, 'resume.save.'.$resume, $data, function ($data) use ($owner, $resume) {
            $cv = $resume ? $owner->resumes()->whereNull('archived_at')->lockForUpdate()->findOrFail($resume) :
                $owner->resumes()->create(['name' => $data['name'], 'is_master' => ! $owner->resumes()->whereNull('archived_at')->exists()]);
            unset($data['name']);
            $version = $cv->versions()->create(['user_id' => $owner->id, 'number' => 1 + ($cv->versions()->max('number') ?? 0),
                'origin' => 'manual', 'snapshot' => ['schema_version' => 1, ...$data]]);
            $cv->touch();

            return $version->id;
        });

        return to_route('versions.show', $id)->with('ok', 'Đã lưu phiên bản CV mới.');
    }

    public function manage(Request $request, string $resume)
    {
        $owner = $request->user();
        $data = $request->validate(['request_key' => 'required|uuid', 'action' => 'required|in:master,archive,restore']);
        Mutation::run($owner, 'resume.manage.'.$resume, $data, function ($data) use ($owner, $resume) {
            $cv = $owner->resumes()->lockForUpdate()->findOrFail($resume);
            if ($data['action'] === 'master') {
                abort_if($cv->archived_at, 409);
                $owner->resumes()->where('is_master', true)->update(['is_master' => false]);
                $cv->refresh()->update(['is_master' => true]);
            } else {
                $cv->update(['is_master' => false, 'archived_at' => $data['action'] === 'archive' ? now() : null]);
            }

            return $cv->id;
        });

        return to_route('resumes.index')->with('ok', 'Đã cập nhật kho CV.');
    }

    public function link(Request $request, string $application)
    {
        $owner = $request->user();
        $data = $request->validate(['request_key' => 'required|uuid', 'resume_version_id' => 'required|uuid']);
        Mutation::run($owner, 'cv.link.'.$application, $data, function ($data) use ($owner, $application) {
            $app = $owner->applications()->lockForUpdate()->findOrFail($application);
            $version = ResumeVersion::where('user_id', $owner->id)->whereHas('resume', fn ($q) => $q->whereNull('archived_at'))->findOrFail($data['resume_version_id']);
            $app->links()->where('is_current', true)->update(['is_current' => false]);

            return $app->links()->create(['user_id' => $owner->id, 'resume_version_id' => $version->id, 'linked_at' => now(), 'is_current' => true])->id;
        });

        return to_route('applications.show', $application)->with('ok', 'Đã chọn CV. Hãy xác nhận khi gửi bản này.');
    }

    public function submit(Request $request, string $link)
    {
        $owner = $request->user();
        $id = Mutation::run($owner, 'cv.submit.'.$link, $request->validate(['request_key' => 'required|uuid']), function () use ($owner, $link) {
            $row = ApplicationResumeLink::where('user_id', $owner->id)->lockForUpdate()->findOrFail($link);
            $app = $owner->applications()->findOrFail($row->application_id);
            abort_unless($app->applied_at && $row->is_current && ! $row->submitted_at, 409, 'Kiểm tra ngày nộp và phiên bản CV đã chọn.');
            $row->update(['submitted_at' => now()]);

            return $app->id;
        });

        return to_route('applications.show', $id)->with('ok', 'Đã ghi nhận phiên bản CV đã gửi.');
    }
}
