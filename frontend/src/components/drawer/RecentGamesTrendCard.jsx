import React from 'react';
import { BarChart3 } from 'lucide-react';

/**
 * Last 5 games trend card showing per-game performance bars against the Over line and streak hit-rate.
 */
export default function RecentGamesTrendCard({ recentGames = [], lineOver = 0, streakHits = null }) {
  const games = Array.isArray(recentGames) ? recentGames : [];
  const denominator = Number(lineOver) > 0 ? Number(lineOver) * 1.3 : 1;

  return (
    <div className="rounded-xl border border-slate-800 bg-[#0D1527] p-4">
      <div className="flex items-center justify-between mb-3">
        <div className="flex items-center gap-1.5 text-xs font-bold text-slate-200 font-display">
          <BarChart3 className="h-4 w-4 text-brand-cyan" />
          <span>Historial Real (Últimos 5 Partidos)</span>
        </div>
        {streakHits && (
          <span className="rounded bg-emerald-500/20 px-2 py-0.5 text-[10px] font-bold text-emerald-400 font-mono">
            {streakHits} Superadas
          </span>
        )}
      </div>

      {games.length > 0 ? (
        <div className="space-y-2.5 pt-2">
          {games.map((g, idx) => {
            const percentage = Math.min(100, Math.round((g.value / denominator) * 100));
            return (
              <div key={idx} className="text-xs">
                <div className="flex justify-between text-[11px] font-mono text-slate-400 mb-1">
                  <span>{g.game}</span>
                  <span className={g.hit ? 'text-edge-positive font-bold' : 'text-slate-400'}>
                    {g.value} {g.hit ? '✓ SUPERÓ' : '✗ BAJO'}
                  </span>
                </div>
                <div className="h-2 w-full rounded-full bg-slate-800 overflow-hidden">
                  <div
                    className={`h-full rounded-full transition-all duration-500 ${
                      g.hit
                        ? 'bg-gradient-to-r from-emerald-500 to-teal-400'
                        : 'bg-slate-600'
                    }`}
                    style={{ width: `${percentage}%` }}
                  />
                </div>
              </div>
            );
          })}
        </div>
      ) : (
        <p className="py-4 text-center text-xs text-slate-400">
          Sin historial reciente disponible para este jugador.
        </p>
      )}
    </div>
  );
}
