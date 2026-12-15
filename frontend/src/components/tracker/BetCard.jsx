import React, { useState } from 'react';
import {
  CheckCircle2,
  XCircle,
  Clock,
  Trash2,
  Edit2,
  Check
} from 'lucide-react';
import Button from '../common/Button.jsx';
import { formatBetType, formatAmericanOdds } from '../../utils/formatters.js';

/**
 * Individual Bet Tracker card displaying pick details, financials, status controls,
 * inline note editor, and delete action.
 */
export default function BetCard({ bet, onUpdateStatus, onUpdateNotes, onDeleteBet }) {
  const [isEditing, setIsEditing] = useState(false);
  const [editNoteText, setEditNoteText] = useState(bet.notes || '');

  const stake = Number(bet.stake_amount) || 0;
  const odds = Number(bet.taken_odds) || 1.9;
  const payout = (stake * odds).toFixed(2);
  const profit = (Number(payout) - stake).toFixed(2);
  const betLabel = formatBetType(bet.bet_type || bet.bet_type_display);

  const handleStartEdit = () => {
    setEditNoteText(bet.notes || '');
    setIsEditing(true);
  };

  const handleSaveEdit = async () => {
    const res = await onUpdateNotes(bet.bet_id, editNoteText);
    if (res?.success !== false) {
      setIsEditing(false);
    }
  };

  return (
    <div className="rounded-2xl border border-slate-800 bg-[#0D1527] p-5 shadow-sm hover:border-slate-700 transition-all">
      <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">

        {/* Left: Player & Bet details */}
        <div className="space-y-1">
          <div className="flex items-center gap-2">
            <span className="font-display text-lg font-bold text-white">
              {bet.player_name}
            </span>
            <span className="font-mono text-xs text-slate-400 bg-surface-1 px-2 py-0.5 rounded border border-slate-800">
              {bet.player_position} • {bet.team_abbreviation}
            </span>
            {bet.opponent_abbreviation && (
              <span className="text-xs text-slate-400 font-mono">
                vs {bet.opponent_abbreviation}
              </span>
            )}
          </div>

          <div className="text-xs text-slate-300 font-mono flex flex-wrap items-center gap-2">
            <span className="text-brand-cyan">{betLabel}</span>
            {Number(bet.line_over) > 0 && <span>• Línea: <strong>{bet.line_over}</strong></span>}
            <span>• Book: <strong className="text-slate-200">{bet.bookmaker_name}</strong></span>
            <span className="text-slate-500">({bet.created_at})</span>
          </div>
        </div>

        {/* Middle: Financials */}
        <div className="flex items-center gap-6 font-mono text-xs">
          <div>
            <span className="text-slate-500 block uppercase">Monto</span>
            <span className="text-base font-bold text-white">${stake.toFixed(2)}</span>
          </div>
          <div>
            <span className="text-slate-500 block uppercase">Cuota</span>
            <span className="text-base font-bold text-brand-cyan">
              {bet.american_odds || formatAmericanOdds(odds)}
            </span>
          </div>
          <div>
            <span className="text-slate-500 block uppercase">Ganancia Est.</span>
            <span className={`text-base font-bold ${bet.status === 'lost' ? 'text-slate-500 line-through' : 'text-edge-positive'}`}>
              +${profit}
            </span>
          </div>
        </div>

        {/* Right: Status Pill & Actions */}
        <div className="flex items-center gap-2 flex-wrap">

          {/* Status Changer Buttons */}
          <div className="flex rounded-xl bg-[#050811] p-1 border border-slate-800">
            <button
              type="button"
              title="Marcar como Ganada"
              onClick={() => onUpdateStatus(bet.bet_id, 'won')}
              className={`rounded-lg px-2.5 py-1 text-xs font-semibold flex items-center gap-1 transition-all ${
                bet.status === 'won'
                  ? 'bg-emerald-500 text-slate-950 font-bold'
                  : 'text-slate-400 hover:text-emerald-400'
              }`}
            >
              <CheckCircle2 className="h-3.5 w-3.5" />
              <span>Ganada</span>
            </button>

            <button
              type="button"
              title="Marcar como Perdida"
              onClick={() => onUpdateStatus(bet.bet_id, 'lost')}
              className={`rounded-lg px-2.5 py-1 text-xs font-semibold flex items-center gap-1 transition-all ${
                bet.status === 'lost'
                  ? 'bg-red-500 text-white font-bold'
                  : 'text-slate-400 hover:text-red-400'
              }`}
            >
              <XCircle className="h-3.5 w-3.5" />
              <span>Perdida</span>
            </button>

            <button
              type="button"
              title="Marcar como Pendiente"
              onClick={() => onUpdateStatus(bet.bet_id, 'pending')}
              className={`rounded-lg px-2.5 py-1 text-xs font-semibold flex items-center gap-1 transition-all ${
                bet.status === 'pending'
                  ? 'bg-amber-500 text-slate-950 font-bold'
                  : 'text-slate-400 hover:text-amber-400'
              }`}
            >
              <Clock className="h-3.5 w-3.5" />
              <span>En Juego</span>
            </button>
          </div>

          {/* Edit Notes button */}
          <button
            type="button"
            onClick={handleStartEdit}
            className="rounded-xl border border-slate-800 bg-surface-1 p-2 text-slate-400 hover:text-white hover:bg-surface-elevated transition-colors"
            title="Editar Notas"
          >
            <Edit2 className="h-4 w-4" />
          </button>

          {/* Delete button */}
          <button
            type="button"
            onClick={() => onDeleteBet(bet.bet_id)}
            className="rounded-xl border border-slate-800 bg-surface-1 p-2 text-slate-400 hover:text-red-400 hover:bg-red-500/10 transition-colors"
            title="Eliminar Apuesta"
          >
            <Trash2 className="h-4 w-4" />
          </button>

        </div>

      </div>

      {/* Notes or Inline Note Editor */}
      {isEditing ? (
        <div className="mt-3 pt-3 border-t border-slate-800 flex items-center gap-2">
          <input
            type="text"
            value={editNoteText}
            onChange={(e) => setEditNoteText(e.target.value)}
            placeholder="Escribe tus notas de análisis..."
            className="flex-1 rounded-xl border border-slate-700 bg-surface-1 px-3 py-1.5 text-xs text-white focus:outline-none focus:border-brand-cyan"
          />
          <Button
            variant="primary"
            size="sm"
            icon={Check}
            onClick={handleSaveEdit}
          >
            Guardar
          </Button>
          <Button
            variant="ghost"
            size="sm"
            onClick={() => setIsEditing(false)}
          >
            Cancelar
          </Button>
        </div>
      ) : bet.notes ? (
        <div className="mt-3 pt-3 border-t border-slate-800/80 text-xs text-slate-400 flex items-start gap-1.5">
          <span className="font-semibold text-slate-500 font-mono">Nota:</span>
          <span className="italic text-slate-300">{bet.notes}</span>
        </div>
      ) : null}

    </div>
  );
}
