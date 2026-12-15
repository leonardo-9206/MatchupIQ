import { mockHeatmaps } from '../mocks/heatmapMock.js';
import { mockCoverage } from '../mocks/coverageMock.js';
import { mockRouteTrees } from '../mocks/routeTreeMock.js';

const BACKEND_URL = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000';
const TIMEOUT_MS = 40000;

/**
 * Shared GET helper for tactical endpoints.
 * Distinguishes reachable empty responses (e.g. 404) from offline/5xx failures.
 */
async function fetchTactics(endpoint, playerId, listKey) {
  const url = `${BACKEND_URL}/api/tactics/${endpoint}?player_id=${encodeURIComponent(playerId)}`;

  try {
    // AbortController lets us cancel fetch() if the PHP server takes too long to answer
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), TIMEOUT_MS);

    const res = await fetch(url, { signal: controller.signal });
    clearTimeout(timeoutId);

    if (res.status >= 500) {
      return { reachable: false, data: null };
    }
    if (res.ok) {
      const json = await res.json();
      if (json?.status === 'success' && Array.isArray(json.data?.[listKey]) && json.data[listKey].length > 0) {
        return { reachable: true, data: json.data };
      }
    }
    return { reachable: true, data: null };
  } catch {
    // Backend offline or request aborted
    return { reachable: false, data: null };
  }
}

/**
 * Normalizes tactical endpoint responses; falls back to reference data only when unreachable.
 */
async function loadTactics(endpoint, playerId, listKey, mock) {
  const { reachable, data } = await fetchTactics(endpoint, playerId, listKey);
  if (data) {
    return { source: 'backend', [listKey]: data[listKey], player: data.player, summary: data.summary };
  }
  if (reachable) {
    return { source: 'backend', [listKey]: [], player: null, summary: null };
  }
  return { source: 'mock', [listKey]: mock[playerId] ?? [], player: null, summary: null };
}

/** Fetches field heatmap zones for a player. */
export function getPlayerHeatmap(playerId) {
  return loadTactics('heatmap.php', playerId, 'zones', mockHeatmaps);
}

/** Fetches Man vs Zone coverage splits for a player. */
export function getPlayerCoverage(playerId) {
  return loadTactics('coverage.php', playerId, 'splits', mockCoverage);
}

/** Fetches route tree metrics for a player. */
export function getPlayerRouteTree(playerId) {
  return loadTactics('routes.php', playerId, 'routes', mockRouteTrees);
}
