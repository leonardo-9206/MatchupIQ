/**
 * adminService.js
 * Service for administrative operations: live odds synchronization, ESPN data ingestion, and DB stats.
 */

const BACKEND_URL = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000';

/**
 * Triggers on-demand synchronization with The Odds API.
 * Target route: POST /api/admin/odds/refresh.php
 *
 * @param {string} sport - default 'americanfootball_nfl'
 * @returns {Promise<{success: boolean, message: string, data?: object, status?: number}>}
 */
export async function refreshAdminOdds(sport = 'americanfootball_nfl') {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/odds/refresh.php`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      credentials: 'include',
      body: JSON.stringify({ sport }),
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success)) {
      return {
        success: true,
        message: json.message || 'Cuotas sincronizadas exitosamente.',
        data: json.data,
      };
    }

    return {
      success: false,
      message: json?.message || 'Error al sincronizar cuotas con The Odds API.',
      status: res.status,
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'No se pudo conectar con el servidor para sincronizar The Odds API.',
    };
  }
}

/**
 * Triggers live ingestion of recent 5-game athlete logs from ESPN API.
 * Target route: POST /api/admin/espn/sync.php
 *
 * @returns {Promise<{success: boolean, message: string, data?: object, status?: number}>}
 */
export async function syncAdminEspn() {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/espn/sync.php`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      credentials: 'include',
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success)) {
      return {
        success: true,
        message: json.message || 'Registros de ESPN sincronizados exitosamente.',
        data: json.data,
      };
    }

    return {
      success: false,
      message: json?.message || 'Error al sincronizar datos desde ESPN.',
      status: res.status,
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'No se pudo conectar con el servidor para sincronizar ESPN.',
    };
  }
}

/**
 * Retrieves database health metrics and system statistics for the Admin Panel.
 * Target route: GET /api/admin/stats.php
 *
 * @returns {Promise<{success: boolean, data?: object, message?: string, status?: number}>}
 */
export async function getAdminStats() {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/stats.php`, {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
      },
      credentials: 'include',
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success)) {
      return {
        success: true,
        data: json.data,
      };
    }

    return {
      success: false,
      message: json?.message || 'Error al obtener estadísticas del sistema.',
      status: res.status,
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'No se pudo conectar con el servidor para obtener las estadísticas de base de datos.',
    };
  }
}
