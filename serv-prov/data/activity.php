<?php
// serv-prov/data/activity.php
// Returns $activities array for the Recent Activity panel.
// Requires: $role.
// NOTE: Replace static sample data with real DB queries once tables are ready.

$activities = [];

switch ($role) {
    case 'repair':
        $activities = [
            ['dot' => 'dot-red',    'icon' => 'fa-wrench',         'text' => 'New repair request from John D.',    'time' => '2 min ago',  'badge' => 'pending'],
            ['dot' => 'dot-green',  'icon' => 'fa-check',          'text' => 'Job #1042 marked as complete',       'time' => '18 min ago', 'badge' => 'done'],
            ['dot' => 'dot-yellow', 'icon' => 'fa-clock',          'text' => 'Job #1041 in progress — ETA 2h',     'time' => '1 hr ago',   'badge' => 'active'],
            ['dot' => 'dot-blue',   'icon' => 'fa-star',           'text' => 'New 5-star review received',         'time' => '3 hr ago',   'badge' => null],
        ];
        break;

    case 'garage':
        $activities = [
            ['dot' => 'dot-green',  'icon' => 'fa-car',            'text' => 'Vehicle #G-07 checked in',           'time' => '5 min ago',  'badge' => 'active'],
            ['dot' => 'dot-red',    'icon' => 'fa-calendar-check', 'text' => 'Bay 3 booked for tomorrow 9 AM',     'time' => '30 min ago', 'badge' => 'pending'],
            ['dot' => 'dot-yellow', 'icon' => 'fa-door-open',      'text' => 'Bay 5 is now available',             'time' => '1 hr ago',   'badge' => null],
            ['dot' => 'dot-blue',   'icon' => 'fa-star',           'text' => '4-star review from Maria S.',        'time' => '4 hr ago',   'badge' => null],
        ];
        break;

    case 'towing':
        $activities = [
            ['dot' => 'dot-red',    'icon' => 'fa-bell',           'text' => 'Urgent dispatch — Mandaue City',     'time' => 'Just now',   'badge' => 'pending'],
            ['dot' => 'dot-yellow', 'icon' => 'fa-truck-moving',   'text' => 'Truck T-03 en route to client',      'time' => '12 min ago', 'badge' => 'active'],
            ['dot' => 'dot-green',  'icon' => 'fa-check-circle',   'text' => 'Tow #208 completed successfully',    'time' => '45 min ago', 'badge' => 'done'],
            ['dot' => 'dot-blue',   'icon' => 'fa-star',           'text' => 'New 5-star rating from Carlos M.',   'time' => '2 hr ago',   'badge' => null],
        ];
        break;

    case 'mechanic':
        $activities = [
            ['dot' => 'dot-red',    'icon' => 'fa-user-gear',      'text' => 'New job assigned — Honda Civic',     'time' => '8 min ago',  'badge' => 'pending'],
            ['dot' => 'dot-yellow', 'icon' => 'fa-hourglass-half', 'text' => 'Job #305 — brake pad replacement',  'time' => '40 min ago', 'badge' => 'active'],
            ['dot' => 'dot-green',  'icon' => 'fa-check',          'text' => 'Job #304 completed and signed off', 'time' => '2 hr ago',   'badge' => 'done'],
            ['dot' => 'dot-blue',   'icon' => 'fa-star',           'text' => 'Customer gave you 5 stars!',        'time' => '3 hr ago',   'badge' => null],
        ];
        break;
}
