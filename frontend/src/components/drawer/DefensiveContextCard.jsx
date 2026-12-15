import React from 'react';
import { Shield } from 'lucide-react';
import { formatBetType } from '../../utils/formatters.js';

/**
 * Opponent defensive matchup context card explaining how the opposing defense ranking
 * impacts the projected Value Edge (+EV / -EV).
 */
export default function DefensiveContextCard({ prop }) {
  if (!prop) return null;

  const rank = Number(prop.opponent_rank || prop.opposing_defensive_rank || 16);
  const rival = prop.opponent_abbreviation || prop.opponent_name || 'El rival';
  const betLabel = formatBetType(prop.bet_type).toLowerCase();
  const isTough = rank <= 10;
  const isFavorable = rank >= 20;

  return (
    <div className="rounded-xl border border-slate-800 bg-[#0D1527] p-4 text-xs space-y-2">
      <div className="flex items-center gap-2 text-slate-200 font-bold font-display">
        <Shield className="h-4 w-4 text-sky-400" />
        <span>Contexto Defensivo del Rival</span>
      </div>
      <p className="text-slate-300 leading-relaxed text-[11px]">
        {rival} se ubica como la defensa <strong className="text-white">#{rank}</strong> de la liga permitiendo {betLabel}{' '}
        {isTough
          ? '(unidad élite conteniendo el avance)'
          : isFavorable
            ? '(unidad permisiva que concede alto volumen)'
            : '(rendimiento de media tabla)'}
        .{' '}
        {prop.calculated_edge >= 0
          ? isTough
            ? 'A pesar del emparejamiento defensivo exigente, el volumen histórico del jugador supera la línea del mercado (+EV).'
            : 'Este emparejamiento favorable potencia el valor matemático esperado (+EV) para el pick.'
          : 'El enfrentamiento proyecta una desventaja estadística frente a la línea evaluada (-EV).'}
      </p>
    </div>
  );
}
