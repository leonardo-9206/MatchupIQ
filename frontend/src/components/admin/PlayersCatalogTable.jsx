import React from 'react';
import { Edit2, Trash2 } from 'lucide-react';

/**
 * Administrative catalog table for managing athletes (edit and delete actions).
 */
export default function PlayersCatalogTable({ players = [], onEditPlayer, onDeletePlayer }) {
  return (
    <div className="overflow-hidden rounded-2xl border border-slate-800 bg-[#0D1527] shadow-xl">
      <div className="overflow-x-auto">
        <table className="w-full text-left text-xs">
          <thead className="border-b border-slate-800 bg-[#070B16] font-mono text-[11px] uppercase tracking-wider text-slate-400">
            <tr>
              <th className="px-5 py-3.5">ID</th>
              <th className="px-5 py-3.5">Atleta</th>
              <th className="px-4 py-3.5">Posición</th>
              <th className="px-4 py-3.5">Equipo</th>
              <th className="px-4 py-3.5">Liga</th>
              <th className="px-4 py-3.5">Promedio Base</th>
              <th className="px-5 py-3.5 text-right">Acciones</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-800/80">
            {players.length === 0 ? (
              <tr>
                <td colSpan={7} className="px-5 py-10 text-center text-slate-400">
                  No se encontraron jugadores en el catálogo.
                </td>
              </tr>
            ) : (
              players.map((player) => (
                <tr key={player.player_id} className="hover:bg-[#131E35]/60 transition-colors">
                  <td className="px-5 py-3.5 font-mono text-slate-500">#{player.player_id}</td>
                  <td className="px-5 py-3.5 font-display text-sm font-bold text-white">
                    {player.name}
                  </td>
                  <td className="px-4 py-3.5 font-mono">
                    <span className="rounded bg-surface-1 border border-slate-800 px-2 py-0.5 text-slate-300 font-semibold">
                      {player.position}
                    </span>
                  </td>
                  <td className="px-4 py-3.5 text-slate-300 font-medium">
                    {player.team_name} ({player.team_abbreviation})
                  </td>
                  <td className="px-4 py-3.5 font-mono">
                    <span
                      className={`rounded px-2 py-0.5 text-[10px] font-bold ${
                        player.sport_name === 'NFL'
                          ? 'bg-sky-500/20 text-sky-400 border border-sky-500/30'
                          : 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                      }`}
                    >
                      {player.sport_name || 'NFL'}
                    </span>
                  </td>
                  <td className="px-4 py-3.5 font-mono text-brand-cyan font-bold">
                    {player.stat_average}
                  </td>
                  <td className="px-5 py-3.5 text-right space-x-1">
                    <button
                      type="button"
                      onClick={() => onEditPlayer(player)}
                      className="rounded-lg p-1.5 text-slate-400 hover:text-white hover:bg-surface-elevated transition-colors"
                      title="Editar Jugador"
                    >
                      <Edit2 className="h-4 w-4" />
                    </button>
                    <button
                      type="button"
                      onClick={() => onDeletePlayer(player.player_id)}
                      className="rounded-lg p-1.5 text-slate-400 hover:text-red-400 hover:bg-red-500/10 transition-colors"
                      title="Eliminar Jugador"
                    >
                      <Trash2 className="h-4 w-4" />
                    </button>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
