<?php
/**
 * Build12 employee sidebar – Evaluation sub-pages + links to build12 employee section.
 * All links are relative to Php/Evaluation/employee/ (so dashboard.php, my_goals.php, etc.).
 * My Attendance, Request Leave, Payroll link to build12/employee/ HTML pages.
 */
$cp = $currentPage ?? '';
$openEvaluation = in_array($cp, [
  'dashboard', 'reviews', 'goals', 'okrs', 'goal_details', 'competencies', 'self_assessment',
  'feedback', 'badges', 'give_recognition', 'development', 'help', 'start_assessment'
]);
$openDashboard = ($cp === 'dashboard' || $cp === '');
// Base path to build12 employee section (for links to employee dashboard, profile, attendance, etc.)
$scriptPath = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
$build12Base = preg_replace('#/Php/Evaluation/employee.*#', '', $scriptPath);
if ($build12Base !== '' && $build12Base !== $scriptPath) {
  $build12Employee = $build12Base . '/employee';
} else {
  // Relative from Php/Evaluation/employee/ -> build12/employee
  $build12Employee = '../../../employee';
}
?>
<!-- ===== Sidebar (build12 employee) ===== -->
<aside
  x-data="{
    selected: '<?php echo $openDashboard ? 'Dashboard' : ($openEvaluation ? 'Evaluation' : ''); ?>',
    init() {
      if (<?php echo $openDashboard ? 'true' : 'false'; ?>) this.selected = 'Dashboard';
      else if (<?php echo $openEvaluation ? 'true' : 'false'; ?>) this.selected = 'Evaluation';
    }
  }"
  :class="sidebarToggle ? 'translate-x-0 lg:w-[90px]' : '-translate-x-full'"
  class="sidebar fixed top-0 left-0 z-[9999] flex h-screen w-[290px] flex-col overflow-y-hidden border-r border-gray-200 bg-white px-5 transition-transform duration-300 lg:static lg:translate-x-0 dark:border-gray-800 dark:bg-black"
