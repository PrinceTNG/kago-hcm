// update-stats-growth.js - FIXED VERSION
document.addEventListener("DOMContentLoaded", function () {
  console.log("Dashboard loaded, fetching stats...");

  // Load stats immediately
  updateStatsWithGrowth();

  // Refresh every 5 minutes
  setInterval(updateStatsWithGrowth, 300000);
});

function updateStatsWithGrowth() {
  console.log("Fetching stats from API...");

  fetch("../Php/front-page/assets-and-employees.php")
    .then((response) => response.json())
    .then((data) => {
      console.log("API Response received:", data);

      if (data.success) {
        console.log("Employees data:", data.employees);
        console.log("Assets data:", data.assets);

        // Update employee card with growth
        updateEmployeeCard(data.employees);

        // Update asset card with growth
        updateAssetCard(data.assets);

        // Store data for offline reference
        localStorage.setItem(
          "statsWithGrowth",
          JSON.stringify({
            data: data,
            timestamp: new Date().toISOString(),
          }),
        );
      }
    })
    .catch((error) => {
      console.error("Failed to load stats:", error);

      // Try to use cached data
      const cached = localStorage.getItem("statsWithGrowth");
      if (cached) {
        const cachedData = JSON.parse(cached);
        updateEmployeeCard(cachedData.data.employees);
        updateAssetCard(cachedData.data.assets);
      }
    });
}

function updateEmployeeCard(employeeData) {
  console.log("Updating employee card with:", employeeData);

  // METHOD 1: Direct approach - find and update ALL h4 elements
  const allH4s = document.querySelectorAll("h4.text-title-sm");
  console.log("Found h4 elements:", allH4s.length);

  allH4s.forEach((h4, index) => {
    console.log(`h4[${index}]: "${h4.textContent}"`);

    // Check if this h4 contains "247" (the placeholder)
    if (h4.textContent === "247") {
      console.log(
        `Found employee count at index ${index}, updating to: ${employeeData.current}`,
      );
      h4.textContent = employeeData.current;

      // Also update the growth percentage for this card
      updateGrowthForCard(
        h4.closest(".rounded-2xl"),
        employeeData.overall_growth,
      );
    }
  });

  // METHOD 2: Alternative approach - find by label text
  const labels = document.querySelectorAll(
    "span.text-sm.text-gray-500.dark\\:text-gray-400",
  );

  console.log("Found labels:", labels.length);

  labels.forEach((label, index) => {
    console.log(`Label[${index}]: "${label.textContent}"`);

    if (label.textContent.trim() === "Active Employees") {
      console.log("Found Active Employees label!");

      // Find the closest parent card
      const card = label.closest(
        ".rounded-2xl.border.border-gray-200.bg-white",
      );
      if (card) {
        console.log("Found card for Active Employees");

        // Find the h4 inside this card
        const h4 = card.querySelector("h4.text-title-sm");
        if (h4) {
          console.log(
            `Updating employee count from "${h4.textContent}" to "${employeeData.current}"`,
          );
          h4.textContent = employeeData.current;
        }

        // Update growth percentage
        updateGrowthForCard(card, employeeData.overall_growth);
      }
    }
  });
}

function updateAssetCard(assetData) {
  console.log("Updating asset card with:", assetData);

  // First check if asset card exists
  let assetCard = findAssetCard();

  if (!assetCard) {
    console.log("Asset card not found, creating new one...");
    // Create asset card if it doesn't exist
    assetCard = createAssetCard(assetData);
  } else {
    console.log("Asset card found, updating...");
    // Update existing asset card
    updateExistingAssetCard(assetCard, assetData);
  }
}

function findAssetCard() {
  // Look for Total Assets text
  const labels = document.querySelectorAll(
    "span.text-sm.text-gray-500.dark\\:text-gray-400",
  );

  for (let label of labels) {
    if (label.textContent.trim() === "Total Assets") {
      console.log("Found Total Assets label");
      return label.closest(".rounded-2xl.border.border-gray-200.bg-white");
    }
  }

  console.log("Total Assets label not found");
  return null;
}

