import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import App from './App.jsx';

vi.mock('./services/propsService.js', () => ({
  USA_BOOKMAKERS: [
    { id: 1, name: 'DraftKings', code: 'draftkings', color: '#53d337' },
    { id: 2, name: 'FanDuel', code: 'fanduel', color: '#1493ff' },
    { id: 3, name: 'BetMGM', code: 'betmgm', color: '#c3a25b' },
    { id: 4, name: 'Caesars', code: 'caesars', color: '#257551' },
  ],
  getProps: vi.fn(),
}));

vi.mock('./services/authService.js', () => ({
  checkSession: vi.fn(),
  loginUser: vi.fn(),
  registerUser: vi.fn(),
  logoutUser: vi.fn(),
}));

vi.mock('./services/trackerService.js', () => ({
  getBets: vi.fn(),
  createBet: vi.fn(),
  updateBet: vi.fn(),
  deleteBet: vi.fn(),
  calculateTrackerMetrics: vi.fn(() => ({
    totalBets: 1,
    wonCount: 0,
    lostCount: 0,
    pendingCount: 1,
    voidCount: 0,
    winRate: '0.0',
    totalStaked: '0.00',
    totalProfit: '0.00',
    roi: '0.0',
    isProfitable: true,
  })),
}));

vi.mock('./services/adminService.js', () => ({
  refreshAdminOdds: vi.fn(),
  syncAdminEspn: vi.fn(),
  getAdminStats: vi.fn(),
}));

vi.mock('./services/catalogService.js', () => ({
  getTeams: vi.fn().mockResolvedValue({ success: true, teams: [] }),
  getPlayers: vi.fn().mockResolvedValue({ success: true, players: [] }),
  createTeam: vi.fn(),
  updateTeam: vi.fn(),
  deleteTeam: vi.fn(),
  createPlayer: vi.fn(),
  updatePlayer: vi.fn(),
  deletePlayer: vi.fn(),
}));

import { getProps } from './services/propsService.js';
import { checkSession, loginUser, logoutUser } from './services/authService.js';
import { getBets, createBet, updateBet, deleteBet } from './services/trackerService.js';
import { refreshAdminOdds, getAdminStats } from './services/adminService.js';
import { getTeams, getPlayers } from './services/catalogService.js';

const mockProps = [
  {
    prop_id: 1,
    sport_name: 'NFL',
    sport_slug: 'nfl',
    player_id: 3,
    player_name: 'Isiah Pacheco',
    player_position: 'RB',
    team_name: 'Kansas City Chiefs',
    team_abbreviation: 'KC',
    opponent_abbreviation: 'SF',
    opponent_rank: 12,
    bet_type: 'rushing_yards',
    line_over: 64.5,
    stat_average: 72.8,
    odds_over: 1.95,
    american_odds: '-105',
    calculated_edge: 12.3,
    is_featured: true,
    streak_hits: '4/5',
    best_bookmaker: 'DraftKings',
    bookmakers_odds: [{ name: 'DraftKings', line: 64.5, over: '-105', decimal: 1.95, is_best: true }],
    recent_games: [{ game: 'vs BUF', value: 78, hit: true }],
  },
  {
    prop_id: 2,
    sport_name: 'Liga MX',
    sport_slug: 'ligamx',
    player_id: 5,
    player_name: 'Henry Martín',
    player_position: 'ST',
    team_name: 'Club América',
    team_abbreviation: 'AME',
    opponent_abbreviation: 'GDL',
    opponent_rank: 10,
    bet_type: 'goals',
    line_over: 0.5,
    stat_average: 0.7,
    odds_over: 2.1,
    american_odds: '+110',
    calculated_edge: 8.1,
    is_featured: false,
    best_bookmaker: 'FanDuel',
    bookmakers_odds: [{ name: 'FanDuel', line: 0.5, over: '+110', decimal: 2.1, is_best: true }],
    recent_games: [],
  },
];

