/**
 * catalogService.js
 * Asynchronous service for managing Teams and Players catalogs (/api/admin/teams/ and /api/admin/players/).
 * Propagates real HTTP errors (401, 403, 409 Conflict, 422 Validation) without localStorage fallbacks.
 */

const BACKEND_URL = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000';

function extractErrorMessage(json, fallbackMessage) {
  if (!json) return fallbackMessage;
  if (json.errors && typeof json.errors === 'object') {
    const firstError = Object.values(json.errors).flat()[0];
    if (firstError) return String(firstError);
  }
  return json.message || fallbackMessage;
}

// ----------------- TEAMS CRUD -----------------

export async function getTeams() {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/teams/index.php`, {
      method: 'GET',
      credentials: 'include',
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success) && Array.isArray(json.data?.teams)) {
      return { success: true, source: 'backend', teams: json.data.teams };
    }

    return {
      success: false,
      source: 'backend',
      teams: [],
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo cargar el catálogo de equipos.'),
    };
  } catch {
    return {
      success: false,
      source: 'error',
      teams: [],
      status: 0,
      message: 'Error de conexión al consultar el catálogo de equipos.',
    };
  }
}

export async function createTeam(teamData) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/teams/create.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify(teamData),
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success)) {
      return { success: true, team: json.data?.team };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo crear el equipo.'),
      errors: json?.errors || null,
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al crear el equipo.',
    };
  }
}

export async function updateTeam(teamId, updates) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/teams/update.php`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ team_id: teamId, ...updates }),
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success)) {
      return { success: true, team: json.data?.team };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo actualizar el equipo.'),
      errors: json?.errors || null,
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al actualizar el equipo.',
    };
  }
}

export async function deleteTeam(teamId) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/teams/delete.php?id=${encodeURIComponent(teamId)}`, {
      method: 'DELETE',
      credentials: 'include',
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (!json || json.status === 'success' || json.success)) {
      return { success: true };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo eliminar el equipo.'),
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al eliminar el equipo.',
    };
  }
}

// ----------------- PLAYERS CRUD -----------------

export async function getPlayers() {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/players/index.php`, {
      method: 'GET',
      credentials: 'include',
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success) && Array.isArray(json.data?.players)) {
      return { success: true, source: 'backend', players: json.data.players };
    }

    return {
      success: false,
      source: 'backend',
      players: [],
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo cargar el catálogo de jugadores.'),
    };
  } catch {
    return {
      success: false,
      source: 'error',
      players: [],
      status: 0,
      message: 'Error de conexión al consultar el catálogo de jugadores.',
    };
  }
}

export async function createPlayer(playerData) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/players/create.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify(playerData),
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success)) {
      return { success: true, player: json.data?.player };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo crear el jugador.'),
      errors: json?.errors || null,
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al crear el jugador.',
    };
  }
}

export async function updatePlayer(playerId, updates) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/players/update.php`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ player_id: playerId, ...updates }),
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (json?.status === 'success' || json?.success)) {
      return { success: true, player: json.data?.player };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo actualizar el jugador.'),
      errors: json?.errors || null,
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al actualizar el jugador.',
    };
  }
}

export async function deletePlayer(playerId) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/admin/players/delete.php?id=${encodeURIComponent(playerId)}`, {
      method: 'DELETE',
      credentials: 'include',
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (!json || json.status === 'success' || json.success)) {
      return { success: true };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo eliminar el jugador.'),
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al eliminar el jugador.',
    };
  }
}