function createAssetCard(assetData) {
  console.log("Creating new asset card...");

  const gridContainer = document.querySelector(
    ".grid.grid-cols-1.gap-4.sm\\:grid-cols-2.md\\:gap-6",
  );

  if (!gridContainer) {
    console.error("Grid container not found!");
    return null;
  }

  // Determine growth color and arrow direction
  const growthClass =
    assetData.overall_growth >= 0
      ? "bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500"
      : "bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500";

  const arrowPath =
    assetData.overall_growth >= 0
      ? // Up arrow
        "M5.56462 1.62393C5.70193 1.47072 5.90135 1.37432 6.12329 1.37432C6.1236 1.37432 6.12391 1.37432 6.12422 1.37432C6.31631 1.37415 6.50845 1.44731 6.65505 1.59381L9.65514 4.5918C9.94814 4.88459 9.94831 5.35947 9.65552 5.65246C9.36273 5.94546 8.88785 5.94562 8.59486 5.65283L6.87329 3.93247L6.87329 10.125C6.87329 10.5392 6.53751 10.875 6.12329 10.875C5.70908 10.875 5.37329 10.5392 5.37329 10.125L5.37329 3.93578L3.65516 5.65282C3.36218 5.94562 2.8873 5.94547 2.5945 5.65248C2.3017 5.35949 2.30185 4.88462 2.59484 4.59182L5.56462 1.62393Z"
      : // Down arrow
        "M5.31462 10.3761C5.45194 10.5293 5.65136 10.6257 5.87329 10.6257C5.8736 10.6257 5.8739 10.6257 5.87421 10.6257C6.0663 10.6259 6.25845 10.5527 6.40505 10.4062L9.40514 7.4082C9.69814 7.11541 9.69831 6.64054 9.40552 6.34754C9.11273 6.05454 8.63785 6.05438 8.34486 6.34717L6.62329 8.06753L6.62329 1.875C6.62329 1.46079 6.28751 1.125 5.87329 1.125C5.45908 1.125 5.12329 1.46079 5.12329 1.875L5.12329 8.06422L3.40516 6.34719C3.11218 6.05439 2.6373 6.05454 2.3445 6.34752C2.0517 6.64051 2.05185 7.11538 2.34484 7.40818L5.31462 10.3761Z";

  const assetCardHTML = `
    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-800">
<svg
  class="fill-gray-800 dark:fill-white/90"
  width="24"
  height="24"
  viewBox="0 0 24 24"
  fill="none"
  xmlns="http://www.w3.org/2000/svg"
>
  <path
    fill-rule="evenodd"
    clip-rule="evenodd"
    d="M11.665 3.75621C11.8762 3.65064 12.1247 3.65064 12.3358 3.75621L18.7807 6.97856L12.3358 10.2009C12.1247 10.3065 11.8762 10.3065 11.665 10.2009L5.22014 6.97856L11.665 3.75621ZM4.29297 8.19203V16.0946C4.29297 16.3787 4.45347 16.6384 4.70757 16.7654L11.25 20.0366V11.6513C11.1631 11.6205 11.0777 11.5843 10.9942 11.5426L4.29297 8.19203ZM12.75 20.037L19.2933 16.7654C19.5474 16.6384 19.7079 16.3787 19.7079 16.0946V8.19202L13.0066 11.5426C12.9229 11.5844 12.8372 11.6208 12.75 11.6516V20.037ZM13.0066 2.41456C12.3732 2.09786 11.6277 2.09786 10.9942 2.41456L4.03676 5.89319C3.27449 6.27432 2.79297 7.05342 2.79297 7.90566V16.0946C2.79297 16.9469 3.27448 17.726 4.03676 18.1071L10.9942 21.5857L11.3296 20.9149L10.9942 21.5857C11.6277 21.9024 12.3732 21.9024 13.0066 21.5857L19.9641 18.1071C20.7264 17.726 21.2079 16.9469 21.2079 16.0946V7.90566C21.2079 7.05342 20.7264 6.27432 19.9641 5.89319L13.0066 2.41456Z"
    fill=""
  />
</svg>
      </div>
      <div class="mt-5 flex items-end justify-between">
        <div>
          <span class="text-sm text-gray-500 dark:text-gray-400">Total Assets</span>
          <h4 class="text-title-sm mt-2 font-bold text-gray-800 dark:text-white/90">
            ${assetData.current}
          </h4>
        </div>
        <span class="${growthClass} flex items-center gap-1 rounded-full py-0.5 pr-2.5 pl-2 text-sm font-medium">
          <svg class="fill-current" width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path fill-rule="evenodd" clip-rule="evenodd" d="${arrowPath}" fill=""/>
          </svg>
          ${Math.abs(assetData.overall_growth)}%
        </span>
      </div>
    </div>
  `;

  gridContainer.insertAdjacentHTML("beforeend", assetCardHTML);
  console.log("Asset card created with count:", assetData.current);
  return gridContainer.lastElementChild;
}

function updateExistingAssetCard(assetCard, assetData) {
  console.log("Updating existing asset card...");

  // Update count
  const h4 = assetCard.querySelector("h4.text-title-sm");
  if (h4) {
    console.log(
      `Updating asset count from "${h4.textContent}" to "${assetData.current}"`,
    );
    h4.textContent = assetData.current;
  }

  // Update growth badge
  updateGrowthForCard(assetCard, assetData.overall_growth);
}

