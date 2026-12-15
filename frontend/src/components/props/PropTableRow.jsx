import React from 'react';
import { BarChart2 } from 'lucide-react';
import BookmakerCell from './BookmakerCell.jsx';
import { formatBetType } from '../../utils/formatters.js';

/**
 * Single player proposition row in the multi-bookmaker comparison table.
 */
export default function PropTableRow({ prop, onOpenStats }) {
  const findOdds = (bookmakerName) => prop.bookmakers_odds?.find((b) => b.name === bookmakerName);

  return (
    <tr className="group transition-colors hover:bg-[#131E35]/70">
      {/* Player & Match */}
      <td className="px-4 py-4 sm:px-6">
        <div className="flex items-center gap-3">
          <span
            className={`rounded px-1.5 py-0.5 text-[10px] font-bold uppercase font-mono ${
              prop.sport_slug === 'nfl'
                ? 'bg-sky-500/20 text-sky-400 border border-sky-500/30'
                : 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
            }`}
          >
            {(prop.sport_slug || '').toUpperCase()}
          </span>
          <div>
            <span className="font-display text-sm font-bold text-white group-hover:text-brand-cyan transition-colors">
              {prop.player_name}
            </span>
            <span className="ml-2 font-mono text-[11px] text-slate-400">
              ({prop.player_position} · {prop.team_abbreviation})
            </span>
            <div className="text-[11px] text-slate-400">
              vs {prop.opponent_abbreviation} (Def #{prop.opponent_rank})
            </div>
          </div>
        </div>
      </td>

      {/* Market / Prop Type */}
      <td className="px-4 py-4 font-medium text-slate-200">
        {formatBetType(prop.bet_type)}
      </td>

      {/* Line Over */}
      <td className="px-4 py-4 text-center font-mono text-sm font-bold text-white">
        {prop.line_over}
      </td>

      {/* DraftKings */}
      <td className="px-3 py-4 text-center">
        <BookmakerCell odds={findOdds('DraftKings')} />
      </td>

      {/* FanDuel */}
      <td className="px-3 py-4 text-center">
        <BookmakerCell odds={findOdds('FanDuel')} />
      </td>

      {/* BetMGM */}
      <td className="px-3 py-4 text-center">
        <BookmakerCell odds={findOdds('BetMGM')} />
      </td>

      {/* Caesars */}
      <td className="px-3 py-4 text-center">
        <BookmakerCell odds={findOdds('Caesars')} />
      </td>

      {/* Value Edge */}
      <td className="px-4 py-4 text-center font-mono">
        <span
          className={`inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-bold ${
            prop.calculated_edge >= 0
              ? 'border-emerald-500/30 bg-emerald-500/10 text-edge-positive'
              : 'border-rose-500/30 bg-rose-500/10 text-rose-400'
          }`}
        >
          {prop.calculated_edge > 0 ? `+${prop.calculated_edge}%` : `${prop.calculated_edge}%`}
        </span>
      </td>

      {/* Action */}
      <td className="px-4 py-4 text-right sm:px-6">
        <button
          type="button"
          onClick={() => onOpenStats(prop)}
          className="inline-flex items-center gap-1.5 rounded-lg border border-brand-cyan/40 bg-brand-cyan/10 px-3 py-1.5 text-xs font-semibold text-brand-cyan hover:bg-brand-cyan hover:text-slate-950 transition-all"
        >
          <BarChart2 className="h-3.5 w-3.5" />
          <span className="hidden sm:inline">Ver Análisis</span>
        </button>
      </td>
    </tr>
  );
}
