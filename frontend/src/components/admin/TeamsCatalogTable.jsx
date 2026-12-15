import React from 'react';
import { Edit2, Trash2 } from 'lucide-react';

/**
 * Administrative catalog table for managing sports teams (edit and delete actions).
 */
export default function TeamsCatalogTable({ teams = [], onEditTeam, onDeleteTeam }) {
  return (
    <div className="overflow-hidden rounded-2xl border border-slate-800 bg-[#0D1527] shadow-xl">
      <div className="overflow-x-auto">
        <table className="w-full text-left text-xs">
          <thead className="border-b border-slate-800 bg-[#070B16] font-mono text-[11px] uppercase tracking-wider text-slate-400">
            <tr>
              <th className="px-5 py-3.5">ID</th>
              <th className="px-5 py-3.5">Nombre del Club</th>
              <th className="px-4 py-3.5">Siglas</th>
              <th className="px-4 py-3.5">Liga</th>
              <th className="px-4 py-3.5">Ranking Defensivo</th>
              <th className="px-5 py-3.5 text-right">Acciones</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-800/80">
            {teams.length === 0 ? (
              <tr>
                <td colSpan={6} className="px-5 py-10 text-center text-slate-400">
                  No se encontraron equipos en el catálogo.
                </td>
              </tr>
            ) : (
              teams.map((team) => (
                <tr key={team.team_id} className="hover:bg-[#131E35]/60 transition-colors">
                  <td className="px-5 py-3.5 font-mono text-slate-500">#{team.team_id}</td>
                  <td className="px-5 py-3.5 font-display text-sm font-bold text-white">
                    {team.name}
                  </td>
                  <td className="px-4 py-3.5 font-mono text-brand-cyan font-bold">
                    {team.abbreviation}
                  </td>
                  <td className="px-4 py-3.5 font-mono">
                    <span
                      className={`rounded px-2 py-0.5 text-[10px] font-bold ${
                        team.sport_name === 'NFL'
                          ? 'bg-sky-500/20 text-sky-400 border border-sky-500/30'
                          : 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                      }`}
                    >
                      {team.sport_name}
                    </span>
                  </td>
                  <td className="px-4 py-3.5 font-mono">
                    <span className="rounded bg-surface-1 border border-slate-800 px-2 py-0.5 text-slate-300 font-semibold">
                      Ranking #{team.defensive_rank}
                    </span>
                  </td>
                  <td className="px-5 py-3.5 text-right space-x-1">
                    <button
                      type="button"
                      onClick={() => onEditTeam(team)}
                      className="rounded-lg p-1.5 text-slate-400 hover:text-white hover:bg-surface-elevated transition-colors"
                      title="Editar Equipo"
                    >
                      <Edit2 className="h-4 w-4" />
                    </button>
                    <button
                      type="button"
                      onClick={() => onDeleteTeam(team.team_id)}
                      className="rounded-lg p-1.5 text-slate-400 hover:text-red-400 hover:bg-red-500/10 transition-colors"
                      title="Eliminar Equipo"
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
