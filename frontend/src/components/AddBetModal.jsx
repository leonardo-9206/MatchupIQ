import React, { useState, useEffect, useMemo } from 'react';
import { X, BookmarkPlus, DollarSign, AlertCircle } from 'lucide-react';
import Button from './common/Button.jsx';
import { USA_BOOKMAKERS } from '../services/propsService.js';
import { formatBetType, formatAmericanOdds } from '../utils/formatters.js';

export default function AddBetModal({ isOpen, onClose, prop, propsData = [], onBetAdded }) {
  const [selectedPropId, setSelectedPropId] = useState('');
  const [stakeAmount, setStakeAmount] = useState('200');
  const [selectedBookmaker, setSelectedBookmaker] = useState('DraftKings');
  const [notes, setNotes] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const activeProp = prop || propsData.find((p) => String(p.prop_id) === String(selectedPropId)) || null;

  // Build deduplicated bookmaker list combining activeProp.bookmakers_odds, best_bookmaker, and USA_BOOKMAKERS
  const bookmakerOptions = useMemo(() => {
    const byName = new Map();

    if (Array.isArray(activeProp?.bookmakers_odds)) {
      for (const bm of activeProp.bookmakers_odds) {
        if (bm?.name && !byName.has(bm.name)) {
          byName.set(bm.name, {
            name: bm.name,
            decimal: Number.isFinite(Number(bm.decimal)) ? Number(bm.decimal) : null,
            over: bm.over || null,
          });
        }
      }
    }

    if (activeProp?.best_bookmaker && !byName.has(activeProp.best_bookmaker)) {
      byName.set(activeProp.best_bookmaker, {
        name: activeProp.best_bookmaker,
        decimal: Number.isFinite(Number(activeProp.odds_over)) ? Number(activeProp.odds_over) : null,
        over: activeProp.american_odds || null,
      });
    }

    for (const bm of USA_BOOKMAKERS) {
      if (bm?.name && !byName.has(bm.name)) {
        byName.set(bm.name, {
          name: bm.name,
          decimal: null,
          over: null,
        });
      }
    }

    return [...byName.values()];
  }, [activeProp]);

  // Synchronize selected prop, bookmaker, stake, and notes when modal opens or target prop changes
  useEffect(() => {
    if (isOpen) {
      const initialProp = prop || propsData[0] || null;
      setSelectedPropId(initialProp?.prop_id ? String(initialProp.prop_id) : '');
      const defaultBookmaker =
        initialProp?.best_bookmaker ||
        initialProp?.bookmakers_odds?.[0]?.name ||
        USA_BOOKMAKERS[0]?.name ||
        'DraftKings';
      setSelectedBookmaker(defaultBookmaker);
      setStakeAmount('200');
      setNotes('');
      setError('');
    }
  }, [isOpen, prop, propsData]);

  if (!isOpen) return null;

  const selectedBookmakerEntry = bookmakerOptions.find((b) => b.name === selectedBookmaker) || null;
  const activeOdds =
    selectedBookmakerEntry?.decimal && selectedBookmakerEntry.decimal > 1.0
      ? selectedBookmakerEntry.decimal
      : Number(activeProp?.odds_over) > 1.0
        ? Number(activeProp.odds_over)
        : 1.9;
  const activeAmericanOdds = selectedBookmakerEntry?.over || formatAmericanOdds(activeOdds);

  const handlePropSelectChange = (newPropId) => {
    setSelectedPropId(newPropId);
    const chosen = propsData.find((p) => String(p.prop_id) === String(newPropId));
    if (chosen) {
      setSelectedBookmaker(
        chosen.best_bookmaker ||
        chosen.bookmakers_odds?.[0]?.name ||
        USA_BOOKMAKERS[0]?.name ||
        'DraftKings'
      );
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');

    if (!activeProp?.prop_id) {
      setError('Debes seleccionar una proposición válida para registrar tu apuesta.');
      return;
    }

    const parsedStake = parseFloat(stakeAmount);
    if (!Number.isFinite(parsedStake) || parsedStake < 1) {
      setError('El monto apostado debe ser mayor o igual a 1.');
      return;
    }

    setLoading(true);
    try {
      const betData = {
        prop_id: Number(activeProp.prop_id),
        taken_odds: activeOdds,
        stake_amount: parsedStake,
        bookmaker_name: selectedBookmaker,
        notes: notes.trim(),
      };

      const res = await onBetAdded(betData);
      if (res && res.success === false) {
        setError(res.message || 'No se pudo guardar la apuesta en el servidor.');
        return;
      }

      onClose();
    } finally {
      setLoading(false);
    }
  };

  const parsedStakeForCalc = parseFloat(stakeAmount) || 0;
  const potentialPayout = (parsedStakeForCalc * activeOdds).toFixed(2);
  const potentialProfit = (Number(potentialPayout) - parsedStakeForCalc).toFixed(2);

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      {/* Backdrop */}
      <div className="fixed inset-0 bg-black/80 backdrop-blur-sm" onClick={onClose} />

      <div className="relative w-full max-w-lg rounded-2xl border border-slate-800 bg-[#070B16] p-6 shadow-2xl z-10 text-slate-100">

        {/* Close Button */}
        <button
          type="button"
          onClick={onClose}
          aria-label="Cerrar modal de apuesta"
          className="absolute top-4 right-4 rounded-lg p-1 text-slate-400 hover:text-white hover:bg-surface-elevated transition-colors"
        >
          <X className="h-5 w-5" />
        </button>

        {/* Title */}
        <div className="flex items-center gap-3 mb-5">
          <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-cyan/15 border border-brand-cyan/30 text-brand-cyan">
            <BookmarkPlus className="h-5 w-5" />
          </div>
          <div>
            <h3 className="font-display text-xl font-bold text-white">
              Registrar en Bet Tracker
            </h3>
            <p className="text-xs text-slate-400">
              Guarda y da seguimiento a tu pick con cuotas reales de USA
            </p>
          </div>
        </div>

        {error && (
          <div className="mb-4 flex items-center gap-2 rounded-xl border border-red-500/30 bg-red-500/10 p-3 text-xs text-red-300">
            <AlertCircle className="h-4 w-4 shrink-0 text-red-400" />
            <span>{error}</span>
          </div>
        )}

        {/* Prop selector when opened manually from Bet Tracker without a preselected prop */}
        {!prop && (
          <div className="mb-4">
            <label htmlFor="bet-prop-select" className="block text-xs font-mono uppercase text-slate-400 mb-1">
              Seleccionar Proposición
            </label>
            {propsData.length > 0 ? (
              <select
                id="bet-prop-select"
                required
                value={selectedPropId}
                onChange={(e) => handlePropSelectChange(e.target.value)}
                className="w-full rounded-xl border border-slate-700 bg-surface-1 py-2.5 px-3 text-xs font-mono text-white focus:border-brand-cyan focus:outline-none"
              >
                {propsData.map((p) => (
                  <option key={p.prop_id} value={p.prop_id}>
                    {p.player_name} ({p.team_abbreviation}) — Más de {p.line_over} {formatBetType(p.bet_type)} ({p.american_odds || formatAmericanOdds(p.odds_over)})
                  </option>
                ))}
              </select>
            ) : (
              <div className="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-300">
                No hay proposiciones cargadas desde el servidor para seleccionar.
              </div>
            )}
          </div>
        )}

        {/* Prop summary card */}
        {activeProp && (
          <div className="mb-5 rounded-xl border border-slate-800 bg-[#0D1527] p-4">
            <div className="flex items-center justify-between text-xs text-slate-400 mb-1">
              <span>{activeProp.player_position} • {activeProp.team_name}</span>
              <span className={`font-mono font-bold ${activeProp.calculated_edge >= 0 ? 'text-edge-positive' : 'text-rose-400'}`}>
                {activeProp.calculated_edge > 0 ? `+${activeProp.calculated_edge}%` : `${activeProp.calculated_edge}%`} VENTAJA
              </span>
            </div>
            <div className="font-display text-base font-bold text-white">
              {activeProp.player_name}
            </div>
            <div className="mt-2 flex items-center justify-between text-xs font-mono">
              <span className="text-brand-cyan">
                Línea OVER: {activeProp.line_over} ({formatBetType(activeProp.bet_type)})
              </span>
              <span className="text-slate-200 font-bold">
                {activeAmericanOdds} (x{activeOdds})
              </span>
            </div>
          </div>
        )}

        {/* Form */}
        <form onSubmit={handleSubmit} className="space-y-4">

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {/* Stake Amount */}
            <div>
              <label className="block text-xs font-mono uppercase text-slate-400 mb-1">
                Monto Apostado ($MXN / $USD)
              </label>
              <div className="relative">
                <DollarSign className="absolute left-3 top-2.5 h-4 w-4 text-slate-500" />
                <input
                  type="number"
                  step="any"
                  min="1"
                  required
                  value={stakeAmount}
                  onChange={(e) => setStakeAmount(e.target.value)}
                  placeholder="200"
                  className="w-full rounded-xl border border-slate-700 bg-surface-1 py-2 pl-9 pr-3 text-xs sm:text-sm font-mono text-white focus:border-brand-cyan focus:outline-none"
                />
              </div>
            </div>

            {/* Bookmaker Selection */}
            <div>
              <label className="block text-xs font-mono uppercase text-slate-400 mb-1">
                Casa de Apuestas (USA)
              </label>
              <select
                value={selectedBookmaker}
                onChange={(e) => setSelectedBookmaker(e.target.value)}
                className="w-full rounded-xl border border-slate-700 bg-surface-1 py-2 px-3 text-xs sm:text-sm font-mono text-white focus:border-brand-cyan focus:outline-none"
              >
                {bookmakerOptions.map((b) => (
                  <option key={b.name} value={b.name}>
                    {b.name}{b.decimal ? ` (x${b.decimal})` : ''}
                  </option>
                ))}
              </select>
            </div>
          </div>

          {/* Potential Return Calculator */}
          <div className="rounded-xl border border-slate-800 bg-[#050811] p-3 flex items-center justify-between font-mono text-xs">
            <div>
              <span className="text-slate-500 block">Retorno Potencial:</span>
              <span className="text-sm font-bold text-slate-200">${potentialPayout}</span>
            </div>
            <div className="text-right">
              <span className="text-slate-500 block">Ganancia Neta:</span>
              <span className="text-sm font-bold text-edge-positive">+${potentialProfit}</span>
            </div>
          </div>

          {/* Notes */}
          <div>
            <label className="block text-xs font-mono uppercase text-slate-400 mb-1">
              Notas Personales o Estrategia (Opcional)
            </label>
            <div className="relative">
              <textarea
                rows={2}
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                placeholder="Ej. Rival permite muchas yardas terrestres en zona roja..."
                className="w-full rounded-xl border border-slate-700 bg-surface-1 p-3 text-xs text-slate-100 placeholder-slate-500 focus:border-brand-cyan focus:outline-none"
              />
            </div>
          </div>

          <div className="pt-2 flex gap-3">
            <Button
              variant="secondary"
              size="md"
              onClick={onClose}
              className="flex-1"
            >
              Cancelar
            </Button>
            <Button
              type="submit"
              variant="primary"
              size="md"
              isLoading={loading}
              disabled={!activeProp?.prop_id}
              className="flex-1"
            >
              Guardar en Tracker
            </Button>
          </div>

        </form>

      </div>
    </div>
  );
}
