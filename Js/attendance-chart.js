// attendance-chart.js - Load and display attendance data
document.addEventListener("DOMContentLoaded", function () {
  // Initialize attendance chart
  initializeAttendanceChart();

  // Refresh every 5 minutes
  setInterval(loadAttendanceData, 300000);
});

function initializeAttendanceChart() {
  // Check if ApexCharts is available
  if (typeof ApexCharts === "undefined") {
    console.error(
      "ApexCharts is not loaded. Make sure to include ApexCharts library.",
    );
    return;
  }

  // Create chart container if it doesn't exist
  const chartContainer = document.getElementById("chartOne");
  if (!chartContainer) {
    console.error("Chart container #chartOne not found");
    return;
  }

  // Load attendance data
  loadAttendanceData();
}

function loadAttendanceData() {
  fetch("../Php/front-page/attendance-stats.php")
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        console.log("Attendance data loaded:", data);
        renderAttendanceChart(data.data);
        updateAttendanceSummary(data.data);
      } else {
        console.error("Failed to load attendance data:", data.message);
        showErrorMessage("Failed to load attendance data");
      }
    })
    .catch((error) => {
      console.error("Error loading attendance data:", error);
      showErrorMessage("Network error loading attendance data");
    });
}

function renderAttendanceChart(attendanceData) {
  const chartContainer = document.getElementById("chartOne");
  if (!chartContainer) return;

  // Prepare data for chart
  const days = attendanceData.daily_attendance.map((day) => day.day);
  const presentData = attendanceData.daily_attendance.map((day) => day.present);
  const absentData = attendanceData.daily_attendance.map((day) => day.absent);
  const lateData = attendanceData.daily_attendance.map((day) => day.late);
  const leaveData = attendanceData.daily_attendance.map((day) => day.leave);

  // Calculate total for each day (for percentage calculations)
  const totalPerDay = attendanceData.daily_attendance.map((day) => day.total);

  // Calculate percentages
  const presentPercent = attendanceData.daily_attendance.map((day, index) => {
    return totalPerDay[index] > 0
      ? ((day.present / totalPerDay[index]) * 100).toFixed(1)
      : 0;
  });

  const attendanceRatePercent = parseFloat(
    attendanceData.attendance_rate,
  ).toFixed(1);

  // Chart options
  const options = {
    series: [
      {
        name: "Present",
        data: presentData,
        color: "#10B981", // Green
      },
      {
        name: "Late",
        data: lateData,
        color: "#F59E0B", // Yellow/Orange
      },
      {
        name: "On Leave",
        data: leaveData,
        color: "#8B5CF6", // Purple
      },
      {
        name: "Absent",
        data: absentData,
        color: "#EF4444", // Red
      },
    ],
    chart: {
      type: "bar",
      height: 350,
      stacked: true,
      toolbar: {
        show: false,
      },
      zoom: {
        enabled: false,
      },
    },
    plotOptions: {
      bar: {
        horizontal: false,
        columnWidth: "55%",
        borderRadius: 5,
        borderRadiusApplication: "end",
        dataLabels: {
          position: "top",
        },
      },
    },
    dataLabels: {
      enabled: true,
      formatter: function (val) {
        return val > 0 ? val : "";
      },
      offsetY: -20,
      style: {
        fontSize: "12px",
        colors: ["#6B7280"],
      },
    },
    xaxis: {
      categories: days,
      labels: {
        style: {
          colors: "#6B7280",
          fontSize: "12px",
        },
      },
      axisBorder: {
        show: false,
      },
      axisTicks: {
        show: false,
      },
    },
    yaxis: {
      title: {
        text: "Number of Employees",
        style: {
          fontSize: "12px",
          color: "#6B7280",
        },
      },
      labels: {
        style: {
          colors: "#6B7280",
          fontSize: "12px",
        },
      },
      max: function (max) {
        return Math.ceil(max * 1.1); // Add 10% padding
      },
    },
    grid: {
      borderColor: "#E5E7EB",
      strokeDashArray: 4,
      xaxis: {
        lines: {
          show: false,
        },
      },
      yaxis: {
        lines: {
          show: true,
        },
      },
    },
    legend: {
      position: "top",
      horizontalAlign: "right",
      fontSize: "12px",
      itemMargin: {
        horizontal: 10,
        vertical: 5,
      },
      markers: {
        width: 12,
        height: 12,
        radius: 6,
      },
    },
    fill: {
      opacity: 1,
    },
    tooltip: {
      y: {
        formatter: function (val, { seriesIndex, dataPointIndex, w }) {
          const dayData = attendanceData.daily_attendance[dataPointIndex];
          const total = dayData.total;
          const percentage = total > 0 ? ((val / total) * 100).toFixed(1) : 0;

          const statusNames = ["Present", "Late", "On Leave", "Absent"];
          return `${statusNames[seriesIndex]}: ${val} (${percentage}%)`;
        },
      },
    },
    responsive: [
      {
        breakpoint: 640,
        options: {
          legend: {
            position: "bottom",
            horizontalAlign: "center",
          },
          dataLabels: {
            enabled: false,
          },
        },
      },
    ],
  };

  // Destroy existing chart if it exists
  if (window.attendanceChart) {
    window.attendanceChart.destroy();
  }

  // Create new chart
  window.attendanceChart = new ApexCharts(chartContainer, options);
  window.attendanceChart.render();

  // Update chart title with attendance rate
  updateChartTitle(attendanceRatePercent);
}

