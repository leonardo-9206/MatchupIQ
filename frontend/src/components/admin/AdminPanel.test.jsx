import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import AdminPanelView from './AdminPanelView.jsx';
import PlayerModal from './PlayerModal.jsx';
import TeamModal from './TeamModal.jsx';

vi.mock('../../services/catalogService.js', () => ({
  getTeams: vi.fn(),
  createTeam: vi.fn(),
  updateTeam: vi.fn(),
  deleteTeam: vi.fn(),
  getPlayers: vi.fn(),
  createPlayer: vi.fn(),
  updatePlayer: vi.fn(),
  deletePlayer: vi.fn(),
}));

vi.mock('../../services/adminService.js', () => ({
  refreshAdminOdds: vi.fn(),
  syncAdminEspn: vi.fn(),
  getAdminStats: vi.fn(),
}));

import {
  getTeams,
  createTeam,
  updateTeam,
  deleteTeam,
  getPlayers,
  createPlayer,
  updatePlayer,
  deletePlayer,
} from '../../services/catalogService.js';
import { refreshAdminOdds, syncAdminEspn, getAdminStats } from '../../services/adminService.js';

const teamsFixture = [
  { team_id: 1, name: 'Kansas City Chiefs', abbreviation: 'KC', sport_id: 1, sport_name: 'NFL', defensive_rank: 8 },
  { team_id: 2, name: 'Club América', abbreviation: 'AME', sport_id: 2, sport_name: 'Liga MX', defensive_rank: 4 },
];

const playersFixture = [
  {
    player_id: 10,
    name: 'Patrick Mahomes',
    position: 'QB',
    team_id: 1,
    team_name: 'Kansas City Chiefs',
    team_abbreviation: 'KC',
    sport_name: 'NFL',
    stat_average: 282.4,
  },
  {
    player_id: 20,
    name: 'Henry Martín',
    position: 'ST',
    team_id: 2,
    team_name: 'Club América',
    team_abbreviation: 'AME',
    sport_name: 'Liga MX',
    stat_average: 0.7,
  },
];

beforeEach(() => {
  vi.clearAllMocks();
  getTeams.mockResolvedValue({ success: true, teams: teamsFixture });
  getPlayers.mockResolvedValue({ success: true, players: playersFixture });
  getAdminStats.mockResolvedValue({
    success: true,
    data: {
      ping_ms: 3.5,
      counts: { players: 2, teams: 2, props: 12, users: 4, player_game_logs: 50, player_heatmaps: 20 },
    },
  });
});

