<?php
/**
 * Build12 employer sidebar – exact same structure as build12/employer pages.
 * "Evaluation" is one menu item with sub-tabs (Dashboard, Performance, Templates, Goals, Employees, Recognition, Analytics, Reports, Settings, Audit Log).
 * Other menu items link to build12/employer pages.
 */
$cp = $currentPage ?? '';
$emp = '../../../employer'; // base path from Php/Evaluation/admin/ to build12/employer
$openEvaluation = in_array($cp, [
  'dashboard', 'reviews', 'cycles', 'calibration', 'nine_box',
  'templates', 'create_template', 'competencies', 'add_competency', 'edit_competency',
  'goals', 'okrs', 'goal_approval',
  'employees', 'feedback', 'badges', 'leaderboard', 'analytics', 'reports', 'settings', 'audit_log'
]);
$openPerformance = in_array($cp, ['reviews', 'cycles', 'calibration', 'nine_box']);
$openTemplates = in_array($cp, ['templates', 'create_template', 'competencies', 'add_competency', 'edit_competency']);
$openGoals = in_array($cp, ['goals', 'okrs', 'goal_approval']);
$openRecognition = in_array($cp, ['feedback', 'badges', 'leaderboard']);
?>
<!-- ===== Sidebar (build12 employer exact) ===== -->
<aside
  x-data="{
    selected: '<?php echo $openEvaluation ? 'Evaluation' : ''; ?>',
    init() {
      if (<?php echo $openEvaluation ? 'true' : 'false'; ?>) this.selected = 'Evaluation';
    }
  }"
  :class="sidebarToggle ? 'translate-x-0 lg:w-[90px]' : '-translate-x-full'"
  class="sidebar fixed top-0 left-0 z-[9999] flex h-screen w-[290px] flex-col overflow-y-hidden border-r border-gray-200 bg-white px-5 transition-transform duration-300 lg:static lg:translate-x-0 dark:border-gray-800 dark:bg-black"
