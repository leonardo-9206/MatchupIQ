import { describe, it, expect, vi, beforeEach } from 'vitest';
import { getProps, USA_BOOKMAKERS } from './propsService.js';
import { checkSession, loginUser, registerUser, logoutUser } from './authService.js';
import {
  getBets,
  createBet,
  updateBet,
  deleteBet,
  calculateTrackerMetrics,
} from './trackerService.js';
import { refreshAdminOdds, syncAdminEspn, getAdminStats } from './adminService.js';
import {
  getTeams,
  createTeam,
  updateTeam,
  deleteTeam,
  getPlayers,
  createPlayer,
  updatePlayer,
  deletePlayer,
} from './catalogService.js';

const mockFetchJson = (status, body, ok = status >= 200 && status < 300) => {
  vi.stubGlobal(
    'fetch',
    vi.fn().mockResolvedValue({
      ok,
      status,
      json: async () => body,
    })
  );
};

const mockFetchBadJson = (status, ok = false) => {
  vi.stubGlobal(
    'fetch',
    vi.fn().mockResolvedValue({
      ok,
      status,
      json: async () => {
        throw new SyntaxError('Unexpected token');
      },
    })
  );
};

const mockFetchNetworkError = () => {
  vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Network failure')));
};

beforeEach(() => {
  localStorage.clear();
});

describe('propsService', () => {
  it('exports the 4 USA sportsbooks', () => {
    expect(USA_BOOKMAKERS).toHaveLength(4);
    expect(USA_BOOKMAKERS.map((b) => b.name)).toEqual(['DraftKings', 'FanDuel', 'BetMGM', 'Caesars']);
  });

  it('fetches all props and sport-filtered props cleanly', async () => {
    mockFetchJson(200, { status: 'success', data: { props: [{ prop_id: 1 }] } });
    const allRes = await getProps('all');
    expect(allRes).toEqual({ success: true, source: 'backend', props: [{ prop_id: 1 }], error: null });
    expect(fetch).toHaveBeenCalledWith(expect.stringMatching(/\/api\/props\/index\.php$/), expect.any(Object));

    mockFetchJson(200, { success: true, data: { props: [] } });
    const nflRes = await getProps('nfl');
    expect(nflRes).toEqual({ success: true, source: 'backend', props: [], error: null });
    expect(fetch).toHaveBeenCalledWith(expect.stringContaining('?sport=nfl'), expect.any(Object));
  });

  it('returns error object on non-OK HTTP response or network failure', async () => {
    mockFetchJson(500, { status: 'error', message: 'Server failure' });
    const errRes = await getProps();
    expect(errRes.success).toBe(false);
    expect(errRes.error).toBe('Server failure');

    mockFetchBadJson(502);
    const badJsonRes = await getProps();
    expect(badJsonRes.success).toBe(false);
    expect(badJsonRes.error).toContain('No se pudieron cargar');

    mockFetchNetworkError();
    const netRes = await getProps();
    expect(netRes.success).toBe(false);
    expect(netRes.source).toBe('error');
  });
});

describe('authService', () => {
  it('verifies active session and persists user in localStorage', async () => {
    const user = { user_id: 1, full_name: 'Admin', role_name: 'admin' };
    mockFetchJson(200, { status: 'success', data: { user } });

    const res = await checkSession();
    expect(res).toEqual({ isAuthenticated: true, user });
    expect(JSON.parse(localStorage.getItem('matchupiq_user'))).toEqual(user);
  });

  it('clears localStorage on 401, invalid 200 payload, or network failure', async () => {
    localStorage.setItem('matchupiq_user', JSON.stringify({ user_id: 99 }));
    mockFetchJson(401, { status: 'error', message: 'Unauthorized' });
    expect(await checkSession()).toEqual({ isAuthenticated: false, user: null });
    expect(localStorage.getItem('matchupiq_user')).toBeNull();

    localStorage.setItem('matchupiq_user', JSON.stringify({ user_id: 99 }));
    mockFetchBadJson(200, true);
    expect(await checkSession()).toEqual({ isAuthenticated: false, user: null });
    expect(localStorage.getItem('matchupiq_user')).toBeNull();

    localStorage.setItem('matchupiq_user', JSON.stringify({ user_id: 99 }));
    mockFetchNetworkError();
    expect(await checkSession()).toEqual({ isAuthenticated: false, user: null });
    expect(localStorage.getItem('matchupiq_user')).toBeNull();
  });

  it('handles login success, validation errors, and network failure', async () => {
    const user = { user_id: 2, email: 'a@b.com' };
    mockFetchJson(200, { status: 'success', data: { user } });
    expect(await loginUser('a@b.com', 'secret')).toEqual({ success: true, user });

    mockFetchJson(422, { errors: { email: ['Email requerido'] }, message: 'Invalid' });
    const valRes = await loginUser('', '');
    expect(valRes).toEqual({ success: false, status: 422, message: 'Email requerido' });

    mockFetchBadJson(401);
    const badRes = await loginUser('a@b.com', 'bad');
    expect(badRes.success).toBe(false);
    expect(badRes.message).toBe('Credenciales inválidas.');

    mockFetchNetworkError();
    const netRes = await loginUser('a@b.com', 'bad');
    expect(netRes.status).toBe(0);
  });

  it('handles register success, server errors, and network failure', async () => {
    const user = { user_id: 3, full_name: 'Ana' };
    mockFetchJson(201, { status: 'success', data: { user } });
    expect(await registerUser('Ana', 'ana@test.com', 'Password123!')).toEqual({ success: true, user });

    mockFetchJson(409, { message: 'Email already exists' });
    expect(await registerUser('Ana', 'ana@test.com', 'Password123!')).toEqual({
      success: false,
      status: 409,
      message: 'Email already exists',
    });

    mockFetchNetworkError();
    expect((await registerUser('Ana', 'ana@test.com', 'x')).status).toBe(0);
  });

  it('clears localStorage on logout even when network fails', async () => {
    localStorage.setItem('matchupiq_user', '{}');
    mockFetchJson(200, { status: 'success' });
    expect(await logoutUser()).toEqual({ success: true });
    expect(localStorage.getItem('matchupiq_user')).toBeNull();

    localStorage.setItem('matchupiq_user', '{}');
    mockFetchNetworkError();
    expect(await logoutUser()).toEqual({ success: true });
    expect(localStorage.getItem('matchupiq_user')).toBeNull();
  });
});

