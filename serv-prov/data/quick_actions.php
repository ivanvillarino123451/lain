<?php
// serv-prov/data/quick_actions.php
// Returns $actions array for the Quick Actions panel.
// Requires: $role.

$actions = [];

switch ($role) {
    case 'repair':
        $actions = [
            ['icon' => 'fa-plus',               'label' => 'New Job',          'href' => 'jobs.php'],
            ['icon' => 'fa-clipboard-list',     'label' => 'View Queue',       'href' => 'jobs.php'],
            ['icon' => 'fa-users',              'label' => 'Manage Staff',     'href' => 'staff.php'],
            ['icon' => 'fa-file-invoice',       'label' => 'Generate Invoice', 'href' => 'billing.php'],
            ['icon' => 'fa-calendar-days',      'label' => 'Schedule',         'href' => 'schedule.php'],
            ['icon' => 'fa-gear',               'label' => 'Settings',         'href' => 'settings.php'],
        ];
        break;

    case 'garage':
        $actions = [
            ['icon' => 'fa-car',                'label' => 'Check In Vehicle', 'href' => 'jobs.php'],
            ['icon' => 'fa-door-open',          'label' => 'Manage Bays',      'href' => 'jobs.php'],
            ['icon' => 'fa-calendar-plus',      'label' => 'Add Booking',      'href' => 'schedule.php'],
            ['icon' => 'fa-file-invoice',       'label' => 'Generate Invoice', 'href' => 'billing.php'],
            ['icon' => 'fa-calendar-days',      'label' => 'Schedule',         'href' => 'schedule.php'],
            ['icon' => 'fa-gear',               'label' => 'Settings',         'href' => 'settings.php'],
        ];
        break;

    case 'towing':
        $actions = [
            ['icon' => 'fa-bell',               'label' => 'New Dispatch',     'href' => 'jobs.php'],
            ['icon' => 'fa-truck',              'label' => 'Truck Status',     'href' => 'jobs.php'],
            ['icon' => 'fa-calendar-days',      'label' => 'Schedule',         'href' => 'schedule.php'],
            ['icon' => 'fa-file-invoice',       'label' => 'Generate Invoice', 'href' => 'billing.php'],
            ['icon' => 'fa-users',              'label' => 'Drivers',          'href' => 'staff.php'],
            ['icon' => 'fa-gear',               'label' => 'Settings',         'href' => 'settings.php'],
        ];
        break;

    case 'mechanic':
        $actions = [
            ['icon' => 'fa-clipboard-check',    'label' => 'My Jobs',          'href' => 'jobs.php'],
            ['icon' => 'fa-calendar-days',      'label' => 'My Schedule',      'href' => 'schedule.php'],
            ['icon' => 'fa-circle-user',        'label' => 'My Profile',       'href' => 'profile.php'],
            ['icon' => 'fa-comment-dots',       'label' => 'Message Client',   'href' => '#'],
            ['icon' => 'fa-chart-line',         'label' => 'My Stats',         'href' => '#'],
            ['icon' => 'fa-gear',               'label' => 'Settings',         'href' => 'settings.php'],
        ];
        break;
}
