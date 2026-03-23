// Add this JavaScript to your page to handle logout
function logoutUser() {
  fetch("login.php?action=logout")
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        // Clear localStorage
        localStorage.removeItem("user_email");
        localStorage.removeItem("user_name");
        localStorage.removeItem("user_type");
        localStorage.removeItem("login_time");
        localStorage.removeItem("session_duration");

        // Redirect to login page
        window.location.href = "index.html";
      } else {
        console.error("Logout failed:", data.message);
      }
    })
    .catch((error) => {
      console.error("Logout error:", error);
      // Still clear localStorage and redirect even if fetch fails
      localStorage.clear();
      window.location.href = "index.html";
    });
}

// Function to update user info dynamically
function updateUserInfo() {
  const userName = localStorage.getItem("user_name");
  const userEmail = localStorage.getItem("user_email");
  const userType = localStorage.getItem("user_type");

  if (userName) {
    // Update any elements with data-user-name attribute
    document.querySelectorAll("[data-user-name]").forEach((el) => {
      el.textContent = userName;
    });
  }

  if (userEmail) {
    document.querySelectorAll("[data-user-email]").forEach((el) => {
      el.textContent = userEmail;
    });
  }

  if (userType) {
    document.querySelectorAll("[data-user-role]").forEach((el) => {
      el.textContent =
        userType === "admin" ? "System Administrator" : "Employee";
    });
  }
}

// Call this on page load
document.addEventListener("DOMContentLoaded", function () {
  updateUserInfo();

  // Also update every 30 seconds to catch any changes
  setInterval(updateUserInfo, 30000);
});