describe('trackerService', () => {
  it('fetches bets and metrics, and propagates HTTP/network errors', async () => {
    mockFetchJson(200, { status: 'success', data: { bets: [{ bet_id: 1 }], metrics: { total_bets: 1 } } });
    expect(await getBets()).toEqual({
      success: true,
      source: 'backend',
      bets: [{ bet_id: 1 }],
      metrics: { total_bets: 1 },
    });

    mockFetchJson(401, { message: 'Auth required' });
    const unauth = await getBets();
    expect(unauth.success).toBe(false);
    expect(unauth.status).toBe(401);

    mockFetchNetworkError();
    const net = await getBets();
    expect(net.status).toBe(0);
  });

  it('creates, updates, and deletes bets with bet_id param + JSON body', async () => {
    mockFetchJson(201, { status: 'success', data: { bet: { bet_id: 10 } } });
    expect(await createBet({ prop_id: 1, taken_odds: 1.9, stake_amount: 100 })).toEqual({
      success: true,
      bet: { bet_id: 10 },
    });

    mockFetchJson(422, { errors: { stake_amount: ['Must be >= 1'] } });
    expect((await createBet({})).message).toBe('Must be >= 1');

    mockFetchNetworkError();
    expect((await createBet({})).status).toBe(0);

    mockFetchJson(200, { status: 'success', data: { bet: { bet_id: 10, status: 'won' } } });
    expect(await updateBet(10, { status: 'won' })).toEqual({ success: true, bet: { bet_id: 10, status: 'won' } });

    mockFetchJson(404, { message: 'Bet not found.' });
    expect((await updateBet(10, { status: 'won' })).status).toBe(404);

    mockFetchNetworkError();
    expect((await updateBet(10, { status: 'won' })).status).toBe(0);

    mockFetchJson(200, { status: 'success' });
    expect(await deleteBet(10)).toEqual({ success: true });
    expect(fetch).toHaveBeenCalledWith(
      expect.stringContaining('/api/tracker/delete.php?bet_id=10'),
      expect.objectContaining({ method: 'DELETE', body: JSON.stringify({ bet_id: 10 }) })
    );

    mockFetchJson(404, { message: 'Bet not found.' });
    expect((await deleteBet(999)).status).toBe(404);

    mockFetchNetworkError();
    expect((await deleteBet(999)).status).toBe(0);
  });

  it('calculates tracker metrics from backend metrics or locally excluding pending stakes', () => {
    const fromBackend = calculateTrackerMetrics([], {
      total_bets: 5,
      won_bets: 3,
      lost_bets: 1,
      pending_bets: 1,
      void_bets: 0,
      win_rate: 75,
      total_staked: 400,
      net_profit: 185,
      roi_percentage: 46.25,
    });
    expect(fromBackend).toMatchObject({
      totalBets: 5,
      wonCount: 3,
      winRate: '75.0',
      totalProfit: '185.00',
      roi: '46.3',
      isProfitable: true,
    });

    const local = calculateTrackerMetrics([
      { status: 'won', stake_amount: 100, taken_odds: 2.0 },
      { status: 'lost', stake_amount: 50, taken_odds: 1.9 },
      { status: 'pending', stake_amount: 500, taken_odds: 2.5 },
      { status: 'void', stake_amount: 50, taken_odds: 1.9 },
    ]);
    // Settled staked: 100 + 50 + 50 = 200; Returned: 200 + 0 + 50 = 250; Profit: +50; ROI: 25.0%
    expect(local).toEqual({
      totalBets: 4,
      wonCount: 1,
      lostCount: 1,
      pendingCount: 1,
      voidCount: 1,
      winRate: '50.0',
      totalStaked: '200.00',
      totalProfit: '50.00',
      roi: '25.0',
      isProfitable: true,
    });

    const empty = calculateTrackerMetrics([]);
    expect(empty.winRate).toBe('0.0');
    expect(empty.roi).toBe('0.0');
  });
});

