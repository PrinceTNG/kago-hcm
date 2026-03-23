<!-- ===== Header (build12 employer exact) ===== -->
<header
  x-data="{ menuToggle: false }"
  class="sticky top-0 z-[99999] flex w-full border-gray-200 bg-white lg:border-b dark:border-gray-800 dark:bg-gray-900"
>
  <div class="flex grow flex-col items-center justify-between lg:flex-row lg:px-6">
    <div
      class="flex w-full items-center justify-between gap-2 border-b border-gray-200 px-3 py-3 sm:gap-4 lg:justify-normal lg:border-b-0 lg:px-0 lg:py-4 dark:border-gray-800"
    >
      <a href="dashboard.php">
        <span class="logo" :class="sidebarToggle ? 'hidden' : ''">
          <div class="text-2xl font-bold text-blue-600 dark:text-blue-400"></div>
        </span>
      </a>

      <!-- Hamburger Toggle BTN - Sidebar toggle for mobile/desktop -->
      <button
        style="width: 80px"
        :class="sidebarToggle ? 'lg:bg-transparent dark:lg:bg-transparent bg-gray-100 dark:bg-gray-800' : ''"
        class="z-[99999] flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition-colors lg:h-11 lg:w-11 dark:border-gray-800 dark:text-gray-400"
        @click.stop="sidebarToggle = !sidebarToggle"
      >
        <i class="bi bi-list hidden fill-current text-lg lg:block"></i>
        <i :class="sidebarToggle ? 'hidden' : 'block lg:hidden'" class="bi bi-list fill-current text-lg lg:hidden"></i>
        <i :class="sidebarToggle ? 'block lg:hidden' : 'hidden'" class="bi bi-x-lg fill-current text-lg"></i>
      </button>

      <!-- Logo for mobile -->
      <a href="dashboard.php" class="lg:hidden">
        <div class="text-xl font-bold text-blue-600 dark:text-blue-400"></div>
      </a>

      <!-- Application nav menu button for mobile -->
      <button
        class="z-[99999] flex h-10 w-10 items-center justify-center rounded-lg text-gray-700 transition-colors hover:bg-gray-100 lg:hidden dark:text-gray-400 dark:hover:bg-gray-800"
        :class="menuToggle ? 'bg-gray-100 dark:bg-gray-800' : ''"
        @click.stop="menuToggle = !menuToggle"
      >
        <i class="bi bi-three-dots text-lg"></i>
      </button>

      <!-- Search bar for desktop -->
      <div class="hidden lg:block">
        <form id="search-form" onsubmit="return false;">
          <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2">
              <i class="bi bi-search text-gray-500 dark:text-gray-400"></i>
            </span>
            <input
              type="text"
              placeholder="Search employees, departments..."
              id="search-input"
              class="h-11 w-full rounded-lg border border-gray-200 bg-transparent py-2.5 pr-14 pl-12 text-sm text-gray-800 transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 xl:w-[430px] dark:border-gray-800 dark:bg-gray-900 dark:bg-white/[0.03] dark:text-white/90 dark:placeholder:text-white/30"
              autocomplete="off"
            />
            <button
              id="search-button"
              type="button"
              class="absolute top-1/2 right-2.5 inline-flex -translate-y-1/2 items-center gap-0.5 rounded-lg border border-gray-200 bg-gray-50 px-[7px] py-[4.5px] text-xs -tracking-[0.2px] text-gray-500 transition-colors dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-400"
            >
              <span>⌘</span>
              <span>K</span>
            </button>
            <div
              id="search-results"
              class="absolute top-full right-0 left-0 mt-1 hidden max-h-96 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800"
            >
              <div class="py-2"></div>
            </div>
          </div>
        </form>
      </div>

      <!-- Right side navigation menu -->
      <div
        :class="menuToggle ? 'flex' : 'hidden'"
        class="w-full items-center justify-between gap-4 px-5 py-4 lg:flex lg:justify-end lg:px-0 lg:shadow-none shadow-theme-md"
      >
        <div class="flex items-center gap-2 2xsm:gap-3">
          <!-- Dark Mode Toggler -->
          <button
            class="relative flex h-11 w-11 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white"
            @click.prevent="darkMode = !darkMode"
          >
            <i class="bi bi-sun hidden text-lg dark:block"></i>
            <i class="bi bi-moon-stars text-lg dark:hidden"></i>
          </button>

          <!-- Notification Menu Area -->
          <div class="relative" x-data="{ dropdownOpen: false, notifying: true }" @click.outside="dropdownOpen = false">
            <button
              class="relative flex h-11 w-11 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white"
              @click.prevent="dropdownOpen = !dropdownOpen; notifying = false"
            >
              <span :class="!notifying ? 'hidden' : 'flex'" class="absolute top-0.5 right-0 z-1 h-2 w-2 rounded-full bg-orange-400">
                <span class="absolute -z-1 inline-flex h-full w-full animate-ping rounded-full bg-orange-400 opacity-75"></span>
              </span>
              <span
                class="notification-badge absolute -top-1 -right-1 z-2 flex h-5 w-5 items-center justify-center rounded-full border-2 border-white bg-red-500 text-[10px] font-bold text-white dark:border-gray-900"
                style="<?php echo (isset($unreadNotifications) && $unreadNotifications > 0) ? '' : 'display: none'; ?>"
              ><?php echo isset($unreadNotifications) ? (int)$unreadNotifications : 0; ?></span>
              <i class="bi bi-bell text-lg"></i>
            </button>

            <div
              x-show="dropdownOpen"
              x-transition:enter="transition ease-out duration-200"
              x-transition:enter-start="opacity-0 scale-95"
              x-transition:enter-end="opacity-100 scale-100"
              x-transition:leave="transition ease-in duration-150"
              x-transition:leave-start="opacity-100 scale-100"
              x-transition:leave-end="opacity-0 scale-95"
              class="absolute right-0 mt-2 flex h-[480px] w-[350px] flex-col rounded-2xl border border-gray-200 bg-white p-3 shadow-lg sm:w-[361px] dark:border-gray-800 dark:bg-gray-800"
              style="display: none"
            >
              <div class="mb-3 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-700">
                <h5 class="flex items-center gap-2 text-lg font-semibold text-gray-800 dark:text-white/90">
                  <i class="bi bi-bell text-orange-400"></i>
                  Notifications
                  <span class="rounded-full bg-orange-100 px-2 py-0.5 text-xs font-medium text-orange-800 dark:bg-orange-900 dark:text-orange-200"><?php echo isset($unreadNotifications) ? (int)$unreadNotifications : 0; ?></span>
                </h5>
                <button @click="dropdownOpen = false" class="text-gray-500 transition-colors hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                  <i class="bi bi-x-lg"></i>
                </button>
              </div>
              <ul class="notification-list custom-scrollbar flex h-auto flex-col space-y-1 overflow-y-auto">
                <li class="p-4 text-center">
                  <div class="text-gray-500 dark:text-gray-400">
                    <div class="mx-auto h-8 w-8 animate-spin rounded-full border-b-2 border-orange-500"></div>
                    <p class="mt-2 text-sm">Loading notifications...</p>
                  </div>
                </li>
              </ul>
            </div>
          </div>
        </div>

        <!-- USER ACCOUNT / PROFILE AREA -->
        <div class="relative" x-data="{ dropdownOpen: false }" @click.outside="dropdownOpen = false">
          <a
            class="flex items-center text-gray-700 dark:text-gray-400"
            href="#"
            @click.prevent="dropdownOpen = !dropdownOpen"
          >
            <span class="mr-3 h-11 w-11 overflow-hidden rounded-full">
              <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-r from-blue-500 to-purple-600 text-sm font-medium text-white">
                <?php echo isset($currentUser['initials']) ? htmlspecialchars($currentUser['initials']) : 'AD'; ?>
              </div>
            </span>
            <span class="text-theme-sm mr-1 block font-medium text-gray-900 dark:text-white">
              <?php echo isset($currentUser['name']) ? htmlspecialchars($currentUser['name']) : 'Admin User'; ?>
            </span>
            <svg
              :class="dropdownOpen && 'rotate-180'"
              class="stroke-gray-500 dark:stroke-gray-400"
              width="18"
              height="20"
              viewBox="0 0 18 20"
              fill="none"
              xmlns="http://www.w3.org/2000/svg"
            >
              <path d="M4.3125 8.65625L9 13.3437L13.6875 8.65625" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </a>

          <!-- DROPDOWN MENU -->
          <div
            x-show="dropdownOpen"
            class="absolute right-0 mt-[17px] flex w-[260px] flex-col rounded-2xl border border-gray-200 bg-white p-3 shadow-lg dark:border-gray-800 dark:bg-gray-800"
          >
            <div>
              <span class="text-theme-sm block font-medium text-gray-700 dark:text-gray-400">
                <?php echo isset($currentUser['role']) ? ucfirst(htmlspecialchars($currentUser['role'])) : 'System Administrator'; ?>
              </span>
              <span class="text-theme-xs mt-0.5 block text-gray-500 dark:text-gray-400">
                <?php echo isset($currentUser['email']) ? htmlspecialchars($currentUser['email']) : 'admin@kagohc.com'; ?>
              </span>
            </div>

            <ul class="flex flex-col gap-1 border-b border-gray-200 pt-4 pb-3 dark:border-gray-700">
              <li>
                <a href="settings.php" class="group text-theme-sm flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300">
                  <i class="bi bi-person text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"></i>
                  My Profile
                </a>
              </li>
              <li>
                <a href="#" class="group text-theme-sm flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300">
                  <i class="bi bi-person-plus text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"></i>
                  Add Admin
                </a>
              </li>
              <li>
                <a href="audit_log.php" class="group text-theme-sm flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300">
                  <i class="bi bi-journal-text text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"></i>
                  Admin Logs
                </a>
              </li>
              <li>
                <a href="settings.php" class="group text-theme-sm flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300">
                  <i class="bi bi-gear text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"></i>
                  Settings
                </a>
              </li>
              <li>
                <a href="#" class="group text-theme-sm flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300">
                  <i class="bi bi-question-circle text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"></i>
                  Help & Support
                </a>
              </li>
            </ul>

            <button
              type="button"
              class="group text-theme-sm mt-3 flex w-full items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300"
            >
              <i class="bi bi-box-arrow-right text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"></i>
              Sign out
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>
<!-- ===== Header End ===== -->
