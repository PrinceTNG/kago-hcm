// user-store.js - Per-tab user session isolation
// Solves: logging in as admin in one tab and employee in another tab clashing
//
// HOW IT WORKS:
// - User-related keys are stored in sessionStorage (per-tab)
// - Non-user keys stay in localStorage (shared across tabs)
// - We create a wrapper object that intercepts localStorage calls
//
// MUST be loaded BEFORE any other scripts that read/write user data.

(function() {
  'use strict';

  // Keys that should be per-tab (sessionStorage) instead of shared (localStorage)
  const USER_KEYS = [
    'user_name', 'user_email', 'user_type', 'user_id', 'user_role',
    'login_time', 'employee_id_number', 'employee_code', 'position',
    'department', 'employee_id', 'employee_date_of_birth', 'employee_dept',
    'auth_token', 'user_token', 'lastClockIn'
  ];

  function isUserKey(key) {
    return USER_KEYS.indexOf(key) !== -1;
  }

  // Save original methods
  var originalLocalStorage = window.localStorage;
  var originalGetItem = originalLocalStorage.getItem.bind(originalLocalStorage);
  var originalSetItem = originalLocalStorage.setItem.bind(originalLocalStorage);
  var originalRemoveItem = originalLocalStorage.removeItem.bind(originalLocalStorage);
  var originalClear = originalLocalStorage.clear.bind(originalLocalStorage);
  
  var originalSessionStorage = window.sessionStorage;
  var sessionGetItem = originalSessionStorage.getItem.bind(originalSessionStorage);
  var sessionSetItem = originalSessionStorage.setItem.bind(originalSessionStorage);
  var sessionRemoveItem = originalSessionStorage.removeItem.bind(originalSessionStorage);

  // Create wrapper object
  var localStorageWrapper = {
    getItem: function(key) {
      if (isUserKey(key)) {
        return sessionGetItem(key);
      }
      return originalGetItem(key);
    },
    
    setItem: function(key, value) {
      if (isUserKey(key)) {
        sessionSetItem(key, value);
      } else {
        originalSetItem(key, value);
      }
    },
    
    removeItem: function(key) {
      if (isUserKey(key)) {
        sessionRemoveItem(key);
      } else {
        originalRemoveItem(key);
      }
    },
    
    clear: function() {
      // Clear user keys from sessionStorage
      for (var i = 0; i < USER_KEYS.length; i++) {
        sessionRemoveItem(USER_KEYS[i]);
      }
      // Clear actual localStorage
      originalClear();
    },
    
    key: function(index) {
      return originalLocalStorage.key(index);
    },
    
    get length() {
      return originalLocalStorage.length;
    }
  };

  // Try to replace localStorage with our wrapper
  try {
    // Method 1: Try to redefine the property
    Object.defineProperty(window, 'localStorage', {
      get: function() {
        return localStorageWrapper;
      },
      configurable: true
    });
  } catch (e) {
    console.warn('Could not redefine localStorage, trying alternative method');
    
    // Method 2: Replace the global reference
    window.localStorage = localStorageWrapper;
  }

  // Migration: Move any existing user data from localStorage to sessionStorage
  (function migrateOldData() {
    for (var i = 0; i < USER_KEYS.length; i++) {
      var key = USER_KEYS[i];
      var oldValue = originalGetItem(key);
      if (oldValue && !sessionGetItem(key)) {
        sessionSetItem(key, oldValue);
      }
      // Clean old data from real localStorage
      if (oldValue) {
        originalRemoveItem(key);
      }
    }
  })();

  console.log('user-store.js loaded - user keys will use sessionStorage (per-tab)');
})();
