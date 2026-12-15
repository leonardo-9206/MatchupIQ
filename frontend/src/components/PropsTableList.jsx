import React from 'react';
import { Layers, RefreshCw } from 'lucide-react';
import Button from './common/Button.jsx';
import PropTableRow from './props/PropTableRow.jsx';

export default function PropsTableList({ props, onOpenStats, searchQuery, selectedSport = 'all', onRetry }) {
  return (
    <section className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      {/* Clean Section Header */}
      <div className="flex flex-col sm:flex-row sm:items-end justify-between mb-6 pb-3 border-b border-slate-800">
        <div>
          <div className="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-teal-400 mb-1 font-mono">
            <Layers className="h-3.5 w-3.5 text-teal-400" />
            <span>Monitoreo Integral de Mercados</span>
          </div>
          <h2 className="font-display text-2xl font-bold tracking-tight text-white sm:text-3xl">
            Catálogo de Proposiciones
          </h2>
        </div>
        <p className="text-xs sm:text-sm text-slate-400 font-sans mt-1 sm:mt-0">
          Cuotas comparativas en vivo entre las 4 casas autorizadas de Estados Unidos.
        </p>
      </div>

      {props.length === 0 ? (
        <div className="rounded-2xl border border-slate-800 bg-[#0D1527] p-12 text-center space-y-3">
          <p className="text-slate-400 text-sm">
            {searchQuery?.trim()
              ? `No se encontraron proposiciones que coincidan con "${searchQuery}".`
              : `No hay proposiciones disponibles para ${selectedSport === 'ligamx' ? 'Liga MX' : selectedSport === 'nfl' ? 'NFL' : 'esta selección'} en este momento.`}
          </p>
          {!searchQuery?.trim() && onRetry && (
            <Button variant="secondary" size="sm" icon={RefreshCw} onClick={onRetry}>
              <span>Actualizar catálogo</span>
            </Button>
          )}
        </div>
      ) : (
        <div className="overflow-hidden rounded-2xl border border-brand-cyan/20 bg-[#0D1527] shadow-xl">
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              {/* Table Header */}
              <thead className="border-b border-slate-800 bg-[#070B16] font-mono text-[11px] uppercase tracking-wider text-slate-400">
                <tr>
                  <th scope="col" className="px-4 py-3.5 sm:px-6">Jugador y Partido</th>
                  <th scope="col" className="px-4 py-3.5">Mercado</th>
                  <th scope="col" className="px-4 py-3.5 text-center">Línea Base</th>
                  <th scope="col" className="px-3 py-3.5 text-center text-[#53d337]">DraftKings</th>
                  <th scope="col" className="px-3 py-3.5 text-center text-[#1493ff]">FanDuel</th>
                  <th scope="col" className="px-3 py-3.5 text-center text-[#c3a25b]">BetMGM</th>
                  <th scope="col" className="px-3 py-3.5 text-center text-[#257551]">Caesars</th>
                  <th scope="col" className="px-4 py-3.5 text-center">Ventaja</th>
                  <th scope="col" className="px-4 py-3.5 text-right sm:px-6">Acción</th>
                </tr>
              </thead>

              {/* Table Body */}
              <tbody className="divide-y divide-slate-800/80 font-sans">
                {props.map((prop) => (
                  <PropTableRow
                    key={prop.prop_id}
                    prop={prop}
                    onOpenStats={onOpenStats}
                  />
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </section>
  );
}
