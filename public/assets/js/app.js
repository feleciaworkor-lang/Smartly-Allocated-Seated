const attachMobileMenu = () => {
  document.querySelector('.menu-button')?.addEventListener('click', () => {
    document.querySelector('.sidebar')?.classList.toggle('open');
  });
};

attachMobileMenu();

const buildFallbackShell = () => {
  if (document.querySelector('.dashboard-shell') || document.body.classList.contains('login-page')) return;

  const currentPath = window.location.pathname;
  const main = document.querySelector('main');
  if (!main) return;

  const shell = document.createElement('div');
  shell.className = 'dashboard-shell';

  const sidebar = document.createElement('aside');
  sidebar.className = 'sidebar';

  let navLinks = '';
  let officeName = 'Examination Office';
  if (currentPath.includes('/student/')) {
    officeName = 'Student portal';
    navLinks = '<a data-path="/student/examinations" href="/index.php/student/examinations">My examinations</a><a data-path="/student/seat-slip" href="/index.php/student/seat-slip">My seat slips</a>';
  } else if (currentPath.includes('/invigilator/')) {
    officeName = 'Invigilation portal';
    navLinks = '<a data-path="/invigilator/duties" href="/index.php/invigilator/duties">My duties</a><a data-path="/attendance" href="/index.php/attendance">Attendance</a><a data-path="/incidents" href="/index.php/incidents">Incidents</a>';
  } else if (currentPath.includes('/lecturer/')) {
    officeName = 'Lecturer / Staff';
    navLinks = '<a data-path="/lecturer/duties" href="/index.php/lecturer/duties">Examinations</a><a data-path="/lecturer/duties" href="/index.php/lecturer/duties">Availability</a>';
  } else if (currentPath.includes('/dean/')) {
    officeName = 'Dean / Head of Department';
    navLinks = '<a data-path="/dean/review" href="/index.php/dean/review">Department review</a><a data-path="/examinations" href="/index.php/examinations">Examination schedules</a><a data-path="/reports" href="/index.php/reports">Reports</a>';
  } else {
    navLinks = `
      <a data-path="/dashboard" href="/index.php/dashboard">Dashboard</a>
      <a data-path="/examinations" href="/index.php/examinations">Examination periods</a>
      <a data-path="/examinations/import" href="/index.php/examinations/import">Import schedules</a>
      <a data-path="/management/students" href="/index.php/management/students">Student registrations</a>
      <a data-path="/management/staff" href="/index.php/management/staff">Staff management</a>
      <a data-path="/management/halls" href="/index.php/management/halls">Hall management</a>
      <a data-path="/examinations" href="/index.php/examinations">Seat allocation</a>
      <a data-path="/examinations" href="/index.php/examinations">Invigilator allocation</a>
      <a data-path="/attendance" href="/index.php/attendance">Attendance</a>
      <a data-path="/incidents" href="/index.php/incidents">Incidents</a>
      <a data-path="/reports" href="/index.php/reports">Reports</a>
      <a data-path="/management/users" href="/index.php/management/users">User management</a>
      <a data-path="/inbox" href="/index.php/inbox">Inbox</a>
      <a data-path="/settings" href="/index.php/settings">System settings</a>
      <a data-path="/backups" href="/index.php/backups">Backup and recovery</a>`;
  }

  sidebar.innerHTML = `
    <div class="sidebar-brand"><span>UN</span><div><strong>UNILAK</strong><small>${officeName}</small></div></div>
    <nav aria-label="Primary navigation">${navLinks}</nav>
    <a class="logout-link" href="/index.php/logout">Sign out</a>`;

  sidebar.querySelectorAll('[data-path]').forEach((link) => {
    if (currentPath.includes(link.dataset.path)) link.classList.add('active');
  });

  const mainArea = document.createElement('div');
  mainArea.className = 'main-area';

  const topbar = document.createElement('header');
  topbar.className = 'topbar';
  topbar.innerHTML = `
    <button class="menu-button" type="button" aria-label="Toggle navigation">Menu</button>
    <strong class="topbar-title">Smartly Allocated Seat</strong>
    <a class="topbar-profile" href="/index.php/dashboard"><span>UN</span><div><strong>UNILAK</strong><small>Examination Platform</small></div></a>`;

  mainArea.append(topbar, main);
  main.classList.remove('container', 'py-4');
  main.classList.add('feature-main');

  shell.append(sidebar, mainArea);
  document.body.replaceChildren(shell);
  attachMobileMenu();
};

buildFallbackShell();
