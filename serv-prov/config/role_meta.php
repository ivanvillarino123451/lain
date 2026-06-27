<?php
// serv-prov/config/role_meta.php
// Centralised role definitions: labels, icons, greeting text, and stat card configs.
// Requires $role to already be set (set in config/auth.php).

$roleMeta = [
    'repair'   => [
        'label'    => 'Repair Shop',
        'icon'     => 'fa-wrench',
        'greeting' => 'Manage your repair jobs, staff, and customer requests.',
        'cards'    => [
            ['icon' => 'fa-clipboard-list', 'label' => 'Active Jobs',       'key' => 'active_jobs'],
            ['icon' => 'fa-clock',          'label' => 'Pending Requests',  'key' => 'pending_requests'],
            ['icon' => 'fa-users',          'label' => 'Mechanics On Duty', 'key' => 'mechanics_on_duty'],
            ['icon' => 'fa-star',           'label' => 'Avg. Rating',       'key' => 'avg_rating'],
        ],
    ],
    'garage'   => [
        'label'    => 'Garage',
        'icon'     => 'fa-warehouse',
        'greeting' => 'Track vehicle storage, bay availability, and bookings.',
        'cards'    => [
            ['icon' => 'fa-car',            'label' => 'Vehicles Stored',   'key' => 'vehicles_stored'],
            ['icon' => 'fa-door-open',      'label' => 'Bays Available',    'key' => 'bays_available'],
            ['icon' => 'fa-calendar-check', 'label' => "Today's Bookings",  'key' => 'todays_bookings'],
            ['icon' => 'fa-star',           'label' => 'Avg. Rating',       'key' => 'avg_rating'],
        ],
    ],
    'towing'   => [
        'label'    => 'Towing Service',
        'icon'     => 'fa-truck',
        'greeting' => 'Monitor dispatch requests, truck status, and active tows.',
        'cards'    => [
            ['icon' => 'fa-bell',           'label' => 'Dispatch Requests', 'key' => 'dispatch_requests'],
            ['icon' => 'fa-truck-moving',   'label' => 'Trucks En Route',   'key' => 'trucks_en_route'],
            ['icon' => 'fa-check-circle',   'label' => 'Completed Today',   'key' => 'completed_today'],
            ['icon' => 'fa-star',           'label' => 'Avg. Rating',       'key' => 'avg_rating'],
        ],
    ],
    'mechanic' => [
        'label'    => 'Mechanic',
        'icon'     => 'fa-user-gear',
        'greeting' => 'View assigned jobs, parts requests, and your schedule.',
        'cards'    => [
            ['icon' => 'fa-screwdriver-wrench', 'label' => 'Assigned Jobs', 'key' => 'assigned_jobs'],
            ['icon' => 'fa-hourglass-half',     'label' => 'In Progress',   'key' => 'in_progress'],
            ['icon' => 'fa-check-circle',       'label' => 'Done Today',    'key' => 'done_today'],
            ['icon' => 'fa-star',               'label' => 'Avg. Rating',   'key' => 'avg_rating'],
        ],
    ],
];

$meta = $roleMeta[$role];
