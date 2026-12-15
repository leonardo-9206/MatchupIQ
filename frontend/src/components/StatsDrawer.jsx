import React from 'react';
import { X, BookmarkPlus, Flame } from 'lucide-react';
import Button from './common/Button.jsx';
import BookmakerOddsCard from './drawer/BookmakerOddsCard.jsx';
import RecentGamesTrendCard from './drawer/RecentGamesTrendCard.jsx';
import DefensiveContextCard from './drawer/DefensiveContextCard.jsx';
import { formatBetType, formatAmericanOdds } from '../utils/formatters.js';

export default function StatsDrawer({ prop, isOpen, onClose, onOpenHeatmap, onAddBet }) {
  if (!isOpen || !prop) return null;

  const isNfl = prop.sport_slug === 'nfl';
  const hasHeatmap = isNfl && (prop.bet_type === 'rushing_yards' || prop.bet_type === 'receiving_yards' || prop.bet_type === 'passing_yards');
  const betLabel = formatBetType(prop.bet_type);
  const displayOdds = prop.american_odds || formatAmericanOdds(prop.odds_over);
  const bookmakersOdds = Array.isArray(prop.bookmakers_odds) ? prop.bookmakers_odds : [];

  return (
    <div className="fixed inset-0 z-50 overflow-hidden">
      {/* Backdrop */}
      <div
        className="fixed inset-0 bg-black/80 backdrop-blur-sm transition-opacity"
        onClick={onClose}
      />

      <div className="fixed inset-y-0 right-0 flex max-w-full pl-10">
        <div className="w-screen max-w-md border-l border-brand-cyan/30 bg-[#070B16] text-slate-100 shadow-glow-drawer flex flex-col justify-between">

          {/* Header */}
          <div className="border-b border-slate-800 p-5">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <span className="rounded-md border border-brand-cyan/40 bg-brand-cyan/15 px-2 py-0.5 font-mono text-[11px] font-bold text-brand-cyan">
                  {prop.sport_name} • ANALYTICS
                </span>
                <span className="font-mono text-xs text-slate-400">ID: #{prop.prop_id}</span>
              </div>
              <button
                type="button"
                onClick={onClose}
                aria-label="Cerrar panel de estadísticas"
                className="rounded-lg p-1.5 text-slate-400 hover:bg-surface-elevated hover:text-white transition-all"
              >
                <X className="h-5 w-5" />
              </button>
            </div>

            <div className="mt-4">
              <h2 className="font-display text-2xl font-black text-white">
                {prop.player_name}
              </h2>
              <p className="text-xs text-slate-400 mt-0.5">
                {prop.player_position} • {prop.team_name} ({prop.team_abbreviation}) • {betLabel}
              </p>
            </div>

            {/* Edge Pill */}
            <div
              className={`mt-3 flex items-center justify-between rounded-xl border p-3 ${
                prop.calculated_edge >= 0
                  ? 'border-emerald-500/30 bg-emerald-500/10'
                  : 'border-rose-500/30 bg-rose-500/10'
              }`}
            >
              <div>
                <span
                  className={`text-[11px] font-mono uppercase tracking-wider block ${
                    prop.calculated_edge >= 0 ? 'text-emerald-400' : 'text-rose-400'
                  }`}
                >
                  {prop.calculated_edge >= 0 ? 'Valor Matemático Esperado' : 'Desventaja Estadística Esperada'}
                </span>
                <span
                  className={`font-mono text-xl font-black ${
                    prop.calculated_edge >= 0 ? 'text-edge-positive' : 'text-rose-400'
                  }`}
                >
                  {prop.calculated_edge > 0 ? `+${prop.calculated_edge}%` : `${prop.calculated_edge}%`} EDGE {prop.calculated_edge >= 0 ? '(+EV)' : '(-EV)'}
                </span>
              </div>
              <div className="text-right">
                <span className="text-[10px] text-slate-400 block font-mono">{betLabel}</span>
                <span className="font-mono text-base font-bold text-white">{prop.line_over}</span>
              </div>
            </div>
          </div>

          {/* Drawer Body (Scrollable) */}
          <div className="flex-1 overflow-y-auto p-5 space-y-6">

            {/* Tactical Heatmap Button directly in drawer */}
            {hasHeatmap && onOpenHeatmap && (
              <div className="rounded-xl border border-sky-500/30 bg-sky-500/10 p-4">
                <div className="flex items-center justify-between">
                  <div>
                    <h4 className="font-display text-sm font-bold text-sky-200">
                      Mapa Táctico del Campo NFL
                    </h4>
                    <p className="text-xs text-slate-400">
                      Desglose de zonas, rutas y rendimiento Man vs Zone
                    </p>
                  </div>
                  <Button
                    variant="accent"
                    size="sm"
                    icon={Flame}
                    onClick={() => onOpenHeatmap(prop.player_id)}
                  >
                    Ver Heatmap
                  </Button>
                </div>
              </div>
            )}

            {/* 1. US Sportsbooks Comparative Breakdown */}
            <div>
              <div className="flex items-center justify-between mb-3">
                <h3 className="font-display text-sm font-bold uppercase tracking-wider text-slate-200">
                  Momios en Estados Unidos (The Odds API)
                </h3>
                <span className="text-[10px] text-slate-400 font-mono">Línea OVER</span>
              </div>

              {bookmakersOdds.length > 0 ? (
                <div className="space-y-2">
                  {bookmakersOdds.map((bm) => (
                    <BookmakerOddsCard key={bm.name} bookmaker={bm} />
                  ))}
                </div>
              ) : (
                <div className="rounded-xl border border-slate-800 bg-[#0D1527] p-4 text-center text-xs text-slate-400">
                  Sin cuotas comparativas disponibles para esta proposición.
                </div>
              )}
            </div>

            {/* 2. Recent Performance Trend (Last 5 Games) */}
            <RecentGamesTrendCard
              recentGames={prop.recent_games}
              lineOver={prop.line_over}
              streakHits={prop.streak_hits}
            />

            {/* 3. Matchup Context & Defense Ranking */}
            <DefensiveContextCard prop={prop} />

          </div>

          {/* Drawer Footer: Open Add Bet Modal */}
          <div className="border-t border-slate-800 p-5 bg-[#050811]">
            <Button
              variant="primary"
              size="lg"
              icon={BookmarkPlus}
              onClick={() => onAddBet(prop)}
              className="w-full justify-center"
            >
              <span>Agregar a mi Bet Tracker</span>
            </Button>
            <p className="text-center text-[10px] text-slate-500 mt-2 font-mono">
              Registra cuota {displayOdds}{prop.best_bookmaker ? ` con ${prop.best_bookmaker}` : ''}
            </p>
          </div>

        </div>
      </div>
    </div>
  );
}
