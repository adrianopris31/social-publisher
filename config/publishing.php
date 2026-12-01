<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daily Publishing Limits
    |--------------------------------------------------------------------------
    |
    | Publications allowed per connected account in any 24 hour window, kept a
    | bit under each platform's cap so posts are refused in the composer
    | instead of failing on the platform.
    |
    */

    'daily_limits' => [
        'youtube' => (int) env('PUBLISHING_LIMIT_YOUTUBE', 10),
        'instagram' => (int) env('PUBLISHING_LIMIT_INSTAGRAM', 50),
        'facebook' => (int) env('PUBLISHING_LIMIT_FACEBOOK', 30),
        // Direct Post: about 15 posts per creator per day, shared with every other app.
        // Inbox uploads: at most 5 pending shares per 24 hours.
        'tiktok' => (int) env('PUBLISHING_LIMIT_TIKTOK', env('TIKTOK_DIRECT_POST', false) ? 15 : 5),
        // Threads allows 250 API posts per 24 hours per profile.
        'threads' => (int) env('PUBLISHING_LIMIT_THREADS', 200),
        'linkedin' => (int) env('PUBLISHING_LIMIT_LINKEDIN', 50),
    ],

    /*
    |--------------------------------------------------------------------------
    | Project Daily Limits
    |--------------------------------------------------------------------------
    |
    | Publications the whole app may make per platform and quota day, shared by
    | every user. YouTube allows 100 video uploads per Google Cloud project per
    | day until a quota extension is granted, and resets quotas at midnight
    | Pacific Time. A publication that still hits the quota waits for the reset.
    |
    */

    'project_daily_limits' => [
        'youtube' => (int) env('PUBLISHING_PROJECT_LIMIT_YOUTUBE', 100),
    ],

    'quota_timezone' => 'America/Los_Angeles',

];
