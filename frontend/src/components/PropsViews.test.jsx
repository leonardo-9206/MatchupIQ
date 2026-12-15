import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import FeaturedPropsGrid from './FeaturedPropsGrid.jsx';
import PropCard from './PropCard.jsx';
import PropsTableList from './PropsTableList.jsx';
import BookmakerCell from './props/BookmakerCell.jsx';

const sampleNflProp = {
  prop_id: 1,
  sport_name: 'NFL',
  sport_slug: 'nfl',
  player_id: 10,
  player_name: 'Patrick Mahomes',
  player_position: 'QB',
  team_name: 'Kansas City Chiefs',
  team_abbreviation: 'KC',
  opponent_abbreviation: 'SF',
  opponent_rank: 7,
  bet_type: 'passing_yards',
  line_over: 265.5,
  stat_average: 282.4,
  odds_over: 1.95,
  american_odds: '+105',
  calculated_edge: 12.5,
  is_featured: true,
  streak_hits: '4/5',
  best_bookmaker: 'DraftKings',
  bookmakers_odds: [
    { name: 'DraftKings', line: 265.5, over: '+105', decimal: 2.05, is_best: true },
    { name: 'FanDuel', line: 265.5, over: '-110', decimal: 1.91, is_best: false },
  ],
};

const sampleLigaMxProp = {
  prop_id: 2,
  sport_name: 'Liga MX',
  sport_slug: 'ligamx',
  player_id: 20,
  player_name: 'Henry Martín',
  player_position: 'ST',
  team_name: 'Club América',
  team_abbreviation: 'AME',
  opponent_abbreviation: 'GDL',
  opponent_rank: 12,
  bet_type: 'goals',
  line_over: 0.5,
  stat_average: 0.7,
  odds_over: 2.1,
  calculated_edge: -2.4,
  is_featured: false,
  best_bookmaker: 'BetMGM',
  bookmakers_odds: [{ name: 'BetMGM', line: 0.5, over: '+110', decimal: 2.1, is_best: true }],
};

describe('FeaturedPropsGrid & PropCard', () => {
  it('returns null when there are no featured props', () => {
    const { container } = render(
      <FeaturedPropsGrid props={[sampleLigaMxProp]} onOpenStats={vi.fn()} onOpenHeatmap={vi.fn()} />
    );
    expect(container.firstChild).toBeNull();
  });

  it('renders featured props and handles stats and tactical heatmap clicks', () => {
    const onOpenStats = vi.fn();
    const onOpenHeatmap = vi.fn();

    render(
      <FeaturedPropsGrid
        props={[sampleNflProp, sampleLigaMxProp]}
        onOpenStats={onOpenStats}
        onOpenHeatmap={onOpenHeatmap}
      />
    );

    expect(screen.getByText('Patrick Mahomes')).toBeInTheDocument();
    expect(screen.getByText('+12.5% VENTAJA')).toBeInTheDocument();
    expect(screen.getByText('Yardas por Pase')).toBeInTheDocument();
    expect(screen.getByText(/Cubierto en 4\/5/)).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: /Estadísticas y Momios/i }));
    expect(onOpenStats).toHaveBeenCalledWith(sampleNflProp);

    fireEvent.click(screen.getByRole('button', { name: /Mapa Táctico/i }));
    expect(onOpenHeatmap).toHaveBeenCalledWith(10);
  });

  it('renders Liga MX PropCard without heatmap button or positive edge badge', () => {
    render(<PropCard prop={sampleLigaMxProp} onOpenStats={vi.fn()} onOpenHeatmap={vi.fn()} />);

    expect(screen.getByText('Henry Martín')).toBeInTheDocument();
    expect(screen.getByText('Goles')).toBeInTheDocument();
    expect(screen.getByText('x2.1')).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: /Mapa Táctico/i })).not.toBeInTheDocument();
  });
});

describe('PropsTableList, PropTableRow & BookmakerCell', () => {
  it('renders empty search and empty sport states with retry button', () => {
    const onRetry = vi.fn();
    const { rerender } = render(
      <PropsTableList props={[]} onOpenStats={vi.fn()} searchQuery="NoExiste" selectedSport="all" onRetry={onRetry} />
    );
    expect(screen.getByText(/No se encontraron proposiciones que coincidan con "NoExiste"/)).toBeInTheDocument();

    rerender(
      <PropsTableList props={[]} onOpenStats={vi.fn()} searchQuery="" selectedSport="ligamx" onRetry={onRetry} />
    );
    expect(screen.getByText(/No hay proposiciones disponibles para Liga MX/)).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: /Actualizar catálogo/i }));
    expect(onRetry).toHaveBeenCalledTimes(1);

    rerender(<PropsTableList props={[]} onOpenStats={vi.fn()} searchQuery="" selectedSport="nfl" />);
    expect(screen.getByText(/para NFL/)).toBeInTheDocument();
  });

  it('renders rows with bookmaker comparison cells and opens stats on action click', () => {
    const onOpenStats = vi.fn();
    render(
      <PropsTableList props={[sampleNflProp, sampleLigaMxProp]} onOpenStats={onOpenStats} searchQuery="" />
    );

    expect(screen.getByText('Patrick Mahomes')).toBeInTheDocument();
    expect(screen.getByText('Henry Martín')).toBeInTheDocument();
    expect(screen.getByText('+105')).toBeInTheDocument();
    expect(screen.getByText('-2.4%')).toBeInTheDocument();

    const buttons = screen.getAllByRole('button', { name: /Ver Análisis/i });
    fireEvent.click(buttons[0]);
    expect(onOpenStats).toHaveBeenCalledWith(sampleNflProp);
  });

  it('renders placeholder dash when BookmakerCell has no odds', () => {
    render(<BookmakerCell odds={null} />);
    expect(screen.getByText('-')).toBeInTheDocument();
  });
});