describe('AdminPanelView & Catalog Tables', () => {
  it('blocks non-admin users with RBAC screen without fetching admin APIs', () => {
    render(<AdminPanelView currentUser={{ role_name: 'user' }} isAdmin={false} />);

    expect(screen.getByText('Acceso Restringido')).toBeInTheDocument();
    expect(getTeams).not.toHaveBeenCalled();
    expect(getPlayers).not.toHaveBeenCalled();
    expect(getAdminStats).not.toHaveBeenCalled();
  });

  it('loads real KPIs, switches catalogs, filters rows, and runs Odds + ESPN sync', async () => {
    refreshAdminOdds.mockResolvedValueOnce({ success: true, message: 'Cuotas actualizadas' });
    syncAdminEspn.mockResolvedValueOnce({ success: false, message: 'ESPN timeout' });

    render(<AdminPanelView currentUser={{ email: 'admin@matchupiq.com', role_name: 'admin' }} isAdmin />);

    expect(await screen.findByText('Patrick Mahomes')).toBeInTheDocument();
    expect(screen.getByText('#6.0')).toBeInTheDocument();
    expect(screen.getByText('3.5 ms')).toBeInTheDocument();

    // Filter players
    const search = screen.getByPlaceholderText('Buscar en jugadores...');
    fireEvent.change(search, { target: { value: 'Henry' } });
    expect(screen.queryByText('Patrick Mahomes')).not.toBeInTheDocument();
    expect(screen.getByText('Henry Martín')).toBeInTheDocument();
    fireEvent.change(search, { target: { value: 'NoMatch' } });
    expect(screen.getByText('No se encontraron jugadores en el catálogo.')).toBeInTheDocument();
    fireEvent.change(search, { target: { value: '' } });

    // Switch to Teams catalog
    fireEvent.click(screen.getByRole('button', { name: /Catálogo de Equipos/i }));
    expect(screen.getByText('Kansas City Chiefs')).toBeInTheDocument();

    const teamSearch = screen.getByPlaceholderText('Buscar en equipos...');
    fireEvent.change(teamSearch, { target: { value: 'ZZZ' } });
    expect(screen.getByText('No se encontraron equipos en el catálogo.')).toBeInTheDocument();
    fireEvent.change(teamSearch, { target: { value: '' } });

    // Odds & ESPN sync actions
    fireEvent.click(screen.getByRole('button', { name: 'Actualizar Cuotas' }));
    expect(await screen.findByText('Cuotas actualizadas')).toBeInTheDocument();
    fireEvent.click(screen.getByLabelText('Cerrar notificación'));
    expect(screen.queryByText('Cuotas actualizadas')).not.toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Sincronizar ESPN' }));
    expect(await screen.findByRole('alert')).toHaveTextContent('ESPN timeout');
    fireEvent.click(screen.getByLabelText('Cerrar alerta'));
    expect(screen.queryByRole('alert')).not.toBeInTheDocument();
  });

  it('executes create/edit/delete for Players and Teams and displays 409 conflicts', async () => {
    vi.stubGlobal('confirm', vi.fn().mockReturnValue(true));
    createPlayer.mockResolvedValueOnce({ success: true, player: { player_id: 30 } });
    updatePlayer.mockResolvedValueOnce({ success: true, player: { player_id: 10 } });
    deletePlayer.mockResolvedValueOnce({ success: false, status: 409, message: 'Jugador con props activas' });
    createTeam.mockResolvedValueOnce({ success: true, team: { team_id: 3 } });
    updateTeam.mockResolvedValueOnce({ success: true, team: { team_id: 1 } });
    deleteTeam.mockResolvedValueOnce({ success: false, status: 409, message: 'Equipo con jugadores' });

    render(<AdminPanelView currentUser={{ role_name: 'admin' }} />);
    await screen.findByText('Patrick Mahomes');

    // Create player
    fireEvent.click(screen.getByRole('button', { name: 'Nuevo Jugador' }));
    fireEvent.change(screen.getByPlaceholderText('Ej. Patrick Mahomes'), { target: { value: 'Josh Allen' } });
    fireEvent.click(screen.getByRole('button', { name: 'Guardar' }));
    await waitFor(() => expect(createPlayer).toHaveBeenCalled());

    // Edit player (prefilled via useEffect)
    fireEvent.click(screen.getAllByTitle('Editar Jugador')[0]);
    expect(screen.getByDisplayValue('Patrick Mahomes')).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'Actualizar' }));
    await waitFor(() => expect(updatePlayer).toHaveBeenCalledWith(10, expect.objectContaining({ name: 'Patrick Mahomes' })));

    // Delete player -> 409 alert
    fireEvent.click(screen.getAllByTitle('Eliminar Jugador')[0]);
    expect(await screen.findByRole('alert')).toHaveTextContent('Jugador con props activas');

    // Switch to Teams: create, edit, delete
    fireEvent.click(screen.getByRole('button', { name: /Catálogo de Equipos/i }));
    fireEvent.click(screen.getByRole('button', { name: 'Nuevo Equipo' }));
    fireEvent.change(screen.getByPlaceholderText('Ej. Kansas City Chiefs'), { target: { value: 'Buffalo Bills' } });
    fireEvent.change(screen.getByPlaceholderText('KC'), { target: { value: 'buf' } });
    fireEvent.click(screen.getByRole('button', { name: 'Guardar' }));
    await waitFor(() => expect(createTeam).toHaveBeenCalledWith(expect.objectContaining({ abbreviation: 'BUF' })));

    fireEvent.click(screen.getAllByTitle('Editar Equipo')[0]);
    expect(screen.getByDisplayValue('Kansas City Chiefs')).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'Actualizar' }));
    await waitFor(() => expect(updateTeam).toHaveBeenCalledWith(1, expect.objectContaining({ abbreviation: 'KC' })));

    fireEvent.click(screen.getAllByTitle('Eliminar Equipo')[0]);
    expect(await screen.findByRole('alert')).toHaveTextContent('Equipo con jugadores');
  });

  it('surfaces error banner when initial admin APIs fail', async () => {
    getTeams.mockResolvedValueOnce({ success: false, message: 'No autorizado' });
    getPlayers.mockResolvedValueOnce({ success: false, message: 'Error jugadores' });
    getAdminStats.mockResolvedValueOnce({ success: false, message: 'Error stats' });

    render(<AdminPanelView currentUser={{ role_name: 'admin' }} isAdmin />);
    expect(await screen.findByRole('alert')).toHaveTextContent('No autorizado');
  });
});

describe('PlayerModal & TeamModal error handling', () => {
  it('keeps PlayerModal and TeamModal open and displays server error when onSave fails', async () => {
    const onSavePlayer = vi.fn().mockResolvedValue({ success: false, message: 'Stat inválido' });
    const onClose = vi.fn();

    const { unmount } = render(
      <PlayerModal isOpen onClose={onClose} player={playersFixture[0]} teams={teamsFixture} onSave={onSavePlayer} />
    );
    const selects = screen.getAllByRole('combobox');
    fireEvent.change(selects[0], { target: { value: 'WR' } });
    fireEvent.change(selects[1], { target: { value: '2' } });
    fireEvent.change(screen.getByPlaceholderText('Ej. 282.40'), { target: { value: '95.5' } });
    fireEvent.click(screen.getByRole('button', { name: 'Actualizar' }));
    expect(await screen.findByText('Stat inválido')).toBeInTheDocument();
    expect(onClose).not.toHaveBeenCalled();
    unmount();

    const onSaveTeam = vi.fn().mockResolvedValue({ success: false, message: 'Ranking inválido' });
    render(<TeamModal isOpen onClose={onClose} team={teamsFixture[0]} onSave={onSaveTeam} />);
    fireEvent.change(screen.getByRole('combobox'), { target: { value: '2' } });
    fireEvent.change(screen.getByDisplayValue('8'), { target: { value: '12' } });
    fireEvent.click(screen.getByRole('button', { name: 'Actualizar' }));
    expect(await screen.findByText('Ranking inválido')).toBeInTheDocument();
  });
});
