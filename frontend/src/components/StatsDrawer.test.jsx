import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import StatsDrawer from './StatsDrawer.jsx';
import BookmakerOddsCard from './drawer/BookmakerOddsCard.jsx';
import DefensiveContextCard from './drawer/DefensiveContextCard.jsx';

const richProp = {
  prop_id: 7,
  sport_name: 'NFL',
  sport_slug: 'nfl',
  player_id: 3,
  player_name: 'Isiah Pacheco',
  player_position: 'RB',
  team_name: 'Kansas City Chiefs',
  team_abbreviation: 'KC',
  opponent_abbreviation: 'DAL',
  opponent_rank: 28,
  bet_type: 'rushing_yards',
  line_over: 64.5,
  odds_over: 1.95,
  american_odds: '-105',
  calculated_edge: 9.4,
  streak_hits: '4/5',
  best_bookmaker: 'DraftKings',
  bookmakers_odds: [
    { name: 'DraftKings', line: 64.5, over: '-105', decimal: 1.95, is_best: true },
    { name: 'FanDuel', line: 64.5, decimal: 1.91, is_best: false },
  ],
  recent_games: [
    { game: 'vs BUF', value: 78, hit: true },
    { game: '@ BAL', value: 52, hit: false },
  ],
};

describe('StatsDrawer and drawer cards', () => {
  it('returns null when closed or prop is missing', () => {
    const { container } = render(
      <StatsDrawer prop={richProp} isOpen={false} onClose={vi.fn()} onOpenHeatmap={vi.fn()} onAddBet={vi.fn()} />
    );
    expect(container.firstChild).toBeNull();
  });

  it('renders full analytics drawer and triggers heatmap, add bet, and close callbacks', () => {
    const onClose = vi.fn();
    const onOpenHeatmap = vi.fn();
    const onAddBet = vi.fn();

    render(
      <StatsDrawer
        prop={richProp}
        isOpen
        onClose={onClose}
        onOpenHeatmap={onOpenHeatmap}
        onAddBet={onAddBet}
      />
    );

    expect(screen.getByText('Isiah Pacheco')).toBeInTheDocument();
    expect(screen.getByText('+9.4% VENTAJA (+EV)')).toBeInTheDocument();
    expect(screen.getByText('★ Mejor Precio del Mercado')).toBeInTheDocument();
    expect(screen.getByText('4/5 Superadas')).toBeInTheDocument();
    expect(screen.getByText('78 ✓ SUPERÓ')).toBeInTheDocument();
    expect(screen.getByText('52 ✗ BAJO')).toBeInTheDocument();
    expect(screen.getByText(/unidad permisiva que concede alto volumen/)).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: /Ver Mapa Táctico/i }));
    expect(onOpenHeatmap).toHaveBeenCalledWith(3);

    fireEvent.click(screen.getByRole('button', { name: /Agregar a Mis Apuestas/i }));
    expect(onAddBet).toHaveBeenCalledWith(richProp);

    fireEvent.click(screen.getByRole('button', { name: /Cerrar panel de estadísticas/i }));
    expect(onClose).toHaveBeenCalledTimes(1);
  });

  it('renders clean empty states when bookmakers_odds, recent_games, and streak_hits are empty', () => {
    const minimalProp = {
      prop_id: 9,
      sport_name: 'Liga MX',
      sport_slug: 'ligamx',
      player_id: 5,
      player_name: 'Henry Martín',
      player_position: 'ST',
      team_name: 'Club América',
      team_abbreviation: 'AME',
      opponent_rank: 4,
      bet_type: 'goals',
      line_over: 0.5,
      odds_over: 2.1,
      calculated_edge: -3.2,
      streak_hits: null,
      bookmakers_odds: [],
      recent_games: [],
    };

    render(
      <StatsDrawer prop={minimalProp} isOpen onClose={vi.fn()} onOpenHeatmap={vi.fn()} onAddBet={vi.fn()} />
    );

    expect(screen.getByText('-3.2% VENTAJA (-EV)')).toBeInTheDocument();
    expect(screen.getByText('Sin cuotas comparativas disponibles para esta proposición.')).toBeInTheDocument();
    expect(screen.getByText('Sin historial reciente disponible para este jugador.')).toBeInTheDocument();
    expect(screen.queryByText(/Superadas$/)).not.toBeInTheDocument();
    expect(screen.getByText(/Registra cuota \+110/)).toBeInTheDocument();
    expect(screen.getByText(/unidad élite conteniendo el avance/)).toBeInTheDocument();
  });

  it('handles tough +EV matchup and null guards in drawer sub-cards', () => {
    expect(render(<BookmakerOddsCard bookmaker={null} />).container.firstChild).toBeNull();
    expect(render(<DefensiveContextCard prop={null} />).container.firstChild).toBeNull();

    render(
      <DefensiveContextCard
        prop={{ opponent_rank: 3, opponent_abbreviation: 'PIT', bet_type: 'passing_yards', calculated_edge: 5 }}
      />
    );
    expect(screen.getByText(/A pesar del emparejamiento defensivo exigente/)).toBeInTheDocument();

    render(
      <DefensiveContextCard
        prop={{ opponent_rank: 15, opponent_name: 'Rival', bet_type: 'passing_yards', calculated_edge: 1 }}
      />
    );
    expect(screen.getByText(/rendimiento de media tabla/)).toBeInTheDocument();
  });
});
