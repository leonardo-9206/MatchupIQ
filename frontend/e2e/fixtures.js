import { test as base } from '@playwright/test';

// Same shape GET /api/tactics/*.php answers (TacticsController + HeatmapEngine)
export const LIVE_HEATMAP = {
  status: 'success',
  data: {
    player: { player_id: 3, name: 'Isiah Pacheco', position: 'RB' },
    zones: [
      { field_zone: 'left_end', attempts: 10, yards_gained: 40, success_rate: 40 },
      { field_zone: 'left_tackle', attempts: 20, yards_gained: 90, success_rate: 50 },
      { field_zone: 'middle', attempts: 99, yards_gained: 420, success_rate: 55 },
      { field_zone: 'right_tackle', attempts: 30, yards_gained: 150, success_rate: 60 },
      { field_zone: 'right_end', attempts: 15, yards_gained: 80, success_rate: 65 },
    ],
    summary: { total_attempts: 174 },
  },
};

export const FIXTURE_PROPS = {
  status: 'success',
  data: {
    props: [
      {
        prop_id: 1,
        sport_name: 'NFL',
        sport_slug: 'nfl',
        player_id: 1,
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
        odds_under: 1.85,
        american_odds: '+105',
        calculated_edge: 14.8,
        is_featured: true,
        streak_hits: '4/5',
        best_bookmaker: 'DraftKings',
        bookmakers_odds: [
          { name: 'DraftKings', line: 265.5, over: '+105', decimal: 2.05, is_best: true },
          { name: 'FanDuel', line: 265.5, over: '-110', decimal: 1.91, is_best: false },
        ],
        recent_games: [
          { game: 'vs BUF', value: 310, hit: true },
          { game: '@ BAL', value: 275, hit: true },
          { game: 'vs CIN', value: 240, hit: false },
        ],
      },
      {
        prop_id: 2,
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
        odds_over: 1.91,
        odds_under: 1.89,
        american_odds: '-110',
        calculated_edge: 12.3,
        is_featured: true,
        streak_hits: '5/5',
        best_bookmaker: 'FanDuel',
        bookmakers_odds: [{ name: 'FanDuel', line: 64.5, over: '+100', decimal: 2.0, is_best: true }],
        recent_games: [{ game: 'vs BUF', value: 82, hit: true }],
      },
      {
        prop_id: 3,
        sport_name: 'NFL',
        sport_slug: 'nfl',
        player_id: 2,
        player_name: 'Travis Kelce',
        player_position: 'TE',
        team_name: 'Kansas City Chiefs',
        team_abbreviation: 'KC',
        opponent_abbreviation: 'SF',
        opponent_rank: 15,
        bet_type: 'receiving_yards',
        line_over: 68.5,
        stat_average: 74.2,
        odds_over: 1.88,
        odds_under: 1.92,
        american_odds: '-114',
        calculated_edge: 10.9,
        is_featured: true,
        streak_hits: '4/5',
        best_bookmaker: 'BetMGM',
        bookmakers_odds: [{ name: 'BetMGM', line: 68.5, over: '-105', decimal: 1.95, is_best: true }],
        recent_games: [{ game: 'vs BUF', value: 89, hit: true }],
      },
      {
        prop_id: 5,
        sport_name: 'Liga MX',
        sport_slug: 'ligamx',
        player_id: 5,
        player_name: 'Henry Martín',
        player_position: 'ST',
        team_name: 'Club América',
        team_abbreviation: 'AME',
        opponent_abbreviation: 'CHIV',
        opponent_rank: 8,
        bet_type: 'shots_on_target',
        line_over: 1.5,
        stat_average: 2.1,
        odds_over: 2.1,
        odds_under: 1.72,
        american_odds: '+110',
        calculated_edge: 11.4,
        is_featured: true,
        streak_hits: '4/5',
        best_bookmaker: 'DraftKings',
        bookmakers_odds: [{ name: 'DraftKings', line: 1.5, over: '+110', decimal: 2.1, is_best: true }],
        recent_games: [],
      },
    ],
  },
};

