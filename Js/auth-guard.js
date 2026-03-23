// auth-guard.js - Shared authentication guard and personalization
// Include this script on all protected pages (AFTER user-store.js)

(function() {
  'use strict';

  // Find the base URL (app root - works for /build12/ or site root)
  function getBaseUrl() {
    const path = window.location.pathname;
    const build12Index = path.indexOf('/build12/');
    if (build12Index !== -1) {
      return path.substring(0, build12Index + '/build12/'.length);
    }
    return '/';
  }

  // Read user data - uses localStorage.getItem which is intercepted by user-store.js
  // to read from sessionStorage (per-tab)
  function readUser(key) {
    return localStorage.getItem(key) || '';
  }

  // Determine if current page is employer or employee area
  function getPageType() {
    const path = window.location.pathname.toLowerCase();
    if (path.indexOf('/employer/') !== -1) {
      return 'employer';
    }
    if (path.indexOf('/employee/') !== -1) {
      return 'employee';
    }
    return 'unknown';
  }

  // Check if user is authenticated and has correct access
  function checkAuth() {
    const userName = readUser('user_name');
    const userType = readUser('user_type');
    const pageType = getPageType();
    
    console.log('Auth check - User:', userName, 'Type:', userType, 'Page:', pageType);
    
    if (!userName || !userType) {
      // Not logged in - redirect to login
      console.log('Not logged in, redirecting to login page');
      window.location.href = getBaseUrl() + 'index.html';
      return false;
    }
    
    // Access control: check if user type matches page type (employer area allows 'admin' or 'employer')
    if (pageType === 'employer' && userType !== 'admin' && userType !== 'employer') {
      console.log('Employee trying to access admin page - ACCESS DENIED');
      alert('Access Denied: This area is for administrators only.');
      window.location.href = getBaseUrl() + 'employee/dashboard/dashboard.html';
      return false;
    }
    
    if (pageType === 'employee' && userType !== 'employee') {
      console.log('Admin trying to access employee page - ACCESS DENIED');
      alert('Access Denied: This area is for employees only.');
      window.location.href = getBaseUrl() + 'employer/dashboard/dashboard.html';
      return false;
    }
    
    console.log('Access granted');
    return true;
  }

  // Get user display info
  function getUserInfo() {
    return {
      name: readUser('user_name'),
      email: readUser('user_email'),
      type: readUser('user_type'),
      role: readUser('user_role'),
      userId: readUser('user_id'),
      position: readUser('position'),
      department: readUser('department'),
      employeeCode: readUser('employee_code'),
      idNumber: readUser('employee_id_number')
    };
  }

  // Get user initials from name
  function getUserInitials(name) {
    if (!name) return '?';
    return name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
  }

  // Get display role text
  function getUserRoleDisplay() {
    const userType = readUser('user_type');
    const userRole = readUser('user_role');
    const position = readUser('position');
    
    if (userType === 'admin') {
      if (userRole === 'super_admin') return 'Super Administrator';
      if (userRole === 'hr_admin') return 'HR Administrator';
      return userRole ? userRole.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) : 'Administrator';
    }
    return position || 'Employee';
  }

  // Expose globally
  window.AuthGuard = {
    getBaseUrl: getBaseUrl,
    checkAuth: checkAuth,
    getUserInfo: getUserInfo,
    getUserInitials: getUserInitials,
    getUserRoleDisplay: getUserRoleDisplay,
    getPageType: getPageType
  };

  // Auto-check auth on DOMContentLoaded
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', checkAuth);
  } else {
    checkAuth();
  }
})();
