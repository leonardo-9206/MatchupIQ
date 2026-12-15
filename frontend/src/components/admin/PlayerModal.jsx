import React, { useState, useEffect } from 'react';
import { X, Plus, Edit2, AlertCircle } from 'lucide-react';
import Button from '../common/Button.jsx';

export default function PlayerModal({ isOpen, onClose, player = null, teams = [], onSave }) {
  const isEditing = Boolean(player);
  const [name, setName] = useState('');
  const [position, setPosition] = useState('QB');
  const [teamId, setTeamId] = useState(teams[0]?.team_id || 1);
  const [statAverage, setStatAverage] = useState('0');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  // Sync form fields when modal opens or the target player changes
  useEffect(() => {
    if (isOpen) {
      setError('');
      if (player) {
        setName(player.name || '');
        setPosition(player.position || 'QB');
        setTeamId(player.team_id || teams[0]?.team_id || 1);
        setStatAverage(player.stat_average != null ? String(player.stat_average) : '0');
      } else {
        setName('');
        setPosition('QB');
        setTeamId(teams[0]?.team_id || 1);
        setStatAverage('0');
      }
    }
  }, [isOpen, player, teams]);

  if (!isOpen) return null;

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!name.trim()) return;

    setError('');
    setLoading(true);
    try {
      const result = await onSave({
        name: name.trim(),
        position: position.trim().toUpperCase(),
        team_id: parseInt(teamId, 10),
        stat_average: parseFloat(statAverage) || 0.0,
      });

      if (result && result.success === false) {
        setError(result.message || 'No se pudo guardar el jugador.');
        return;
      }

      onClose();
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div className="fixed inset-0 bg-black/80 backdrop-blur-sm" onClick={onClose} />

      <div className="relative w-full max-w-md rounded-2xl border border-slate-800 bg-[#070B16] p-6 shadow-2xl z-10 text-slate-100">
        <button
          type="button"
          onClick={onClose}
          aria-label="Cerrar modal de jugador"
          className="absolute top-4 right-4 rounded-lg p-1 text-slate-400 hover:text-white hover:bg-surface-elevated transition-colors"
        >
          <X className="h-5 w-5" />
        </button>

        <div className="flex items-center gap-3 mb-5">
          <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-cyan/15 border border-brand-cyan/30 text-brand-cyan">
            {isEditing ? <Edit2 className="h-5 w-5" /> : <Plus className="h-5 w-5" />}
          </div>
          <div>
            <h3 className="font-display text-xl font-bold text-white">
              {isEditing ? 'Editar Jugador' : 'Nuevo Jugador'}
            </h3>
            <p className="text-xs text-slate-400">
              {isEditing ? 'Modifica la información deportiva del atleta' : 'Agrega un nuevo atleta al catálogo'}
            </p>
          </div>
        </div>

        {error && (
          <div className="mb-4 flex items-center gap-2 rounded-xl border border-red-500/30 bg-red-500/10 p-3 text-xs text-red-300">
            <AlertCircle className="h-4 w-4 shrink-0 text-red-400" />
            <span>{error}</span>
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-xs font-mono uppercase text-slate-400 mb-1">
              Nombre Completo del Atleta
            </label>
            <input
              type="text"
              required
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Ej. Patrick Mahomes"
              className="w-full rounded-xl border border-slate-700 bg-surface-1 p-2.5 text-xs sm:text-sm text-slate-100 placeholder-slate-500 focus:border-brand-cyan focus:outline-none"
            />
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-mono uppercase text-slate-400 mb-1">
                Posición
              </label>
              <select
                value={position}
                onChange={(e) => setPosition(e.target.value)}
                className="w-full rounded-xl border border-slate-700 bg-surface-1 p-2.5 text-xs sm:text-sm font-mono text-white focus:border-brand-cyan focus:outline-none"
              >
                <optgroup label="NFL">
                  <option value="QB">QB (Mariscal de Campo)</option>
                  <option value="RB">RB (Corredor)</option>
                  <option value="WR">WR (Receptor Abierto)</option>
                  <option value="TE">TE (Ala Cerrada)</option>
                  <option value="K">K (Pateador)</option>
                </optgroup>
                <optgroup label="Liga MX">
                  <option value="ST">ST (Delantero Centro)</option>
                  <option value="DEL">DEL (Delantero)</option>
                  <option value="MED">MED (Mediocampista)</option>
                  <option value="DEF">DEF (Defensa)</option>
                  <option value="POR">POR (Portero)</option>
                </optgroup>
              </select>
            </div>

            <div>
              <label className="block text-xs font-mono uppercase text-slate-400 mb-1">
                Equipo / Club
              </label>
              <select
                value={teamId}
                onChange={(e) => setTeamId(Number(e.target.value))}
                className="w-full rounded-xl border border-slate-700 bg-surface-1 p-2.5 text-xs sm:text-sm font-mono text-white focus:border-brand-cyan focus:outline-none"
              >
                {teams.map((t) => (
                  <option key={t.team_id} value={t.team_id}>
                    {t.name} ({t.abbreviation})
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div>
            <label className="block text-xs font-mono uppercase text-slate-400 mb-1">
              Promedio Estadístico Base (Stat Average)
            </label>
            <input
              type="number"
              step="0.01"
              min={0}
              required
              value={statAverage}
              onChange={(e) => setStatAverage(e.target.value)}
              placeholder="Ej. 282.40"
              className="w-full rounded-xl border border-slate-700 bg-surface-1 p-2.5 text-xs sm:text-sm font-mono text-white focus:border-brand-cyan focus:outline-none"
            />
            <span className="text-[10px] text-slate-500 mt-1 block">
              Utilizado por el algoritmo de Value Edge para proyectar ventajas matemáticas.
            </span>
          </div>

          <div className="pt-2 flex gap-3">
            <Button variant="secondary" size="md" onClick={onClose} className="flex-1">
              Cancelar
            </Button>
            <Button type="submit" variant="primary" size="md" isLoading={loading} className="flex-1">
              {isEditing ? 'Actualizar' : 'Guardar'}
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}