function computeMetrics(bets) {
  let settledStaked = 0;
  let totalReturned = 0;
  let won = 0;
  let lost = 0;
  let pending = 0;
  let voided = 0;
  for (const b of bets) {
    const s = Number(b.stake_amount) || 0;
    const o = Number(b.taken_odds) || 1.9;
    if (b.status === 'won') {
      won++;
      settledStaked += s;
      totalReturned += s * o;
    } else if (b.status === 'lost') {
      lost++;
      settledStaked += s;
    } else if (b.status === 'pending') {
      pending++;
    } else if (b.status === 'void') {
      voided++;
      settledStaked += s;
      totalReturned += s;
    }
  }
  const finished = won + lost;
  const netProfit = totalReturned - settledStaked;
  return {
    total_bets: bets.length,
    settled_bets: finished,
    won_bets: won,
    lost_bets: lost,
    pending_bets: pending,
    void_bets: voided,
    win_rate: finished > 0 ? Number(((won / finished) * 100).toFixed(2)) : 0,
    total_staked: Number(settledStaked.toFixed(2)),
    total_returned: Number(totalReturned.toFixed(2)),
    net_profit: Number(netProfit.toFixed(2)),
    roi_percentage: settledStaked > 0 ? Number(((netProfit / settledStaked) * 100).toFixed(2)) : 0,
  };
}

/**
 * Installs a stateful mocked backend for localhost:8000 covering props, tactics, auth,
 * Bet Tracker CRUD, and Admin catalogs so all E2E suites run deterministically without MySQL.
 */
