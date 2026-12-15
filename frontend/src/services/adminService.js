/** Client for administrative odds sync, ESPN ingestion, and database telemetry. */

const BACKEND_URL = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000';

/** Triggers on-demand live odds synchronization for the given sport key. */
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
      message: json?.message || 'Error al sincronizar las cuotas en vivo.',
      status: res.status,
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'No se pudo conectar con el servidor para sincronizar las cuotas.',
    };
  }
}

/** Triggers ingestion of recent athlete game logs from ESPN. */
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

/** Retrieves database health telemetry and catalog counts for the Admin Panel. */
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
