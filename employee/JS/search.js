class EmployeeSearch {
  constructor() {
    this.searchInput = document.getElementById("search-input");
    this.searchButton = document.getElementById("search-button");
    this.searchResults = document.getElementById("search-results");
    this.debounceTimeout = null;

    // Define the searchable pages
    this.pages = [
      { name: "Dashboard", url: "https://demohc.kago.digital/employee/dashboard/dashboard.html", icon: "bi-speedometer2", desc: "Overview and metrics" },
      { name: "Evaluation", url: "../../Php/Evaluation/employee/dashboard.php", icon: "bi-star", desc: "Performance reviews" },
      { name: "Payroll", url: "https://demohc.kago.digital/employee/payroll/payroll.html", icon: "bi-cash-stack", desc: "Payslips and earnings" },
      { name: "Leave", url: "https://demohc.kago.digital/employee/leave/leave.html", icon: "bi-calendar-event", desc: "Request and track time off" },
      { name: "Profile", url: "https://demohc.kago.digital/employee/profile/profile.html", icon: "bi-person", desc: "Personal information" },
      { name: "Attendance", url: "https://demohc.kago.digital/employee/attandance/attandance.html", icon: "bi-clock-history", desc: "Clock-in records" }
    ];

    this.init();
  }

  init() {
    this.searchInput.addEventListener("focus", () => this.handleInput({ target: this.searchInput }));
    this.searchInput.addEventListener("input", (e) => this.handleInput(e));
    
    // Keyboard shortcuts
    document.addEventListener("keydown", (e) => {
      if ((e.metaKey || e.ctrlKey) && e.key === "k") {
        e.preventDefault();
        this.searchInput.focus();
      }
      if (e.key === "Escape") this.hideResults();
    });

    document.addEventListener("click", (e) => {
      if (!this.searchInput.contains(e.target) && !this.searchResults.contains(e.target)) {
        this.hideResults();
      }
    });
  }

  handleInput(e) {
    const query = e.target.value.toLowerCase().trim();

    if (this.debounceTimeout) clearTimeout(this.debounceTimeout);

    this.debounceTimeout = setTimeout(() => {
      // If query is empty, show all pages as "Suggestions", else filter
      const filtered = this.pages.filter(page => 
        page.name.toLowerCase().includes(query) || 
        page.desc.toLowerCase().includes(query)
      );
      this.displayResults(filtered);
    }, 200);
  }

  displayResults(results) {
    const resultsContainer = this.searchResults.querySelector(".py-2");
    
    if (results.length === 0) {
      resultsContainer.innerHTML = `
        <div class="px-4 py-3 text-center text-gray-500 dark:text-gray-400">
          No pages found matching your search
        </div>`;
      this.showResults();
      return;
    }

    let html = "";
    results.forEach((page) => {
      html += `
        <a href="${page.url}" 
           class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer border-b border-gray-100 dark:border-gray-700 last:border-b-0">
          <div class="flex-shrink-0">
            <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400">
              <i class="bi ${page.icon}"></i>
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">
              ${page.name}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
              ${page.desc}
            </p>
          </div>
        </a>`;
    });

    resultsContainer.innerHTML = html;
    this.showResults();
  }

  showResults() {
    this.searchResults.classList.remove("hidden");
    this.searchResults.classList.add("block");
  }

  hideResults() {
    this.searchResults.classList.remove("block");
    this.searchResults.classList.add("hidden");
  }
}

document.addEventListener("DOMContentLoaded", () => {
  new EmployeeSearch();
});