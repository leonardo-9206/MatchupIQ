/** Shared display formatters for betting markets and odds. */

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

/** Maps a snake_case bet_type key to a readable Spanish label. */
export function formatBetType(betType) {
  if (!betType || typeof betType !== 'string') {
    return 'Proposición';
  }

  const normalized = betType.trim().toLowerCase();
  if (BET_TYPE_LABELS[normalized]) {
    return BET_TYPE_LABELS[normalized];
  }

  // Return already human-readable strings unchanged
  if (betType.includes(' ')) {
    return betType;
  }

  return normalized
    .split('_')
    .map((word) => (word ? word.charAt(0).toUpperCase() + word.slice(1) : ''))
    .join(' ');
}

/** Converts decimal odds to American format (returns '—' for invalid values). */
export function formatAmericanOdds(decimalOdds) {
  const dec = Number(decimalOdds);
  if (!Number.isFinite(dec) || dec <= 1.0) {
    return '—';
  }
  if (dec >= 2.0) {
    return `+${Math.round((dec - 1.0) * 100)}`;
  }
  return `-${Math.round(100 / (dec - 1.0))}`;
}
