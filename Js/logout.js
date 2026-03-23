// logout.js - Shared logout function for all pages
// Works from any folder depth by finding the base URL dynamically

function getBaseUrl() {
  var path = window.location.pathname;
  var build12Index = path.indexOf('/build12/');
  if (build12Index !== -1) {
    return path.substring(0, build12Index + '/build12/'.length);
  }
  return '/build12/';
}

function logoutUser() {
  if (confirm("Are you sure you want to sign out?")) {
    var baseUrl = getBaseUrl();

    // Call logout API to kill PHP session
    fetch(baseUrl + "Php/logout.php", {
      method: "GET",
      credentials: "include",
    })
      .then(function() {
        // Clear all storage (user-store.js redirects user keys to sessionStorage)
        localStorage.clear();
        sessionStorage.clear();
        window.location.href = baseUrl + "index.html";
      })
      .catch(function() {
        localStorage.clear();
        sessionStorage.clear();
        window.location.href = baseUrl + "index.html";
      });
  }
}

function quickLogout() {
  var baseUrl = getBaseUrl();
  fetch(baseUrl + "Php/logout.php", { credentials: "include" })
    .then(function() {
      localStorage.clear();
      sessionStorage.clear();
      window.location.href = baseUrl + "index.html";
    })
    .catch(function() {
      localStorage.clear();
      sessionStorage.clear();
      window.location.href = baseUrl + "index.html";
    });
}

// Make functions available globally
window.logoutUser = logoutUser;
window.quickLogout = quickLogout;