>
  <div class="no-scrollbar flex flex-col overflow-y-auto duration-300 ease-linear">
    <nav>
      <div>
        <h3 class="mb-4 text-xs leading-[20px] text-gray-400 uppercase">
          <span class="menu-group-title" :class="sidebarToggle ? 'lg:hidden' : ''">MENU</span>
          <i :class="sidebarToggle ? 'lg:block hidden' : 'hidden'" class="bi bi-three-dots menu-group-icon mx-auto text-lg text-gray-400"></i>
        </h3>

        <ul class="mb-6 flex flex-col gap-4">
          <!-- Dashboard (expandable: My Overview + Evaluation Dashboard) -->
          <li>
            <a href="#" class="menu-item group" :class="selected === 'Dashboard' ? 'menu-item-active' : 'menu-item-inactive'" @click.prevent="selected = (selected === 'Dashboard' ? '' : 'Dashboard')">
              <i class="text-lg" :class="selected === 'Dashboard' ? 'bi bi-grid-fill text-blue-600' : 'bi bi-grid text-gray-500'"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Dashboard</span>
              <i class="bi bi-chevron-down menu-item-arrow text-sm transition-transform" :class="[selected === 'Dashboard' ? 'rotate-180 text-blue-600' : 'text-gray-400', sidebarToggle ? 'lg:hidden' : '']"></i>
            </a>
            <div class="translate transform overflow-hidden" :class="selected === 'Dashboard' ? 'block' : 'hidden'">
              <ul :class="sidebarToggle ? 'lg:hidden' : 'flex'" class="menu-dropdown mt-2 flex flex-col gap-1 pl-9">
                <li><a href="<?php echo htmlspecialchars($build12Employee); ?>/dashboard/dashboard.html" class="menu-dropdown-item menu-dropdown-item-inactive">My Overview</a></li>
              </ul>
            </div>
          </li>

          <!-- My Attendance (build12 employee) -->
          <li>
            <a href="<?php echo htmlspecialchars($build12Employee); ?>/attandance/attandance.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-calendar-check text-lg text-gray-500"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">My Attendance</span>
            </a>
          </li>

          <!-- My Profile (build12 employee) -->
          <li>
            <a href="<?php echo htmlspecialchars($build12Employee); ?>/profile/profile.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-person-badge text-lg text-gray-500"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">My Profile</span>
            </a>
          </li>

          <!-- Request Leave (build12 employee) -->
          <li>
            <a href="<?php echo htmlspecialchars($build12Employee); ?>/leave/leave.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-calendar-check text-lg text-gray-500"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Request Leave</span>
            </a>
          </li>

          <!-- Payroll Documents (build12 employee) -->
          <li>
            <a href="<?php echo htmlspecialchars($build12Employee); ?>/payroll/payroll.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-folder text-lg text-gray-500"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Payroll Documents</span>
            </a>
          </li>

          <!-- Evaluation (expandable – sub-pages in this app) -->
          <li>
            <a href="#" class="menu-item group" :class="selected === 'Evaluation' ? 'menu-item-active' : 'menu-item-inactive'" @click.prevent="selected = (selected === 'Evaluation' ? '' : 'Evaluation')">
              <i class="text-lg" :class="selected === 'Evaluation' ? 'bi bi-folder-fill text-blue-600' : 'bi bi-folder text-gray-500'"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">Evaluation</span>
              <i class="bi bi-chevron-down menu-item-arrow text-sm transition-transform" :class="[selected === 'Evaluation' ? 'rotate-180 text-blue-600' : 'text-gray-400', sidebarToggle ? 'lg:hidden' : '']"></i>
            </a>
            <div class="translate transform overflow-hidden" :class="selected === 'Evaluation' ? 'block' : 'hidden'">
              <ul :class="sidebarToggle ? 'lg:hidden' : 'flex'" class="menu-dropdown mt-2 flex flex-col gap-1 pl-9">
                <li><a href="dashboard.php" class="menu-dropdown-item <?php echo $cp === 'dashboard' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Dashboard</a></li>
                <li><a href="my_reviews.php" class="menu-dropdown-item <?php echo $cp === 'reviews' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">My Reviews</a></li>
                <li><a href="my_goals.php" class="menu-dropdown-item <?php echo in_array($cp, ['goals', 'goal_details']) ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">My Goals</a></li>
                <li><a href="my_okrs.php" class="menu-dropdown-item <?php echo $cp === 'okrs' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">My OKRs</a></li>
                <li><a href="my_competencies.php" class="menu-dropdown-item <?php echo $cp === 'competencies' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Competencies</a></li>
                <li><a href="self_assessment.php" class="menu-dropdown-item <?php echo in_array($cp, ['self_assessment', 'start_assessment']) ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Self Assessment</a></li>
                <li><a href="feedback.php" class="menu-dropdown-item <?php echo $cp === 'feedback' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Feedback</a></li>
                <li><a href="badges.php" class="menu-dropdown-item <?php echo $cp === 'badges' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">My Badges</a></li>
                <li><a href="give_recognition.php" class="menu-dropdown-item <?php echo $cp === 'give_recognition' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Give Recognition</a></li>
                <li><a href="development.php" class="menu-dropdown-item <?php echo $cp === 'development' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Development</a></li>
                <li><a href="help.php" class="menu-dropdown-item <?php echo $cp === 'help' ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'; ?>">Help</a></li>
              </ul>
            </div>
          </li>

          <!-- My Assets (build12 employee) -->
          <li>
            <a href="<?php echo htmlspecialchars($build12Employee); ?>/MyAssets/my-assets.html" class="menu-item group menu-item-inactive">
              <i class="bi bi-briefcase text-lg text-gray-500"></i>
              <span class="menu-item-text" :class="sidebarToggle ? 'lg:hidden' : ''">My Assets</span>
            </a>
          </li>
        </ul>
      </div>
    </nav>

    <!-- Promo / Help (build12-style) -->
    <div :class="sidebarToggle ? 'lg:hidden' : ''" class="mx-auto mb-10 w-full max-w-60 rounded-2xl bg-gray-50 px-4 py-5 text-center dark:bg-white/[0.03]">
      <h3 class="mb-2 font-semibold text-gray-900 dark:text-white">Need Help?</h3>
      <p class="text-theme-sm mb-4 text-gray-500 dark:text-gray-400">Check our guide or contact HR</p>
      <a href="help.php" class="flex items-center justify-center rounded-lg bg-brand-500 p-3 text-sm font-medium text-white transition-colors hover:bg-brand-600">Get Help</a>
    </div>
  </div>
</aside>
<!-- ===== Sidebar End ===== -->

<!-- Content area (build12) – same header on all employee pages -->
<div class="relative flex flex-1 flex-col overflow-x-hidden overflow-y-auto">
  <?php require_once __DIR__ . '/header_employee_top.php'; ?>
  <main class="flex-1 overflow-y-auto p-6 bg-gray-50 dark:bg-gray-900">
