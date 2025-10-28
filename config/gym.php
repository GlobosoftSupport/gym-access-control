<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Gym Access Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration settings for the gym access control system.
    |
    */

    'monthly_subscription_fee' => env('GYM_MONTHLY_FEE', 99.99),
    'day_pass_fee' => env('GYM_DAY_PASS_FEE', 15.99),
    'registration_fee' => env('GYM_REGISTRATION_FEE', 25.00),
    'late_fee' => env('GYM_LATE_FEE', 10.00),

    /*
    |--------------------------------------------------------------------------
    | Access Control Settings
    |--------------------------------------------------------------------------
    */

    'max_daily_accesses' => env('GYM_MAX_DAILY_ACCESSES', 10),
    'access_window_minutes' => env('GYM_ACCESS_WINDOW_MINUTES', 5), // Prevent duplicate entries
    'subscription_grace_days' => env('GYM_SUBSCRIPTION_GRACE_DAYS', 3),
    'payment_timeout_hours' => env('GYM_PAYMENT_TIMEOUT_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Locations and Devices
    |--------------------------------------------------------------------------
    */

    'locations' => [
        'main_entrance' => 'Main Entrance',
        'gym_floor' => 'Gym Floor',
        'locker_room' => 'Locker Room',
        'pool_area' => 'Pool Area',
        'group_class_room' => 'Group Class Room',
    ],

    'device_types' => [
        'openpath' => 'OpenPath Card Reader',
        'face_recognition' => 'Dahua Face Recognition',
        'manual' => 'Manual Entry',
    ],

    /*
    |--------------------------------------------------------------------------
    | Membership Types
    |--------------------------------------------------------------------------
    */

    'membership_types' => [
        'monthly' => [
            'name' => 'Monthly Membership',
            'fee' => 99.99,
            'billing_cycle' => 30, // days
            'access_level' => 'full',
        ],
        'annual' => [
            'name' => 'Annual Membership',
            'fee' => 999.99,
            'billing_cycle' => 365, // days
            'access_level' => 'full',
            'discount_percentage' => 16.67, // 2 months free
        ],
        'student' => [
            'name' => 'Student Membership',
            'fee' => 69.99,
            'billing_cycle' => 30, // days
            'access_level' => 'limited',
            'restrictions' => ['no_pool', 'peak_hours_only'],
        ],
        'senior' => [
            'name' => 'Senior Membership',
            'fee' => 79.99,
            'billing_cycle' => 30, // days
            'access_level' => 'full',
            'age_requirement' => 65,
        ],
        'day_pass' => [
            'name' => 'Day Pass',
            'fee' => 15.99,
            'billing_cycle' => 1, // days
            'access_level' => 'limited',
            'restrictions' => ['single_day', 'no_group_classes'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Operating Hours
    |--------------------------------------------------------------------------
    */

    'operating_hours' => [
        'monday' => ['open' => '05:00', 'close' => '23:00'],
        'tuesday' => ['open' => '05:00', 'close' => '23:00'],
        'wednesday' => ['open' => '05:00', 'close' => '23:00'],
        'thursday' => ['open' => '05:00', 'close' => '23:00'],
        'friday' => ['open' => '05:00', 'close' => '23:00'],
        'saturday' => ['open' => '06:00', 'close' => '22:00'],
        'sunday' => ['open' => '07:00', 'close' => '21:00'],
    ],

    'peak_hours' => [
        'morning' => ['start' => '06:00', 'end' => '09:00'],
        'evening' => ['start' => '17:00', 'end' => '20:00'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    */

    'notifications' => [
        'admin_email' => env('GYM_ADMIN_EMAIL', 'admin@gym.local'),
        'payment_failure_notify' => env('GYM_NOTIFY_PAYMENT_FAILURE', true),
        'subscription_expiry_days' => env('GYM_SUBSCRIPTION_EXPIRY_NOTIFY_DAYS', 7),
        'daily_access_report' => env('GYM_DAILY_ACCESS_REPORT', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Settings
    |--------------------------------------------------------------------------
    */

    'security' => [
        'max_failed_attempts' => env('GYM_MAX_FAILED_ATTEMPTS', 5),
        'lockout_duration_minutes' => env('GYM_LOCKOUT_DURATION', 15),
        'require_photo_verification' => env('GYM_REQUIRE_PHOTO_VERIFICATION', false),
        'log_all_attempts' => env('GYM_LOG_ALL_ATTEMPTS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Settings
    |--------------------------------------------------------------------------
    */

    'admin_panel' => [
        'items_per_page' => env('GYM_ADMIN_ITEMS_PER_PAGE', 25),
        'export_formats' => ['csv', 'excel', 'pdf'],
        'dashboard_refresh_seconds' => env('GYM_DASHBOARD_REFRESH', 30),
        'real_time_monitoring' => env('GYM_REAL_TIME_MONITORING', true),
    ],

];