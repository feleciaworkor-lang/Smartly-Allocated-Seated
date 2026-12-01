<?php

use App\Core\Session;

$role = (string) Session::get('role');
$base = $GLOBALS['config']['base_url'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$roleLabels = [
    'System Administrator' => 'Examination Office',
    'Examination Officer' => 'Examination Office',
    'Dean' => 'Dean / Head of Department',
    'Lecturer' => 'Lecturer / Staff',
    'Invigilator' => 'Invigilation portal',
    'Student' => 'Student portal',
    'ICT Support Officer' => 'ICT Support',
];

$links = [];

if ($role === 'Student') {
    $links = [
        ['label' => 'My examinations', 'path' => '/student/examinations'],
        ['label' => 'My seat slips', 'path' => '/student/seat-slip'],
        ['label' => 'Notifications', 'path' => '/inbox'],
    ];
} elseif ($role === 'Invigilator') {
    $links = [
        ['label' => 'My duties', 'path' => '/invigilator/duties'],
        ['label' => 'Attendance', 'path' => '/attendance'],
        ['label' => 'Incidents', 'path' => '/incidents'],
    ];
} elseif ($role === 'Lecturer') {
    $links = [
        ['label' => 'Examinations', 'path' => '/lecturer/duties'],
        ['label' => 'Availability', 'path' => '/lecturer/duties'],
        ['label' => 'Notifications', 'path' => '/inbox'],
    ];
} elseif ($role === 'Dean') {
    $links = [
        ['label' => 'Department review', 'path' => '/dean/review'],
        ['label' => 'Examination schedules', 'path' => '/examinations'],
        ['label' => 'Reports', 'path' => '/reports'],
    ];
} elseif ($role === 'Examination Officer') {
    $links = [
        ['label' => 'Dashboard', 'path' => '/dashboard'],
        ['label' => 'Examination periods', 'path' => '/examinations'],
        ['label' => 'Import schedules', 'path' => '/examinations/import'],
        ['label' => 'Student registrations', 'path' => '/management/students'],
        ['label' => 'Hall management', 'path' => '/management/halls'],
        ['label' => 'Seat allocation', 'path' => '/examinations'],
        ['label' => 'Invigilator allocation', 'path' => '/examinations'],
        ['label' => 'Attendance', 'path' => '/attendance'],
        ['label' => 'Incidents', 'path' => '/incidents'],
        ['label' => 'Reports', 'path' => '/reports'],
        ['label' => 'Inbox', 'path' => '/inbox'],
    ];
} elseif ($role === 'ICT Support Officer') {
    $links = [
        ['label' => 'Dashboard', 'path' => '/dashboard'],
        ['label' => 'Inbox', 'path' => '/inbox'],
        ['label' => 'System settings', 'path' => '/settings'],
        ['label' => 'Backup and recovery', 'path' => '/backups'],
    ];
} else {
    $links = [
        ['label' => 'Dashboard', 'path' => '/dashboard'],
        ['label' => 'Examination periods', 'path' => '/examinations'],
        ['label' => 'Import schedules', 'path' => '/examinations/import'],
        ['label' => 'Student registrations', 'path' => '/management/students'],
        ['label' => 'Staff management', 'path' => '/management/staff'],
        ['label' => 'Hall management', 'path' => '/management/halls'],
        ['label' => 'Seat allocation', 'path' => '/examinations'],
        ['label' => 'Invigilator allocation', 'path' => '/examinations'],
        ['label' => 'Attendance', 'path' => '/attendance'],
        ['label' => 'Incidents', 'path' => '/incidents'],
        ['label' => 'Reports', 'path' => '/reports'],
        ['label' => 'User management', 'path' => '/management/users'],
        ['label' => 'Inbox', 'path' => '/inbox'],
        ['label' => 'System settings', 'path' => '/settings'],
        ['label' => 'Backup and recovery', 'path' => '/backups'],
    ];
}
?>
<aside class="sidebar">
  <div class="sidebar-brand">
    <span>UN</span>
    <div><strong>UNILAK</strong><small><?= htmlspecialchars($roleLabels[$role] ?? 'Examination Office') ?></small></div>
  </div>
  <nav aria-label="Primary navigation">
    <?php foreach ($links as $link): ?>
      <?php
        $href = $base . $link['path'];
        $active = str_contains($path, $link['path']) || ($link['path'] === '/dashboard' && str_ends_with($path, '/dashboard'));
      ?>
      <a class="<?= $active ? 'active' : '' ?>" href="<?= htmlspecialchars($href) ?>"><?= htmlspecialchars($link['label']) ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="logout-link" href="<?= htmlspecialchars($base . '/logout') ?>">Sign out</a>
</aside>