describe('adminService', () => {
  it('handles refreshAdminOdds success, HTTP error, and network error', async () => {
    mockFetchJson(200, { status: 'success', message: 'Synced', data: { count: 10 } });
    expect(await refreshAdminOdds()).toEqual({ success: true, message: 'Synced', data: { count: 10 } });

    mockFetchJson(403, { message: 'Forbidden' });
    expect(await refreshAdminOdds()).toEqual({ success: false, message: 'Forbidden', status: 403 });

    mockFetchNetworkError();
    expect((await refreshAdminOdds()).status).toBe(0);
  });

  it('handles syncAdminEspn success, HTTP error, and network error', async () => {
    mockFetchJson(200, { success: true, data: { synced: 5 } });
    expect((await syncAdminEspn()).success).toBe(true);

    mockFetchJson(500, { message: 'ESPN down' });
    expect(await syncAdminEspn()).toEqual({ success: false, message: 'ESPN down', status: 500 });

    mockFetchNetworkError();
    expect((await syncAdminEspn()).status).toBe(0);
  });

  it('handles getAdminStats success, HTTP error, and network error', async () => {
    mockFetchJson(200, { status: 'success', data: { ping_ms: 4.2 } });
    expect(await getAdminStats()).toEqual({ success: true, data: { ping_ms: 4.2 } });

    mockFetchJson(403, { message: 'Admin only' });
    expect(await getAdminStats()).toEqual({ success: false, message: 'Admin only', status: 403 });

    mockFetchNetworkError();
    expect((await getAdminStats()).status).toBe(0);
  });
});

describe('catalogService', () => {
  it('executes Teams CRUD and surfaces HTTP/network errors', async () => {
    mockFetchJson(200, { status: 'success', data: { teams: [{ team_id: 1, name: 'Chiefs' }] } });
    expect((await getTeams()).teams).toHaveLength(1);
    mockFetchJson(403, { message: 'Forbidden' });
    expect((await getTeams()).status).toBe(403);
    mockFetchNetworkError();
    expect((await getTeams()).status).toBe(0);

    mockFetchJson(201, { status: 'success', data: { team: { team_id: 2 } } });
    expect((await createTeam({ name: 'Bills' })).success).toBe(true);
    mockFetchJson(422, { errors: { name: ['Too short'] } });
    expect((await createTeam({ name: 'A' })).message).toBe('Too short');
    mockFetchNetworkError();
    expect((await createTeam({})).status).toBe(0);

    mockFetchJson(200, { status: 'success', data: { team: { team_id: 2 } } });
    expect((await updateTeam(2, { name: 'Buffalo' })).success).toBe(true);
    mockFetchJson(404, { message: 'Team not found' });
    expect((await updateTeam(99, {})).status).toBe(404);
    mockFetchNetworkError();
    expect((await updateTeam(99, {})).status).toBe(0);

    mockFetchJson(200, { status: 'success' });
    expect((await deleteTeam(2)).success).toBe(true);
    mockFetchJson(409, { message: 'Team has players' });
    expect(await deleteTeam(1)).toEqual({ success: false, status: 409, message: 'Team has players' });
    mockFetchNetworkError();
    expect((await deleteTeam(1)).status).toBe(0);
  });

  it('executes Players CRUD and surfaces HTTP/network errors', async () => {
    mockFetchJson(200, { status: 'success', data: { players: [{ player_id: 1 }] } });
    expect((await getPlayers()).players).toHaveLength(1);
    mockFetchJson(403, { message: 'Forbidden' });
    expect((await getPlayers()).status).toBe(403);
    mockFetchNetworkError();
    expect((await getPlayers()).status).toBe(0);

    mockFetchJson(201, { status: 'success', data: { player: { player_id: 10 } } });
    expect((await createPlayer({ name: 'Josh Allen' })).success).toBe(true);
    mockFetchJson(422, { message: 'Invalid team_id' });
    expect((await createPlayer({})).status).toBe(422);
    mockFetchNetworkError();
    expect((await createPlayer({})).status).toBe(0);

    mockFetchJson(200, { status: 'success', data: { player: { player_id: 10 } } });
    expect((await updatePlayer(10, { name: 'Josh' })).success).toBe(true);
    mockFetchJson(404, { message: 'Not found' });
    expect((await updatePlayer(99, {})).status).toBe(404);
    mockFetchNetworkError();
    expect((await updatePlayer(99, {})).status).toBe(0);

    mockFetchJson(200, { status: 'success' });
    expect((await deletePlayer(10)).success).toBe(true);
    mockFetchJson(409, { message: 'Player has props' });
    expect((await deletePlayer(1)).status).toBe(409);
    mockFetchNetworkError();
    expect((await deletePlayer(1)).status).toBe(0);
  });
});
