import React, { useState } from 'react';
import {
  TrendingUp,
  DollarSign,
  Percent,
  CheckCircle2,
  Clock,
  Plus,
  AlertTriangle,
  X
} from 'lucide-react';
import Button from './common/Button.jsx';
import MetricCard from './common/MetricCard.jsx';
import BetCard from './tracker/BetCard.jsx';
import { calculateTrackerMetrics } from '../services/trackerService.js';

export default function BetTrackerView({
  bets,
  backendMetrics = null,
  errorMessage = '',
  onDismissError,
  onUpdateStatus,
  onUpdateNotes,
  onDeleteBet,
  onOpenAddModal,
}) {
  const [statusFilter, setStatusFilter] = useState('all'); // 'all' | 'pending' | 'won' | 'lost'

  const metrics = calculateTrackerMetrics(bets, backendMetrics);

  const filteredBets = bets.filter((b) => {
    if (statusFilter === 'all') return true;
    return b.status === statusFilter;
  });

  return (
    <section className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 space-y-8">

      {/* Header and Add Button */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
          <div className="inline-flex items-center gap-1.5 text-xs font-mono uppercase tracking-wider text-brand-cyan mb-1 font-semibold">
            <TrendingUp className="h-4 w-4" />
            <span>Gestión y Auditoría de Apuestas (Sprint 3)</span>
          </div>
          <h1 className="font-display text-3xl font-extrabold text-white">
            Bet Tracker Personal
          </h1>
          <p className="text-xs sm:text-sm text-slate-400 mt-1">
            Control de bankroll, retorno de inversión (ROI) y bitácora de selecciones.
          </p>
        </div>

        <Button
          variant="primary"
          size="md"
          icon={Plus}
          onClick={() => onOpenAddModal(null)}
        >
          <span>Registrar Nueva Apuesta</span>
        </Button>
      </div>

      {errorMessage && (
        <div role="alert" className="flex items-center justify-between gap-2 rounded-xl border border-red-500/40 bg-red-500/10 p-3.5 text-xs text-red-300 font-mono">
          <div className="flex items-center gap-2">
            <AlertTriangle className="h-4 w-4 shrink-0 text-red-400" />
            <span>{errorMessage}</span>
          </div>
          {onDismissError && (
            <button type="button" onClick={onDismissError} aria-label="Cerrar error" className="text-red-300 hover:text-white">
              <X className="h-4 w-4" />
            </button>
          )}
        </div>
      )}

      {/* KPI Metrics Cards */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <MetricCard
          title="Ganancia Neta (P/L)"
          value={`${metrics.isProfitable ? '+' : ''}$${metrics.totalProfit}`}
          subtitle={`Apostado Resuelto: $${metrics.totalStaked}`}
          icon={DollarSign}
          iconClassName="text-emerald-400"
          valueClassName={metrics.isProfitable ? 'text-edge-positive' : 'text-red-400'}
        />

        <MetricCard
          title="Retorno de Inversión (ROI)"
          value={`${metrics.roi}%`}
          subtitle="Rendimiento sobre jugadas resueltas"
          icon={Percent}
          iconClassName="text-brand-cyan"
          valueClassName={parseFloat(metrics.roi) >= 0 ? 'text-brand-cyan' : 'text-red-400'}
        />

        <MetricCard
          title="Tasa de Acierto (Win Rate)"
          value={`${metrics.winRate}%`}
          subtitle={`${metrics.wonCount} Ganadas / ${metrics.lostCount} Perdidas`}
          icon={CheckCircle2}
          iconClassName="text-emerald-400"
          valueClassName="text-white"
        />

        <MetricCard
          title="En Juego / Pendientes"
          value={metrics.pendingCount}
          subtitle={`${metrics.totalBets} apuestas registradas`}
          icon={Clock}
          iconClassName="text-amber-400"
          valueClassName="text-amber-300"
        />
      </div>

      {/* Filter Tabs */}
      <div className="flex items-center justify-between flex-wrap gap-3">
        <div className="flex items-center gap-1.5 bg-[#070B16] p-1 rounded-xl border border-slate-800">
          <button
            type="button"
            onClick={() => setStatusFilter('all')}
            className={`rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all ${
              statusFilter === 'all'
                ? 'bg-brand-cyan text-slate-950 font-bold'
                : 'text-slate-400 hover:text-white'
            }`}
          >
            Todas ({bets.length})
          </button>
          <button
            type="button"
            onClick={() => setStatusFilter('pending')}
            className={`rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all ${
              statusFilter === 'pending'
                ? 'bg-amber-500 text-slate-950 font-bold'
                : 'text-slate-400 hover:text-white'
            }`}
          >
            Pendientes ({metrics.pendingCount})
          </button>
          <button
            type="button"
            onClick={() => setStatusFilter('won')}
            className={`rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all ${
              statusFilter === 'won'
                ? 'bg-emerald-500 text-slate-950 font-bold'
                : 'text-slate-400 hover:text-white'
            }`}
          >
            Ganadas ({metrics.wonCount})
          </button>
          <button
            type="button"
            onClick={() => setStatusFilter('lost')}
            className={`rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all ${
              statusFilter === 'lost'
                ? 'bg-red-500 text-white font-bold'
                : 'text-slate-400 hover:text-white'
            }`}
          >
            Perdidas ({metrics.lostCount})
          </button>
        </div>
      </div>

      {/* Bets List */}
      {filteredBets.length === 0 ? (
        <div className="rounded-2xl border border-slate-800 bg-[#0D1527] p-12 text-center">
          <p className="text-slate-400 text-sm">
            No tienes apuestas registradas con el filtro seleccionado.
          </p>
          <Button
            variant="primary"
            size="sm"
            icon={Plus}
            onClick={() => onOpenAddModal(null)}
            className="mt-4"
          >
            Agregar tu primera apuesta
          </Button>
        </div>
      ) : (
        <div className="space-y-3">
          {filteredBets.map((bet) => (
            <BetCard
              key={bet.bet_id}
              bet={bet}
              onUpdateStatus={onUpdateStatus}
              onUpdateNotes={onUpdateNotes}
              onDeleteBet={onDeleteBet}
            />
          ))}
        </div>
      )}

    </section>
  );
}
