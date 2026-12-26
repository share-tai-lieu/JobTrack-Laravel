<?php

namespace App\Http\Controllers;

use App\Models\ResumeVersion;
use App\Services\JobListings;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function index(Request $request, JobListings $listings)
    {
        $saved = $request->user()->applications()->where('source_normalized', 'topcv')
            ->whereIn('job_code', array_map('strval', array_keys($listings->all())))->pluck('id', 'job_code');

        return view('jobs.index', ['listings' => $listings->all(), 'saved' => $saved]);
    }

    public function compare(Request $request)
    {
        $input = $request->validate(['job' => 'nullable|uuid', 'version' => 'nullable|uuid']);
        $owner = $request->user();
        $applications = $owner->applications()->latest();
        $resumes = ResumeVersion::where('user_id', $owner->id)->with('resume')->latest();
        $job = isset($input['job']) ? (clone $applications)->findOrFail($input['job']) : null;
        $version = isset($input['version']) ? (clone $resumes)->findOrFail($input['version']) : null;

        return view('jobs.compare', [
            'job' => $job, 'version' => $version,
            'jobs' => $applications->get(['id', 'company', 'position']),
            'versions' => $resumes->get(['id', 'resume_id', 'number']),
        ]);
    }
}
