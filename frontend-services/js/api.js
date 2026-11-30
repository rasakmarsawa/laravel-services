// API utility with automatic token refresh
const API_BASE = 'http://localhost:8000/api';

/**
 * Simple API request - no auto-refresh
 * Use on public pages (login, register, forgot-password, reset-password)
 * just to check if user is already authenticated
 */
async function simpleApiRequest(url, options = {}) {
  const defaultOptions = {
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    },
    credentials: 'include',
    ...options,
  };

  return fetch(`${API_BASE}${url}`, defaultOptions);
}

/**
 * API request with auto token refresh
 * Use on protected pages (home, dashboard, profile, etc.)
 */
async function apiRequest(url, options = {}) {
  const defaultOptions = {
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    },
    credentials: 'include',
    ...options,
  };

  let response = await fetch(`${API_BASE}${url}`, defaultOptions);

  // If 401, try to refresh token
  if (response.status === 401) {
    const refreshed = await refreshToken();
    if (refreshed) {
      // Retry original request
      response = await fetch(`${API_BASE}${url}`, defaultOptions);
    } else {
      // Refresh failed, redirect to login (unless already on login page)
      window.location.href = 'login.html';
      return null;
    }
  }

  return response;
}

async function refreshToken() {
  try {
    const response = await fetch(`${API_BASE}/refresh`, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
      },
      credentials: 'include',
    });
    return response.ok;
  } catch (error) {
    console.error('Token refresh failed:', error);
    return false;
  }
}

// Export for use in other scripts
window.simpleApiRequest = simpleApiRequest;
window.apiRequest = apiRequest;