/**
 * formatters.js
 * Shared UI display formatters for betting markets and odds.
 * Keeps Spanish presentation labels decoupled from backend API payloads.
 */

export const BET_TYPE_LABELS = {
  passing_yards: 'Yardas por Pase',
  rushing_yards: 'Yardas por Acarreo',
  receiving_yards: 'Yardas por Recepción',
  receptions: 'Recepciones',
  passing_tds: 'TDs por Pase',
  rushing_tds: 'TDs por Acarreo',
  receiving_tds: 'TDs por Recepción',
  shots_on_target: 'Tiros al Arco',
  goals: 'Goles',
  assists: 'Asistencias',
};

/**
 * Maps a raw snake_case backend bet_type key into a readable Spanish label.
 *
 * @param {string|null|undefined} betType
 * @returns {string}
 */
export function formatBetType(betType) {
  if (!betType || typeof betType !== 'string') {
    return 'Player Prop';
  }

  const normalized = betType.trim().toLowerCase();
  if (BET_TYPE_LABELS[normalized]) {
    return BET_TYPE_LABELS[normalized];
  }

  // If already a human-readable string (contains spaces), return as-is
  if (betType.includes(' ')) {
    return betType;
  }

  return normalized
    .split('_')
    .map((word) => (word ? word.charAt(0).toUpperCase() + word.slice(1) : ''))
    .join(' ');
}

/**
 * Converts decimal odds to American odds format (e.g., 1.91 -> "-110", 2.10 -> "+110").
 *
 * @param {number|string} decimalOdds
 * @returns {string}
 */
export function formatAmericanOdds(decimalOdds) {
  const dec = Number(decimalOdds);
  if (!Number.isFinite(dec) || dec <= 1.0) {
    return '-110';
  }
  if (dec >= 2.0) {
    return `+${Math.round((dec - 1.0) * 100)}`;
  }
  return `-${Math.round(100 / (dec - 1.0))}`;
}
