<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Portal Identity — Bharat Electronics Limited (Ghaziabad Unit)
    |--------------------------------------------------------------------------
    */
    'portal_name' => env('BEL_PORTAL_NAME', 'BEL SBU Project Management Portal'),
    'organisation' => 'Bharat Electronics Limited (BEL)',
    'psu_label' => 'A Navratna Defence PSU',
    'unit' => 'Ghaziabad Unit',
    'unit_address' => 'Site IV, Sahibabad Industrial Area, Ghaziabad – 201010 (U.P.)',
    'environment_label' => env('BEL_ENV_LABEL', 'Internal Intranet • Offline Mode'),
    'force_https' => (bool) env('FORCE_HTTPS', false),
    'demo_mode' => (bool) env('BEL_DEMO_MODE', false),
    'demo_password' => env('BEL_DEMO_PASSWORD', 'BelDemo@2026'),

    /*
    |--------------------------------------------------------------------------
    | Target Runtime Baseline
    |--------------------------------------------------------------------------
    */
    'runtime' => [
        'php_min_version' => '8.3.0',
        'php_target_version' => '8.4',
        'laravel_target_major' => '13',
    ],

    /*
    |--------------------------------------------------------------------------
    | Initial Seeded Strategic Business Units (DB-driven; last 3 renameable)
    |--------------------------------------------------------------------------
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
    | Security Defaults (Configurable by Super Admin in Settings)
    |--------------------------------------------------------------------------
    */
    'security' => [
        'max_failed_login_attempts' => 5,
        'lockout_minutes' => 15, // Configurable assumption (not an official BEL policy)
        'session_timeout_minutes' => 30,
        'reset_token_expiry_minutes' => 30,
        'force_first_login_password_change' => true,
        'password_min_length' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Live Updates via Polling (MUST NOT Count as User Activity)
    |--------------------------------------------------------------------------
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
    */
    'task_timer' => [
        'table' => 'task_time_logs',
        'server_recorded_only' => true,
        'allow_multiple_running_per_user' => false,
        'max_single_session_hours' => 12,
    ],

    /*
    |--------------------------------------------------------------------------
    | File Upload Policy (Private Vault outside public/)
    |--------------------------------------------------------------------------
    */
    'uploads' => [
        'disk' => 'local',
        'max_size_kb' => 10240,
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
        'vendor/fonts/inter/inter-latin-400-normal.woff2',
        'vendor/fonts/inter/inter-latin-600-normal.woff2',
    ],
];
