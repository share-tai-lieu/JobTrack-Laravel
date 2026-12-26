<?php

namespace App\Http\Controllers;

use App\Models\ResumeVersion;
use App\Services\JobListings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JobController extends Controller
{
    public function index(Request $request, JobListings $listings)
    {
        $saved = $request->user()->applications()->where('source_normalized', 'topcv')
            ->whereIn('job_code', array_map('strval', array_keys($listings->all())))->pluck('id', 'job_code');

        return view('jobs.index', ['listings' => $listings->all(), 'saved' => $saved]);
    }

    public function compare(Request $request, ?string $draft = null)
    {
        $input = $request->validate(['job' => 'nullable|uuid', 'version' => 'nullable|uuid']);
        $owner = $request->user();
        $saved = $draft ? DB::table('resume_optimizations')->where('user_id', $owner->id)->where('id', $draft)->first() : null;
        abort_if($draft && ! $saved, 404);
        if ($saved) {
            $input = ['job' => $saved->application_id, 'version' => $saved->source_version_id];
        }
        $applications = $owner->applications()->latest();
        $resumes = ResumeVersion::where('user_id', $owner->id)->with('resume')->latest();
        $job = isset($input['job']) ? (clone $applications)->find($input['job']) : null;
        abort_if(! $saved && isset($input['job']) && ! $job, 404);
        $version = isset($input['version']) ? (clone $resumes)->findOrFail($input['version']) : null;

        return view('jobs.compare', [
            'history' => DB::table('resume_optimizations')->where('user_id', $owner->id)->latest()->limit(10)->get(['id', 'cv', 'target', 'created_at']),
            'saved' => $saved, 'job' => $job, 'version' => $version,
            'jobs' => $applications->get(['id', 'company', 'position', 'job_description']),
            'versions' => $resumes->get(['id', 'resume_id', 'number', 'snapshot']),
        ]);
    }
}
