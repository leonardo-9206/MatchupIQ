/**
 * trackerService.js
 * Asynchronous CRUD client for Bet Tracker (/api/tracker/).
 * Follows schema: bet_id, user_id, prop_id, taken_odds, stake_amount, status ('pending'|'won'|'lost'|'void'), notes, created_at.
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

/**
 * Fetch all bets and server-computed metrics for the authenticated user.
 */
export async function getBets() {
  try {
    const res = await fetch(`${BACKEND_URL}/api/tracker/index.php`, {
      method: 'GET',
      credentials: 'include',
    });

    const json = await res.json().catch(() => null);

    if (res.ok && json?.status === 'success' && Array.isArray(json.data?.bets)) {
      return {
        success: true,
        source: 'backend',
        bets: json.data.bets,
        metrics: json.data.metrics || null,
      };
    }

    return {
      success: false,
      source: 'backend',
      bets: [],
      metrics: null,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo cargar el historial de apuestas.'),
    };
  } catch {
    return {
      success: false,
      source: 'error',
      bets: [],
      metrics: null,
      status: 0,
      message: 'Error de conexión al consultar el Bet Tracker.',
    };
  }
}

/**
 * Create a new bet for the authenticated user.
 */
export async function createBet(betData) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/tracker/create.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify(betData),
    });

    const json = await res.json().catch(() => null);

    if (res.ok && json?.status === 'success') {
      return { success: true, bet: json.data?.bet };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo registrar la apuesta.'),
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al registrar la apuesta.',
    };
  }
}

/**
 * Update an existing bet's status and notes.
 */
export async function updateBet(betId, updates) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/tracker/update.php`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ bet_id: betId, ...updates }),
    });

    const json = await res.json().catch(() => null);

    if (res.ok && json?.status === 'success') {
      return { success: true, bet: json.data?.bet };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo actualizar la apuesta.'),
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al actualizar la apuesta.',
    };
  }
}

/**
 * Delete a bet belonging to the authenticated user.
 */
export async function deleteBet(betId) {
  try {
    const res = await fetch(`${BACKEND_URL}/api/tracker/delete.php?bet_id=${encodeURIComponent(betId)}`, {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ bet_id: betId }),
    });

    const json = await res.json().catch(() => null);

    if (res.ok && (!json || json.status === 'success')) {
      return { success: true };
    }

    return {
      success: false,
      status: res.status,
      message: extractErrorMessage(json, 'No se pudo eliminar la apuesta.'),
    };
  } catch {
    return {
      success: false,
      status: 0,
      message: 'Error de conexión al eliminar la apuesta.',
    };
  }
}

/**
 * Calculate summary metrics for Bet Tracker aligned with BetTracker::getUserPerformanceMetrics() in PHP.
 * Consumes backend metrics directly when available; otherwise excludes pending bets from ROI totalStaked.
 */
export function calculateTrackerMetrics(bets = [], backendMetrics = null) {
  if (backendMetrics && typeof backendMetrics === 'object') {
    const netProfit = Number(backendMetrics.net_profit ?? 0);
    return {
      totalBets: Number(backendMetrics.total_bets ?? bets.length),
      wonCount: Number(backendMetrics.won_bets ?? 0),
      lostCount: Number(backendMetrics.lost_bets ?? 0),
      pendingCount: Number(backendMetrics.pending_bets ?? 0),
      voidCount: Number(backendMetrics.void_bets ?? 0),
      winRate: Number(backendMetrics.win_rate ?? 0).toFixed(1),
      totalStaked: Number(backendMetrics.total_staked ?? 0).toFixed(2),
      totalProfit: netProfit.toFixed(2),
      roi: Number(backendMetrics.roi_percentage ?? 0).toFixed(1),
      isProfitable: netProfit >= 0,
    };
  }

  let settledStaked = 0;
  let totalReturned = 0;
  let wonCount = 0;
  let lostCount = 0;
  let pendingCount = 0;
  let voidCount = 0;

  for (const bet of bets) {
    const stake = Number(bet.stake_amount) || 0;
    const odds = Number(bet.taken_odds) || 0;

    if (bet.status === 'won') {
      wonCount++;
      settledStaked += stake;
      totalReturned += stake * odds;
    } else if (bet.status === 'lost') {
      lostCount++;
      settledStaked += stake;
    } else if (bet.status === 'pending') {
      pendingCount++;
    } else if (bet.status === 'void') {
      voidCount++;
      settledStaked += stake;
      totalReturned += stake;
    }
  }

  const finishedCount = wonCount + lostCount;
  const totalProfit = totalReturned - settledStaked;
  const winRate = finishedCount > 0 ? (wonCount / finishedCount) * 100 : 0;
  const roi = settledStaked > 0 ? (totalProfit / settledStaked) * 100 : 0;

  return {
    totalBets: bets.length,
    wonCount,
    lostCount,
    pendingCount,
    voidCount,
    winRate: winRate.toFixed(1),
    totalStaked: settledStaked.toFixed(2),
    totalProfit: totalProfit.toFixed(2),
    roi: roi.toFixed(1),
    isProfitable: totalProfit >= 0,
  };
}
