/** Client for player props and multi-sportsbook odds comparison. */

// Supported US sportsbooks for player props comparison
export const USA_BOOKMAKERS = [
  { id: 1, name: 'DraftKings', code: 'draftkings', color: '#53d337' },
  { id: 2, name: 'FanDuel', code: 'fanduel', color: '#1493ff' },
  { id: 3, name: 'BetMGM', code: 'betmgm', color: '#c3a25b' },
  { id: 4, name: 'Caesars', code: 'caesars', color: '#257551' },
];

/**
 * Fetches player props for the optional sport filter and surfaces real server or network errors.
 */
export async function getProps(sport = null) {
  const backendUrl = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000';
  const url =
    sport && sport !== 'all'
      ? `${backendUrl}/api/props/index.php?sport=${encodeURIComponent(sport)}`
      : `${backendUrl}/api/props/index.php`;

  const controller = new AbortController();
  const timeoutId = setTimeout(() => controller.abort(), 40000); // 40s resilient timeout for cloud database

  try {
    const res = await fetch(url, { signal: controller.signal });
    const data = await res.json().catch(() => null);

    if (res.ok && data && (data.success || data.status === 'success') && Array.isArray(data.data?.props)) {
      return {
        success: true,
        source: 'backend',
        props: data.data.props,
        error: null,
      };
    }

    return {
      success: false,
      source: 'error',
      props: [],
      error: data?.message || 'No se pudieron cargar las proposiciones desde el servidor.',
    };
  } catch {
    return {
      success: false,
      source: 'error',
      props: [],
      error: 'No se pudo conectar con el servidor. Verifica tu conexión e intenta nuevamente.',
    };
  } finally {
    clearTimeout(timeoutId);
  }
}