>
  <!-- SIDEBAR HEADER -->
  <div
    :class="sidebarToggle ? 'justify-center' : 'justify-between'"
    class="sidebar-header flex items-center gap-2 pt-8 pb-7"
  >
    <!-- Logo and toggle button (build12 style – empty or minimal) -->
  </div>
  <!-- SIDEBAR HEADER -->

  <div class="no-scrollbar flex flex-col overflow-y-auto duration-300 ease-linear">
    <nav>
      <div>
        <h3 class="mb-4 text-xs leading-[20px] text-gray-400 uppercase">
          <span class="menu-group-title" :class="sidebarToggle ? 'lg:hidden' : ''">MENU</span>
          <i :class="sidebarToggle ? 'lg:block hidden' : 'hidden'" class="bi bi-three-dots menu-group-icon mx-auto text-lg text-gray-400"></i>
        </h3>

        <ul class="mb-6 flex flex-col gap-4">
          <!-- Dashboard (build12 employer) -->
          <li>
            <a href="<?php echo $emp; ?>/dashboard/dashboard.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-grid text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Dashboard</span>
            </a>
          </li>

          <!-- Guide & Pathway -->
          <li>
            <a href="<?php echo $emp; ?>/path/path.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-compass text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Guide & Pathway</span>
            </a>
          </li>

          <!-- Manage Employees -->
          <li>
            <a href="#" @click.prevent="selected = (selected === 'Employees' ? '' : 'Employees')" class="menu-item group menu-item-inactive">
              <i class="bi bi-people text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Manage Employees</span>
              <i class="bi bi-chevron-down menu-item-arrow absolute top-1/2 right-2.5 -translate-y-1/2 text-sm" :class="[selected === 'Employees' ? 'text-blue-600 rotate-180' : 'text-gray-400', sidebarToggle ? 'lg:hidden' : '']"></i>
            </a>
            <div class="translate transform overflow-hidden" :class="selected === 'Employees' ? 'block' : 'hidden'">
              <ul :class="sidebarToggle ? 'lg:hidden' : 'flex'" class="menu-dropdown mt-2 flex flex-col gap-1 pl-9">
                <li><a href="<?php echo $emp; ?>/manage-employees/employees.html" class="menu-dropdown-item menu-dropdown-item-inactive">View All Employees</a></li>
                <li><a href="<?php echo $emp; ?>/manage-employees/manage-employees.html" class="menu-dropdown-item menu-dropdown-item-inactive">Add/Edit Employee</a></li>
              </ul>
            </div>
          </li>

          <!-- Employee Profile -->
          <li>
            <a href="<?php echo $emp; ?>/employee-profile/employee-profile.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-person-badge text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Employee Profile</span>
            </a>
          </li>

          <!-- Employee Documents -->
          <li>
            <a href="<?php echo $emp; ?>/documents/documents.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-folder text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Employee Documents</span>
            </a>
          </li>

          <!-- Manage Leave -->
          <li>
            <a href="<?php echo $emp; ?>/leave/leave.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-calendar-check text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Manage Leave</span>
            </a>
          </li>

          <!-- Manage Payroll -->
          <li>
            <a href="<?php echo $emp; ?>/payroll/payroll.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-cash-stack text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Manage Payroll</span>
            </a>
          </li>

          <!-- Employee Conduct -->
          <li>
            <a href="<?php echo $emp; ?>/conduct/conduct.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-clipboard-check text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Employee Conduct</span>
            </a>
          </li>

          <!-- Attendance Tracker -->
          <li>
            <a href="<?php echo $emp; ?>/attandance/attandance.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-calendar-check text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Attendance Tracker</span>
            </a>
          </li>

          <!-- Manage Assets -->
          <li>
            <a href="<?php echo $emp; ?>/assets/assets.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-pc-display-horizontal text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Manage Assets</span>
            </a>
          </li>

          <!-- Compliance & Reports -->
          <li>
            <a href="<?php echo $emp; ?>/compliance/compliance.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-file-earmark-bar-graph text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Compliance & Reports</span>
            </a>
          </li>

          <!-- Evaluation (Kago KPI – sub-tabs: Dashboard, Performance, Templates, Goals, Employees, Recognition, Analytics, Reports, Settings, Audit Log) -->
          <li>
            <a href="#" @click.prevent="selected = (selected === 'Evaluation' ? '' : 'Evaluation')" class="menu-item group <?php echo $openEvaluation ? 'menu-item-active' : 'menu-item-inactive'; ?>">
              <i class="bi <?php echo $openEvaluation ? 'bi-clipboard-check-fill text-blue-600' : 'bi-clipboard-check text-gray-500'; ?> text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Evaluation</span>
              <i class="bi bi-chevron-down menu-item-arrow text-sm transition-transform" :class="[selected === 'Evaluation' ? 'rotate-180 text-blue-600' : 'text-gray-400', sidebarToggle ? 'lg:hidden' : '']"></i>
            </a>
            <div class="translate transform overflow-hidden" :class="selected === 'Evaluation' ? 'block' : 'hidden'">
              <ul :class="sidebarToggle ? 'lg:hidden' : 'flex'" class="menu-dropdown mt-2 flex flex-col gap-1 pl-9">
                <li><a href="dashboard.php" class="menu-dropdown-item <?php echo $cp === 'dashboard' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Dashboard</a></li>
                <li>
                  <span class="menu-dropdown-item menu-dropdown-item-inactive block font-medium">Performance</span>
                  <ul class="ml-4 mt-1 flex flex-col gap-0.5 border-l border-gray-200 pl-3 dark:border-gray-700">
                    <li><a href="reviews.php" class="menu-dropdown-item <?php echo $cp === 'reviews' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">All Reviews</a></li>
                    <li><a href="review_cycles.php" class="menu-dropdown-item <?php echo $cp === 'cycles' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Review Cycles</a></li>
                    <li><a href="calibration.php" class="menu-dropdown-item <?php echo $cp === 'calibration' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Calibration</a></li>
                    <li><a href="nine_box.php" class="menu-dropdown-item <?php echo $cp === 'nine_box' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">9-Box Grid</a></li>
                  </ul>
                </li>
                <li>
                  <span class="menu-dropdown-item menu-dropdown-item-inactive block font-medium">KPI Templates</span>
                  <ul class="ml-4 mt-1 flex flex-col gap-0.5 border-l border-gray-200 pl-3 dark:border-gray-700">
                    <li><a href="templates.php" class="menu-dropdown-item <?php echo $cp === 'templates' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">All Templates</a></li>
                    <li><a href="create_template.php" class="menu-dropdown-item <?php echo $cp === 'create_template' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Create Template</a></li>
                    <li><a href="competencies.php" class="menu-dropdown-item <?php echo $cp === 'competencies' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Competencies</a></li>
                  </ul>
                </li>
                <li>
                  <span class="menu-dropdown-item menu-dropdown-item-inactive block font-medium">Goals & OKRs</span>
                  <ul class="ml-4 mt-1 flex flex-col gap-0.5 border-l border-gray-200 pl-3 dark:border-gray-700">
                    <li><a href="goals.php" class="menu-dropdown-item <?php echo $cp === 'goals' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Employee Goals</a></li>
                    <li><a href="okrs.php" class="menu-dropdown-item <?php echo $cp === 'okrs' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">OKRs</a></li>
                    <li><a href="goal_approval.php" class="menu-dropdown-item <?php echo $cp === 'goal_approval' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Pending Approvals</a></li>
                  </ul>
                </li>
                <li><a href="employees.php" class="menu-dropdown-item <?php echo $cp === 'employees' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Employees</a></li>
                <li>
                  <span class="menu-dropdown-item menu-dropdown-item-inactive block font-medium">Recognition</span>
                  <ul class="ml-4 mt-1 flex flex-col gap-0.5 border-l border-gray-200 pl-3 dark:border-gray-700">
                    <li><a href="feedback.php" class="menu-dropdown-item <?php echo $cp === 'feedback' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Feedback</a></li>
                    <li><a href="badges.php" class="menu-dropdown-item <?php echo $cp === 'badges' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Badges & Awards</a></li>
                    <li><a href="leaderboard.php" class="menu-dropdown-item <?php echo $cp === 'leaderboard' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?> text-sm">Leaderboard</a></li>
                  </ul>
                </li>
                <li><a href="analytics.php" class="menu-dropdown-item <?php echo $cp === 'analytics' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Analytics</a></li>
                <li><a href="reports.php" class="menu-dropdown-item <?php echo $cp === 'reports' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Reports</a></li>
                <li><a href="settings.php" class="menu-dropdown-item <?php echo $cp === 'settings' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Settings</a></li>
                <li><a href="audit_log.php" class="menu-dropdown-item <?php echo $cp === 'audit_log' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Audit Log</a></li>
              </ul>
            </div>
          </li>

          <!-- Employee Termination -->
          <li>
            <a href="<?php echo $emp; ?>/Termination/Termination.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-person-x text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Employee Termination</span>
            </a>
          </li>

          <!-- Online Meetings -->
          <li>
            <a href="<?php echo $emp; ?>/meet/meet.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-camera-video text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Online Meetings</span>
            </a>
          </li>

          <!-- Documentation -->
          <li>
            <a href="<?php echo $emp; ?>/documentation/documentation.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-file-earmark-text text-gray-500 text-lg"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Documentation</span>
            </a>
          </li>
        </ul>
      </div>
    </nav>

    <!-- Promo Box (build12 employer exact) -->
    <div :class="sidebarToggle ? 'lg:hidden' : ''" class="mx-auto mb-10 w-full max-w-60 rounded-2xl bg-gray-50 px-4 py-5 text-center dark:bg-white/[0.03]">
      <h3 class="mb-2 font-semibold text-gray-900 dark:text-white">Custom Kago HC Solution</h3>
      <p class="text-theme-sm mb-4 text-gray-500 dark:text-gray-400">Get your own custom Kago HC software tailored specifically to your company's needs and workflows.</p>
      <a href="https://kago.digital/" target="_blank" rel="nofollow" class="bg-brand-500 hover:bg-brand-600 flex items-center justify-center rounded-lg p-3 text-sm font-medium text-white transition-colors">Get Custom Quote</a>
    </div>
  </div>
</aside>
<!-- ===== Sidebar End ===== -->

<!-- Content area (build12) – same header on all evaluation pages -->
<div class="relative flex flex-1 flex-col overflow-x-hidden overflow-y-auto">
  <?php require_once __DIR__ . '/header_admin_top.php'; ?>
  <main class="flex-1 overflow-y-auto p-6 bg-gray-50 dark:bg-gray-900">
