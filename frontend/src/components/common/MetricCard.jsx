import React from 'react';

/**
 * Reusable Dark Mode KPI metric card for dashboard summaries (Bet Tracker & Admin Panel).
 */
export default function MetricCard({
  title,
  value,
  subtitle,
  icon: Icon,
  iconClassName = 'text-brand-cyan',
  valueClassName = 'text-white',
  subtitleClassName = 'text-slate-500',
  className = '',
}) {
  return (
    <div className={`rounded-2xl border border-slate-800 bg-[#0D1527] p-4 sm:p-5 ${className}`}>
      <div className="flex items-center justify-between text-xs text-slate-400 font-mono mb-1.5">
        <span>{title}</span>
        {Icon && <Icon className={`h-4 w-4 shrink-0 ${iconClassName}`} />}
      </div>
      <div className={`font-mono text-2xl sm:text-3xl font-black ${valueClassName}`}>
        {value}
      </div>
      {subtitle && (
        <p className={`text-[11px] mt-1 font-mono truncate ${subtitleClassName}`}>
          {subtitle}
        </p>
      )}
    </div>
  );
}