function updateGrowthForCard(cardElement, growthPercent) {
  if (!cardElement) {
    console.log("No card element provided for growth update");
    return;
  }

  console.log(`Updating growth to ${growthPercent}% for card`);

  // Find the percentage badge in the card
  const badges = cardElement.querySelectorAll(
    "span.py-0\\.5, span.bg-success-50, span.bg-error-50, span.bg-info-50",
  );

  console.log(`Found ${badges.length} badges in card`);

  badges.forEach((badge, index) => {
    console.log(`Badge[${index}]: "${badge.textContent}"`);

    if (badge.textContent.includes("%")) {
      console.log(`Found percentage badge: "${badge.textContent}"`);

      // Update percentage number
      const percentSpan = badge.querySelector("span:last-child") || badge;
      const percentText = percentSpan.textContent || "";

      if (percentText.includes("%")) {
        console.log(`Updating percentage to ${Math.abs(growthPercent)}%`);
        percentSpan.textContent = `${Math.abs(growthPercent)}%`;
      } else {
        console.log(`Updating badge text to ${Math.abs(growthPercent)}%`);
        badge.textContent = `${Math.abs(growthPercent)}%`;
      }

      // Update color based on growth
      if (growthPercent >= 0) {
        // Positive growth - green
        console.log("Setting positive growth (green)");
        badge.className = badge.className
          .replace("bg-error-50", "bg-success-50")
          .replace("text-error-600", "text-success-600")
          .replace("dark:bg-error-500/15", "dark:bg-success-500/15")
          .replace("dark:text-error-500", "dark:text-success-500")
          .replace("bg-info-50", "bg-success-50")
          .replace("text-info-600", "text-success-600")
          .replace("dark:bg-info-500/15", "dark:bg-success-500/15")
          .replace("dark:text-info-500", "dark:text-success-500");
      } else {
        // Negative growth - red
        console.log("Setting negative growth (red)");
        badge.className = badge.className
          .replace("bg-success-50", "bg-error-50")
          .replace("text-success-600", "text-error-600")
          .replace("dark:bg-success-500/15", "dark:bg-error-500/15")
          .replace("dark:text-success-500", "dark:text-error-500")
          .replace("bg-info-50", "bg-error-50")
          .replace("text-info-600", "text-error-600")
          .replace("dark:bg-info-500/15", "dark:bg-error-500/15")
          .replace("dark:text-info-500", "dark:text-error-500");
      }

      // Update arrow icon direction
      updateArrowIcon(badge, growthPercent);
    }
  });
}

function updateArrowIcon(badge, growthPercent) {
  const svg = badge.querySelector("svg");
  if (!svg) {
    console.log("No SVG found in badge");
    return;
  }

  const path = svg.querySelector("path");
  if (!path) {
    console.log("No path found in SVG");
    return;
  }

  // Up arrow path (positive growth)
  const upArrowPath =
    "M5.56462 1.62393C5.70193 1.47072 5.90135 1.37432 6.12329 1.37432C6.1236 1.37432 6.12391 1.37432 6.12422 1.37432C6.31631 1.37415 6.50845 1.44731 6.65505 1.59381L9.65514 4.5918C9.94814 4.88459 9.94831 5.35947 9.65552 5.65246C9.36273 5.94546 8.88785 5.94562 8.59486 5.65283L6.87329 3.93247L6.87329 10.125C6.87329 10.5392 6.53751 10.875 6.12329 10.875C5.70908 10.875 5.37329 10.5392 5.37329 10.125L5.37329 3.93578L3.65516 5.65282C3.36218 5.94562 2.8873 5.94547 2.5945 5.65248C2.3017 5.35949 2.30185 4.88462 2.59484 4.59182L5.56462 1.62393Z";

  // Down arrow path (negative growth)
  const downArrowPath =
    "M5.31462 10.3761C5.45194 10.5293 5.65136 10.6257 5.87329 10.6257C5.8736 10.6257 5.8739 10.6257 5.87421 10.6257C6.0663 10.6259 6.25845 10.5527 6.40505 10.4062L9.40514 7.4082C9.69814 7.11541 9.69831 6.64054 9.40552 6.34754C9.11273 6.05454 8.63785 6.05438 8.34486 6.34717L6.62329 8.06753L6.62329 1.875C6.62329 1.46079 6.28751 1.125 5.87329 1.125C5.45908 1.125 5.12329 1.46079 5.12329 1.875L5.12329 8.06422L3.40516 6.34719C3.11218 6.05439 2.6373 6.05454 2.3445 6.34752C2.0517 6.64051 2.05185 7.11538 2.34484 7.40818L5.31462 10.3761Z";

  // Set the appropriate arrow
  console.log(
    `Setting arrow for ${growthPercent >= 0 ? "positive" : "negative"} growth`,
  );
  path.setAttribute("d", growthPercent >= 0 ? upArrowPath : downArrowPath);
}

// Make function available globally
window.updateStatsWithGrowth = updateStatsWithGrowth;

// Simple test function to check DOM
window.testDOM = function () {
  console.log("=== TESTING DOM ===");

  // Check if we can find elements
  const h4s = document.querySelectorAll("h4");
  console.log(`Found ${h4s.length} h4 elements`);

  h4s.forEach((h4, i) => {
    console.log(`h4[${i}]: "${h4.textContent}"`);
  });

  const cards = document.querySelectorAll(
    ".rounded-2xl.border.border-gray-200.bg-white",
  );
  console.log(`Found ${cards.length} cards`);
};