beforeEach(() => {
  vi.clearAllMocks();
  checkSession.mockResolvedValue({ isAuthenticated: false, user: null });
  getProps.mockResolvedValue({ success: true, source: 'backend', props: mockProps, error: null });
  getBets.mockResolvedValue({
    success: true,
    source: 'backend',
    bets: [
      {
        bet_id: 99,
        player_name: 'Isiah Pacheco',
        player_position: 'RB',
        team_abbreviation: 'KC',
        bet_type: 'rushing_yards',
        line_over: 64.5,
        bookmaker_name: 'DraftKings',
        stake_amount: 100,
        taken_odds: 1.95,
        status: 'pending',
        notes: 'Initial note',
        created_at: '2026-12-14',
      },
    ],
    metrics: null,
  });
  getAdminStats.mockResolvedValue({ success: true, data: { ping_ms: 2.1, counts: {} } });
  getTeams.mockResolvedValue({ success: true, teams: [] });
  getPlayers.mockResolvedValue({ success: true, players: [] });
});

describe('App integration flows', () => {
  it('loads dashboard unauthenticated without calling getBets, keeps fixed Todos count, and opens StatsDrawer', async () => {
    render(<App />);

    expect((await screen.findAllByText('Isiah Pacheco')).length).toBeGreaterThan(0);
    expect(getBets).not.toHaveBeenCalled();
    expect(screen.getByRole('button', { name: 'Todos (2)' })).toBeInTheDocument();

    // Switching sport keeps Todos (2) fixed
    getProps.mockResolvedValueOnce({ success: true, source: 'backend', props: [mockProps[0]], error: null });
    fireEvent.click(screen.getByRole('button', { name: /NFL/i }));
    await waitFor(() => expect(getProps).toHaveBeenCalledWith('nfl'));
    expect(screen.getByRole('button', { name: 'Todos (2)' })).toBeInTheDocument();

    // Search filter
    fireEvent.change(screen.getByPlaceholderText(/Buscar por jugador/i), { target: { value: 'acarreo' } });
    expect(screen.getAllByText('Isiah Pacheco').length).toBeGreaterThan(0);

    // Open StatsDrawer and try to add bet unauthenticated -> opens Login modal
    fireEvent.click(screen.getByRole('button', { name: /Estadísticas y Momios/i }));
    expect(screen.getByText('Agregar a Mis Apuestas')).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: /Agregar a Mis Apuestas/i }));
    expect(screen.getByRole('heading', { name: 'Iniciar Sesión' })).toBeInTheDocument();
    fireEvent.click(screen.getByLabelText('Cerrar ventana de autenticación'));

    // Open tactical heatmap modal and close it
    fireEvent.click(screen.getByRole('button', { name: /Mapa Táctico/i }));
    expect(screen.getByRole('dialog', { name: 'Mapa Táctico del Campo NFL' })).toBeInTheDocument();
    fireEvent.click(screen.getByLabelText('Cerrar mapa táctico'));

    // Bet Tracker tab unauthenticated shows login & register triggers
    fireEvent.click(screen.getByRole('button', { name: /Mis Apuestas/i }));
    expect(screen.getByText('Inicia sesión para acceder a Mis Apuestas')).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'Crear Cuenta' }));
    expect(screen.getByRole('heading', { name: 'Crear Cuenta' })).toBeInTheDocument();
    fireEvent.click(screen.getByLabelText('Cerrar ventana de autenticación'));
    fireEvent.click(screen.getByRole('button', { name: 'Iniciar Sesión' }));
    expect(screen.getByRole('heading', { name: 'Iniciar Sesión' })).toBeInTheDocument();
    fireEvent.click(screen.getByLabelText('Cerrar ventana de autenticación'));
  });

  it('shows retry error state when propsService fails', async () => {
    getProps.mockResolvedValueOnce({ success: false, source: 'error', props: [], error: 'Servidor caído' });

    render(<App />);

    expect(await screen.findByText('No se pudieron cargar las proposiciones')).toBeInTheDocument();
    expect(screen.getByText('Servidor caído')).toBeInTheDocument();

    getProps.mockResolvedValueOnce({ success: true, source: 'backend', props: mockProps, error: null });
    fireEvent.click(screen.getByRole('button', { name: 'Reintentar' }));
    expect((await screen.findAllByText('Isiah Pacheco')).length).toBeGreaterThan(0);
  });

  it('handles admin login, live odds refresh, Bet Tracker CRUD, and logout', async () => {
    const adminUser = { user_id: 1, full_name: 'Admin', email: 'admin@matchupiq.com', role_name: 'admin' };
    checkSession.mockResolvedValueOnce({ isAuthenticated: true, user: adminUser });
    refreshAdminOdds.mockResolvedValueOnce({ success: true, message: 'Cuotas actualizadas OK' });
    createBet.mockResolvedValueOnce({ success: true, bet: { bet_id: 100 } });
    updateBet.mockResolvedValue({ success: true, bet: { bet_id: 99, status: 'won' } });
    deleteBet.mockResolvedValueOnce({ success: true });
    logoutUser.mockResolvedValueOnce({ success: true });

    render(<App />);

    expect((await screen.findAllByText('Isiah Pacheco')).length).toBeGreaterThan(0);
    await waitFor(() => expect(getBets).toHaveBeenCalled());

    // Admin live odds refresh
    fireEvent.click(screen.getByRole('button', { name: /Actualizar Cuotas en Vivo/i }));
    expect(await screen.findByText('Cuotas actualizadas OK')).toBeInTheDocument();

    // Open Bet Tracker and exercise CRUD
    fireEvent.click(screen.getByRole('button', { name: /Mis Apuestas/i }));
    expect(await screen.findByText('Seguimiento Personal de Apuestas')).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Registrar Nueva Apuesta' }));
    fireEvent.click(screen.getByRole('button', { name: 'Guardar en Tracker' }));
    await waitFor(() => expect(createBet).toHaveBeenCalled());

    fireEvent.click(screen.getByTitle('Marcar como Ganada'));
    await waitFor(() => expect(updateBet).toHaveBeenCalledWith(99, { status: 'won', notes: 'Initial note' }));

    fireEvent.click(screen.getByTitle('Editar Notas'));
    fireEvent.change(screen.getByPlaceholderText('Escribe tus notas de análisis...'), { target: { value: 'Editada' } });
    fireEvent.click(screen.getByRole('button', { name: 'Guardar' }));
    await waitFor(() => expect(updateBet).toHaveBeenCalledWith(99, { status: 'pending', notes: 'Editada' }));

    fireEvent.click(screen.getByTitle('Eliminar Apuesta'));
    await waitFor(() => expect(deleteBet).toHaveBeenCalledWith(99));

    // Switch to Admin Panel, then logout -> redirects back to Dashboard
    fireEvent.click(screen.getByRole('button', { name: /Panel Admin/i }));
    expect(await screen.findByText('Panel de Administración de Catálogos')).toBeInTheDocument();

    fireEvent.click(screen.getByTitle('Cerrar Sesión'));
    await waitFor(() => expect(logoutUser).toHaveBeenCalled());
    expect(await screen.findByRole('heading', { name: /Proposiciones con Ventaja Matemática/i })).toBeInTheDocument();
  });

  it('allows logging in via AuthModal and switching to Catalog tab', async () => {
    loginUser.mockResolvedValueOnce({
      success: true,
      user: { user_id: 2, full_name: 'Ana', email: 'ana@test.com', role_name: 'user' },
    });

    render(<App />);
    await screen.findAllByText('Isiah Pacheco');

    fireEvent.click(screen.getByRole('button', { name: /Catálogo/i }));
    fireEvent.click(screen.getByRole('button', { name: /Ingresar/i }));
    fireEvent.change(screen.getByPlaceholderText('ejemplo@correo.com'), { target: { value: 'ana@test.com' } });
    fireEvent.change(screen.getByPlaceholderText('••••••••'), { target: { value: 'Secret123!' } });
    fireEvent.click(screen.getByRole('button', { name: 'Entrar a MatchupIQ' }));

    expect(await screen.findByText('Ana')).toBeInTheDocument();
  });
});
