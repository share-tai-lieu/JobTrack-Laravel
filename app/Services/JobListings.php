<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class JobListings
{
    public function all(): array
    {
        return config('job_listings.topcv');
    }

    public function draft(string $url): array
    {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');
        if (! in_array($host, ['www.topcv.vn', 'topcv.vn'], true)) {
            return ['url' => $url];
        }

        $path = parse_url($url, PHP_URL_PATH) ?? '';
        if (! preg_match('~^/viec-lam/[^/]+/([0-9]+)\.html/?$~D', $path, $matches)) {
            return ['url' => $url, 'source' => 'TopCV'];
        }

        $code = $matches[1];
        $fields = ['source' => 'TopCV', 'job_code' => $code];
        $listing = $this->all()[$code] ?? null;
        if (! $listing) {
            return $fields + ['url' => $url];
        }

        // The source only specifies the date. Show this editable convention in the form.
        $fields['deadline_at'] = Carbon::parse($listing['deadline'].' 23:59', 'Asia/Ho_Chi_Minh')->utc();

        return $fields + Arr::except($listing, 'deadline');
    }
}