function updateChartTitle(attendanceRate) {
  const chartTitle = document.querySelector(
    "#chartOne + .flex.items-center.justify-between h3",
  );
  if (chartTitle) {
    chartTitle.innerHTML = `Employee Attendance (${attendanceRate}% Rate)`;
  }
}

function updateAttendanceSummary(attendanceData) {
  const today = attendanceData.today_summary;
  const totalEmployees = attendanceData.total_employees;

  // Update summary cards if they exist
  updateSummaryCard("present", today.present, totalEmployees);
  updateSummaryCard("absent", today.absent, totalEmployees);
  updateSummaryCard("late", today.late, totalEmployees);
  updateSummaryCard("on_leave", today.on_leave, totalEmployees);

  // Update late arrivals list
  updateLateArrivals(attendanceData.late_arrivals);

  // Store for offline reference
  localStorage.setItem(
    "attendanceData",
    JSON.stringify({
      data: attendanceData,
      timestamp: new Date().toISOString(),
    }),
  );
}

function updateSummaryCard(type, count, total) {
  const cardSelectors = {
    present: '[data-attendance="present"]',
    absent: '[data-attendance="absent"]',
    late: '[data-attendance="late"]',
    on_leave: '[data-attendance="on_leave"]',
  };

  const selector = cardSelectors[type];
  if (!selector) return;

  const cards = document.querySelectorAll(selector);
  cards.forEach((card) => {
    // Update count
    const countElement = card.querySelector("h4.text-title-sm");
    if (countElement) {
      countElement.textContent = count;
    }

    // Update percentage if needed
    const percentageElement = card.querySelector(
      "span.bg-success-50, span.bg-error-50",
    );
    if (percentageElement && total > 0) {
      const percentage = ((count / total) * 100).toFixed(1);
      percentageElement.innerHTML = percentageElement.innerHTML.replace(
        /\d+\.?\d*%/,
        `${percentage}%`,
      );

      // Update color based on type
      if (type === "present" && percentage >= 90) {
        percentageElement.className = percentageElement.className
          .replace("bg-error-50", "bg-success-50")
          .replace("text-error-600", "text-success-600");
      } else if (type === "absent" && percentage > 10) {
        percentageElement.className = percentageElement.className
          .replace("bg-success-50", "bg-error-50")
          .replace("text-success-600", "text-error-600");
      }
    }
  });
}

function updateLateArrivals(lateArrivals) {
  const lateListContainer = document.getElementById("late-arrivals-list");
  if (!lateListContainer) return;

  if (lateArrivals.length === 0) {
    lateListContainer.innerHTML = `
            <div class="text-center py-4">
                <p class="text-gray-500 text-sm">No late arrivals today</p>
            </div>
        `;
    return;
  }

  let html = "";
  lateArrivals.forEach((employee, index) => {
    const clockInTime = employee.clock_in
      ? formatTime(employee.clock_in)
      : "Not clocked in";
    html += `
            <div class="flex items-center justify-between py-2 ${index < lateArrivals.length - 1 ? "border-b border-gray-100 dark:border-gray-800" : ""}">
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center mr-3">
                        <span class="text-xs font-semibold text-blue-600 dark:text-blue-400">
                            ${employee.full_name.charAt(0)}
                        </span>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-800 dark:text-white">
                            ${employee.full_name}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            ${employee.employee_code}
                        </p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-sm font-medium text-yellow-600 dark:text-yellow-400">
                        ${clockInTime}
                    </p>
                    ${
                      employee.late_reason
                        ? `<p class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-[100px]" title="${employee.late_reason}">
                            ${employee.late_reason.substring(0, 30)}${employee.late_reason.length > 30 ? "..." : ""}
                        </p>`
                        : '<p class="text-xs text-gray-400">No reason given</p>'
                    }
                </div>
            </div>
        `;
  });

  lateListContainer.innerHTML = html;
}

function formatTime(timeString) {
  if (!timeString) return "--:--";

  const time = new Date(`2000-01-01T${timeString}`);
  return time.toLocaleTimeString("en-US", {
    hour: "2-digit",
    minute: "2-digit",
    hour12: true,
  });
}

function showErrorMessage(message) {
  // Check if error message already exists
  let errorDiv = document.getElementById("attendance-error");

  if (!errorDiv) {
    errorDiv = document.createElement("div");
    errorDiv.id = "attendance-error";
    errorDiv.className =
      "fixed top-4 right-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg shadow-lg z-50 animate-fade-in";
    document.body.appendChild(errorDiv);
  }

  errorDiv.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-red-700 hover:text-red-900">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;

  // Auto-remove after 5 seconds
  setTimeout(() => {
    if (errorDiv.parentNode) {
      errorDiv.remove();
    }
  }, 5000);
}

// Make functions available globally
window.loadAttendanceData = loadAttendanceData;
window.refreshAttendanceChart = loadAttendanceData;

// Add CSS for animations
if (!document.querySelector("style#attendance-animations")) {
  const style = document.createElement("style");
  style.id = "attendance-animations";
  style.textContent = `
        @keyframes fade-in {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fade-in 0.3s ease-out;
        }
    `;
  document.head.appendChild(style);
}
