<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Portal Identity & Offline Intranet Metadata
    |--------------------------------------------------------------------------
    | Confirmed values from master project brief. Do not invent confidential
    | BEL internal policies or details.
    */
    'portal_name' => env('BEL_PORTAL_NAME', 'BEL SBU Project Management Portal'),
    'organisation' => 'Bharat Electronics Limited (BEL)',
    'unit' => 'Ghaziabad Unit',
    'environment_label' => env('BEL_ENV_LABEL', 'Internal Intranet • Offline Mode'),

    /*
    |--------------------------------------------------------------------------
    | Target Runtime Baseline (Checked by /health & INSTALL_MODULE1.ps1)
    |--------------------------------------------------------------------------
    | Laravel 13 requires PHP >= 8.3 (supports 8.3, 8.4, 8.5; drops PHP 8.2).
    */
    'runtime' => [
        'php_min_version' => '8.3.0',
        'php_target_version' => '8.4',
        'laravel_target_major' => '13',
    ],

    /*
    |--------------------------------------------------------------------------
    | Initial Seeded Strategic Business Units (DB-driven in Module 5)
    |--------------------------------------------------------------------------
    | Last three SBU names are configurable via the administration interface.
    */
    'default_sbus' => [
        ['code' => 'RADAR', 'name' => 'Radar', 'is_name_editable' => false],
        ['code' => 'ANTENNA', 'name' => 'Antenna', 'is_name_editable' => false],
        ['code' => 'TRAIN_METRO', 'name' => 'Train & Metro', 'is_name_editable' => false],
        ['code' => 'SBU_3', 'name' => 'SBU-3', 'is_name_editable' => true],
        ['code' => 'SBU_4', 'name' => 'SBU-4', 'is_name_editable' => true],
        ['code' => 'SBU_5', 'name' => 'SBU-5', 'is_name_editable' => true],
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Defaults (Enforced in Modules 3, 4, 8, 9 & 14)
    |--------------------------------------------------------------------------
    */
    'security' => [
        'max_failed_login_attempts' => 5,
        'lockout_minutes' => 15, // Configurable assumption (not an official BEL policy)
        'session_timeout_minutes' => 30,
        'force_first_login_password_change' => true,
        'password_min_length' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Live Updates via Polling (MUST NOT Count as User Activity)
    |--------------------------------------------------------------------------
    | Background polls must NEVER refresh `bel_last_activity`, otherwise
    | polling would silently defeat the 30-minute inactivity timeout.
    | Enforced server-side in Module 3 (CheckSessionTimeout middleware).
    */
    'polling' => [
        'enabled' => true,
        'interval_seconds' => 30,
        'header_flag' => 'X-BEL-Background-Poll',
        'excluded_route_patterns' => [
            'api/poll/*',
            'notifications/poll',
            'mail/unread-count',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Task Timer Configuration (Server-Recorded Time Only)
    |--------------------------------------------------------------------------
    | Table `task_time_logs` stores UTC `started_at` / `stopped_at` timestamps.
    | Elapsed duration is ALWAYS computed server-side (never trusted from JS).
    */
    'task_timer' => [
        'table' => 'task_time_logs',
        'server_recorded_only' => true,
        'allow_multiple_running_per_user' => false,
        'max_single_session_hours' => 12,
    ],

    /*
    |--------------------------------------------------------------------------
    | File Upload Policy (Enforced in Modules 8, 9 & 14)
    |--------------------------------------------------------------------------
    | Files are stored outside public/ and streamed only via authorised
    | controller endpoints after Policy verification.
    */
    'uploads' => [
        'disk' => 'local',
        'max_size_kb' => 10240, // 10 MB
        'allowed_extensions' => [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
            'txt', 'csv', 'png', 'jpg', 'jpeg', 'zip',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Offline Vendor Asset Manifest (Verified by /health)
    |--------------------------------------------------------------------------
    */
    'vendor_assets' => [
        'vendor/bootstrap/css/bootstrap.min.css',
        'vendor/bootstrap/js/bootstrap.bundle.min.js',
        'vendor/bootstrap-icons/font/bootstrap-icons.min.css',
        'vendor/chartjs/chart.umd.min.js',
        'vendor/fonts/inter/inter-latin-400-normal.woff2',
        'vendor/fonts/inter/inter-latin-600-normal.woff2',
    ],
];
