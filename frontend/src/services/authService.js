/**
 * authService.js
 * Handles session verification, login, registration, and logout against the PHP Backend (/api/auth/).
 */

const BACKEND_URL = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000';

function extractErrorMessage(data, fallbackMessage) {
  if (!data) return fallbackMessage;
  if (data.errors && typeof data.errors === 'object') {
    const firstError = Object.values(data.errors).flat()[0];
    if (firstError) return String(firstError);
  }
  return data.message || fallbackMessage;
}

export async function checkSession() {
  try {
    const res = await fetch(`${BACKEND_URL}/api/auth/me.php`, {
      method: 'GET',
      credentials: 'include',
    });

    if (res.ok) {
      const data = await res.json().catch(() => null);
      if (data && data.status === 'success' && data.data?.user) {
        localStorage.setItem('matchupiq_user', JSON.stringify(data.data.user));
        return { isAuthenticated: true, user: data.data.user };
      }
    }

    if (res.status === 401 || !res.ok) {
      localStorage.removeItem('matchupiq_user');
      return { isAuthenticated: false, user: null };
    }
  } catch {
    localStorage.removeItem('matchupiq_user');
  }

  return { isAuthenticated: false, user: null };
}

export async function loginUser(email, password) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/auth/login.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ email, password }),
    });

    const data = await res.json().catch(() => null);

    if (res.ok && data?.status === 'success' && data.data?.user) {
      const user = data.data.user;
      localStorage.setItem('matchupiq_user', JSON.stringify(user));
      return { success: true, user };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(data, 'Credenciales inválidas.'),
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'No se pudo conectar con el servidor de autenticación.',
    };
  }
}

export async function registerUser(fullName, email, password) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/auth/register.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ full_name: fullName, email, password }),
    });

    const data = await res.json().catch(() => null);

    if (res.ok && data?.status === 'success' && data.data?.user) {
      const user = data.data.user;
      localStorage.setItem('matchupiq_user', JSON.stringify(user));
      return { success: true, user };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(data, 'No se pudo completar el registro.'),
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'No se pudo conectar con el servidor de autenticación.',
    };
  }
}

export async function logoutUser() {
  try {
    await fetch(`${BACKEND_URL}/api/auth/logout.php`, {
      method: 'POST',
      credentials: 'include',
    });
  } catch {
    // Clear local state regardless of network failure on logout
  }
  localStorage.removeItem('matchupiq_user');
  return { success: true };
}
