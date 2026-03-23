class EmployeeSearch {
  constructor() {
    this.searchInput = document.getElementById("search-input");
    this.searchButton = document.getElementById("search-button");
    this.searchResults = document.getElementById("search-results");
    this.debounceTimeout = null;
    this.isLoading = false;

    this.init();
  }

  init() {
    // Event Listeners
    this.searchInput.addEventListener("focus", () => this.handleFocus());
    this.searchInput.addEventListener("input", (e) => this.handleInput(e));
    this.searchInput.addEventListener("keydown", (e) => this.handleKeydown(e));
    this.searchButton.addEventListener("click", () => this.handleSearchClick());

    // Keyboard shortcut (Cmd/Ctrl + K)
    document.addEventListener("keydown", (e) => {
      if ((e.metaKey || e.ctrlKey) && e.key === "k") {
        e.preventDefault();
        this.searchInput.focus();
      }

      // Escape key to close results
      if (e.key === "Escape" && this.searchResults.style.display !== "none") {
        this.hideResults();
      }
    });

    // Close results when clicking outside
    document.addEventListener("click", (e) => {
      if (
        !this.searchInput.contains(e.target) &&
        !this.searchResults.contains(e.target)
      ) {
        this.hideResults();
      }
    });
  }

  handleFocus() {
    if (!this.searchInput.value.trim()) {
      this.fetchEmployees("", true); // Show recent employees on focus
    }
  }

  handleInput(e) {
    const query = e.target.value.trim();

    // Clear previous timeout
    if (this.debounceTimeout) {
      clearTimeout(this.debounceTimeout);
    }

    // Debounce search
    this.debounceTimeout = setTimeout(() => {
      if (query.length === 0) {
        this.fetchEmployees("", true); // Show recent employees
      } else if (query.length >= 2) {
        this.fetchEmployees(query, false); // Search with query
      } else {
        this.hideResults();
      }
    }, 300);
  }

  handleKeydown(e) {
    if (e.key === "Enter") {
      e.preventDefault();
      this.performSearch();
    }
  }

  handleSearchClick() {
    this.performSearch();
  }

  async fetchEmployees(query = "", showRecent = false) {
    if (this.isLoading) return;

    this.isLoading = true;
    this.showLoading();

    try {
      const params = new URLSearchParams({
        q: query,
        limit: 10,
        show_all: showRecent && !query ? "true" : "false",
      });

      const response = await fetch(
        `/Php/search-employees/search-employees.php?${params}`,
      );
      const data = await response.json();

      if (data.success) {
        this.displayResults(data.data);
      } else {
        this.showError(data.error || "Failed to fetch employees");
      }
    } catch (error) {
      console.error("Search error:", error);
      this.showError("Network error. Please try again.");
    } finally {
      this.isLoading = false;
    }
  }

  displayResults(employees) {
    const resultsContainer = this.searchResults.querySelector(".py-2");

    if (!employees || employees.length === 0) {
      resultsContainer.innerHTML = `
                <div class="px-4 py-3 text-center text-gray-500 dark:text-gray-400">
                    No employees found
                </div>
            `;
      this.showResults();
      return;
    }

    let html = "";

    employees.forEach((employee) => {
      html += `
                <a 
                    href="${employee.profile_url}" 
                    class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer border-b border-gray-100 dark:border-gray-700 last:border-b-0"
                    data-employee-id="${employee.id}"
                >
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900 flex items-center justify-center text-blue-600 dark:text-blue-300 font-medium">
                            ${employee.name.charAt(0)}
                        </div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                ${employee.name}
                            </p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300">
                                ${employee.status}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                ${employee.code}
                            </span>
                            <span class="text-xs text-gray-400">•</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                ${employee.department}
                            </span>
                            <span class="text-xs text-gray-400">•</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                ${employee.position}
                            </span>
                        </div>
                    </div>
                </a>
            `;
    });

    // Add "View All" link if there are results
    if (employees.length > 0) {
      html += `
                <div class="px-4 py-2 border-t border-gray-100 dark:border-gray-700">
                    <a 
                        href="manage-employees.html" 
                        class="block text-center text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 font-medium py-2"
                    >
                        View all employees →
                    </a>
                </div>
            `;
    }

    resultsContainer.innerHTML = html;
    this.showResults();

    // Add click handlers to results
    this.attachResultClickHandlers();
  }

  attachResultClickHandlers() {
    const resultLinks = this.searchResults.querySelectorAll(
      "a[data-employee-id]",
    );

    resultLinks.forEach((link) => {
      link.addEventListener("click", (e) => {
        // You can add additional tracking or logic here
        const employeeId = link.getAttribute("data-employee-id");
        console.log("Navigating to employee:", employeeId);
        // The href will handle the navigation
      });
    });
  }

  showResults() {
    this.searchResults.classList.remove("hidden");
    this.searchResults.classList.add("block");
  }

  hideResults() {
    this.searchResults.classList.remove("block");
    this.searchResults.classList.add("hidden");
  }

  showLoading() {
    const resultsContainer = this.searchResults.querySelector(".py-2");
    resultsContainer.innerHTML = `
            <div class="px-4 py-4 text-center">
                <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Searching...</p>
            </div>
        `;
    this.showResults();
  }

  showError(message) {
    const resultsContainer = this.searchResults.querySelector(".py-2");
    resultsContainer.innerHTML = `
            <div class="px-4 py-3 text-center text-red-600 dark:text-red-400">
                ${message}
            </div>
        `;
    this.showResults();
  }

  performSearch() {
    const query = this.searchInput.value.trim();
    if (query) {
      // Navigate to search results page or perform action
      window.location.href = `employees-directory.html?search=${encodeURIComponent(query)}`;
    }
  }
}

// Initialize the search when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new EmployeeSearch();
});