export const test = base.extend({
  backend: [async ({ page }, use) => {
    const tacticsResponses = new Map();
    let currentUser = null;
    let nextBetId = 100;
    let bets = [];

    let nextTeamId = 20;
    let teams = [
      { team_id: 1, sport_id: 1, sport_name: 'NFL', name: 'Kansas City Chiefs', abbreviation: 'KC', defensive_rank: 8 },
      { team_id: 2, sport_id: 2, sport_name: 'Liga MX', name: 'Club América', abbreviation: 'AME', defensive_rank: 5 },
    ];

    let nextPlayerId = 30;
    let players = [
      {
        player_id: 1,
        team_id: 1,
        name: 'Patrick Mahomes',
        position: 'QB',
        team_name: 'Kansas City Chiefs',
        team_abbreviation: 'KC',
        sport_name: 'NFL',
        stat_average: 282.4,
      },
      {
        player_id: 5,
        team_id: 2,
        name: 'Henry Martín',
        position: 'ST',
        team_name: 'Club América',
        team_abbreviation: 'AME',
        sport_name: 'Liga MX',
        stat_average: 2.1,
      },
    ];

    await page.route('http://localhost:8000/**', async (route) => {
      const req = route.request();
      const url = new URL(req.url());
      const path = url.pathname;
      const body = req.postDataJSON?.() || {};

      // Props endpoint with sport filtering
      if (path === '/api/props/index.php') {
        const sport = url.searchParams.get('sport');
        const list = sport
          ? FIXTURE_PROPS.data.props.filter((p) => p.sport_slug === sport)
          : FIXTURE_PROPS.data.props;
        return route.fulfill({ status: 200, json: { status: 'success', data: { props: list } } });
      }

      // Auth endpoints
      if (path === '/api/auth/me.php') {
        if (!currentUser) {
          return route.fulfill({ status: 401, json: { status: 'error', message: 'Unauthorized' } });
        }
        return route.fulfill({ status: 200, json: { status: 'success', data: { user: currentUser } } });
      }

      if (path === '/api/auth/register.php') {
        currentUser = {
          user_id: 50,
          full_name: body.full_name || 'Nuevo Usuario',
          email: body.email,
          role_id: 2,
          role_name: 'user',
        };
        return route.fulfill({ status: 201, json: { status: 'success', data: { user: currentUser } } });
      }

      if (path === '/api/auth/login.php') {
        const isAdminLogin = String(body.email || '').includes('admin');
        currentUser = {
          user_id: isAdminLogin ? 1 : 50,
          full_name: isAdminLogin ? 'Admin MatchupIQ' : 'Analista E2E',
          email: body.email,
          role_id: isAdminLogin ? 1 : 2,
          role_name: isAdminLogin ? 'admin' : 'user',
        };
        return route.fulfill({ status: 200, json: { status: 'success', data: { user: currentUser } } });
      }

      if (path === '/api/auth/logout.php') {
        currentUser = null;
        return route.fulfill({ status: 200, json: { status: 'success' } });
      }

      // Bet Tracker endpoints
      if (path.startsWith('/api/tracker/')) {
        if (!currentUser) {
          return route.fulfill({ status: 401, json: { status: 'error', message: 'Unauthorized' } });
        }
        if (path === '/api/tracker/index.php') {
          return route.fulfill({
            status: 200,
            json: { status: 'success', data: { bets, metrics: computeMetrics(bets) } },
          });
        }
        if (path === '/api/tracker/create.php') {
          const prop = FIXTURE_PROPS.data.props.find((p) => p.prop_id === Number(body.prop_id)) || FIXTURE_PROPS.data.props[0];
          const created = {
            bet_id: nextBetId++,
            user_id: currentUser.user_id,
            prop_id: prop.prop_id,
            player_name: prop.player_name,
            player_position: prop.player_position,
            team_abbreviation: prop.team_abbreviation,
            opponent_abbreviation: prop.opponent_abbreviation,
            bet_type: prop.bet_type,
            line_over: prop.line_over,
            bookmaker_name: body.bookmaker_name || prop.best_bookmaker,
            taken_odds: Number(body.taken_odds || prop.odds_over),
            stake_amount: Number(body.stake_amount || 100),
            status: 'pending',
            notes: body.notes || '',
            created_at: '2026-12-14 18:00:00',
          };
          bets = [created, ...bets];
          return route.fulfill({ status: 201, json: { status: 'success', data: { bet: created } } });
        }
        if (path === '/api/tracker/update.php') {
          const id = Number(body.bet_id);
          bets = bets.map((b) =>
            b.bet_id === id
              ? { ...b, status: body.status ?? b.status, notes: body.notes ?? b.notes }
              : b
          );
          const updated = bets.find((b) => b.bet_id === id);
          return route.fulfill({ status: 200, json: { status: 'success', data: { bet: updated } } });
        }
        if (path === '/api/tracker/delete.php') {
          const id = Number(url.searchParams.get('bet_id') || body.bet_id);
          bets = bets.filter((b) => b.bet_id !== id);
          return route.fulfill({ status: 200, json: { status: 'success' } });
        }
      }

      // Admin endpoints
      if (path.startsWith('/api/admin/')) {
        if (!currentUser || currentUser.role_name !== 'admin') {
          return route.fulfill({ status: 403, json: { status: 'error', message: 'Forbidden' } });
        }
        if (path === '/api/admin/stats.php') {
          return route.fulfill({
            status: 200,
            json: {
              status: 'success',
              data: {
                ping_ms: 4.2,
                counts: {
                  players: players.length,
                  teams: teams.length,
                  props: FIXTURE_PROPS.data.props.length,
                  users: 2,
                  player_game_logs: 45,
                  player_heatmaps: 15,
                },
              },
            },
          });
        }
        if (path === '/api/admin/teams/index.php') {
          return route.fulfill({ status: 200, json: { status: 'success', data: { teams } } });
        }
        if (path === '/api/admin/teams/create.php') {
          const team = {
            team_id: nextTeamId++,
            sport_id: Number(body.sport_id || 1),
            sport_name: Number(body.sport_id) === 2 ? 'Liga MX' : 'NFL',
            name: body.name,
            abbreviation: body.abbreviation,
            defensive_rank: Number(body.defensive_rank || 16),
          };
          teams = [...teams, team];
          return route.fulfill({ status: 201, json: { status: 'success', data: { team } } });
        }
        if (path === '/api/admin/teams/update.php') {
          const id = Number(body.team_id);
          teams = teams.map((t) =>
            t.team_id === id
              ? {
                  ...t,
                  name: body.name ?? t.name,
                  abbreviation: body.abbreviation ?? t.abbreviation,
                  sport_id: Number(body.sport_id ?? t.sport_id),
                  sport_name: Number(body.sport_id ?? t.sport_id) === 2 ? 'Liga MX' : 'NFL',
                  defensive_rank: Number(body.defensive_rank ?? t.defensive_rank),
                }
              : t
          );
          return route.fulfill({ status: 200, json: { status: 'success', data: { team: teams.find((t) => t.team_id === id) } } });
        }
        if (path === '/api/admin/teams/delete.php') {
          const id = Number(url.searchParams.get('id'));
          if (players.some((p) => p.team_id === id)) {
            return route.fulfill({ status: 409, json: { status: 'error', message: 'Cannot delete team with associated players.' } });
          }
          teams = teams.filter((t) => t.team_id !== id);
          return route.fulfill({ status: 200, json: { status: 'success' } });
        }
        if (path === '/api/admin/players/index.php') {
          return route.fulfill({ status: 200, json: { status: 'success', data: { players } } });
        }
        if (path === '/api/admin/players/create.php') {
          const team = teams.find((t) => t.team_id === Number(body.team_id)) || teams[0];
          const player = {
            player_id: nextPlayerId++,
            team_id: team.team_id,
            name: body.name,
            position: body.position,
            team_name: team.name,
            team_abbreviation: team.abbreviation,
            sport_name: team.sport_name,
            stat_average: Number(body.stat_average || 0),
          };
          players = [...players, player];
          return route.fulfill({ status: 201, json: { status: 'success', data: { player } } });
        }
        if (path === '/api/admin/players/update.php') {
          const id = Number(body.player_id);
          const team = teams.find((t) => t.team_id === Number(body.team_id));
          players = players.map((p) =>
            p.player_id === id
              ? {
                  ...p,
                  name: body.name ?? p.name,
                  position: body.position ?? p.position,
                  team_id: team ? team.team_id : p.team_id,
                  team_name: team ? team.name : p.team_name,
                  team_abbreviation: team ? team.abbreviation : p.team_abbreviation,
                  stat_average: Number(body.stat_average ?? p.stat_average),
                }
              : p
          );
          return route.fulfill({ status: 200, json: { status: 'success', data: { player: players.find((p) => p.player_id === id) } } });
        }
        if (path === '/api/admin/players/delete.php') {
          const id = Number(url.searchParams.get('id'));
          players = players.filter((p) => p.player_id !== id);
          return route.fulfill({ status: 200, json: { status: 'success' } });
        }
      }

      // Tactics endpoints (offline by default unless overridden in a test)
      const endpoint = path.split('/').pop();
      const fake = path.startsWith('/api/tactics/') && tacticsResponses.get(endpoint);
      if (fake) {
        return route.fulfill({ status: fake.status, json: fake.body });
      }
      return route.abort('connectionrefused');
    });

    await use({
      tactics: (endpoint, body, status = 200) => tacticsResponses.set(endpoint, { status, body }),
    });
  }, { auto: true }],
});

export { expect } from '@playwright/test';

/** Card of a prop in the "Picks Destacados" grid, found by the athlete's name. */
export function propCard(page, playerName) {
  return page.locator('div.group').filter({ has: page.getByRole('heading', { name: playerName, exact: true }) });
}
