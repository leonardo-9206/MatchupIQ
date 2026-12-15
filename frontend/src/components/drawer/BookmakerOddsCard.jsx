import React from 'react';
import { Star } from 'lucide-react';
import { formatAmericanOdds } from '../../utils/formatters.js';

/**
 * Individual sportsbook odds card inside StatsDrawer, highlighting the best available market price.
 */
export default function BookmakerOddsCard({ bookmaker }) {
  if (!bookmaker) return null;

  return (
    <div
      className={`flex items-center justify-between rounded-xl p-3 border transition-all ${
        bookmaker.is_best
          ? 'border-amber-500/50 bg-amber-500/10 shadow-sm'
          : 'border-slate-800 bg-[#0D1527]'
      }`}
    >
      <div className="flex items-center gap-2">
        {bookmaker.is_best ? (
          <Star className="h-4 w-4 fill-amber-400 text-amber-400" />
        ) : (
          <div className="h-2 w-2 rounded-full bg-slate-600 ml-1 mr-1" />
        )}
        <div>
          <span className="font-bold text-xs text-white block">{bookmaker.name}</span>
          {bookmaker.is_best && (
            <span className="text-[10px] font-mono font-semibold text-amber-400 uppercase">
              ★ Mejor Precio del Mercado
            </span>
          )}
        </div>
      </div>

      <div className="text-right font-mono">
        <span className={`text-sm font-bold ${bookmaker.is_best ? 'text-amber-300' : 'text-slate-200'}`}>
          {bookmaker.over || formatAmericanOdds(bookmaker.decimal)}
        </span>
        <span className="block text-[10px] text-slate-400">
          Línea: {bookmaker.line} (Dec: {bookmaker.decimal})
        </span>
      </div>
    </div>
  );
}
