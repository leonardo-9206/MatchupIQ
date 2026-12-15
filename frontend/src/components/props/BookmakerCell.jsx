import React from 'react';
import { Star } from 'lucide-react';

/**
 * Single sportsbook odds cell for the multi-bookmaker comparison table,
 * highlighting the best available market price.
 */
export default function BookmakerCell({ odds }) {
  if (!odds) {
    return <span className="font-mono text-slate-600">-</span>;
  }

  return (
    <div
      className={`inline-flex flex-col items-center justify-center rounded-lg px-2 py-1 font-mono text-xs transition-all ${
        odds.is_best
          ? 'border border-amber-500/40 bg-amber-500/15 text-amber-300 font-bold shadow-sm'
          : 'text-slate-300'
      }`}
    >
      <div className="flex items-center gap-0.5">
        {odds.is_best && <Star className="h-2.5 w-2.5 fill-amber-400 text-amber-400" />}
        <span>{odds.over}</span>
      </div>
      <span className="text-[10px] text-slate-400">({odds.line})</span>
    </div>
  );
}
