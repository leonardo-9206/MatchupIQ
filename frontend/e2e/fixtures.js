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

// Test fixture payload for GET /api/props/index.php so E2E tests remain self-contained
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
        bookmakers_odds: [{ name: 'DraftKings', line: 265.5, over: '+105', decimal: 2.05, is_best: true }],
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
      },
    ],
  },
};

/**
 * Every test gets a page where the PHP backend (localhost:8000) is faked:
 * - GET /api/props/index.php answers with FIXTURE_PROPS so the dashboard renders prop cards;
 * - tactics endpoints fail like an offline server by default (falling back to reference data);
 * - `backend.tactics(endpoint, response)` makes one tactics endpoint answer like the live API.
 */
export const test = base.extend({
  // auto: true installs the fake backend even in tests that don't ask for `backend`
  backend: [async ({ page }, use) => {
    const tacticsResponses = new Map();

    await page.route('http://localhost:8000/**', (route) => {
      const url = new URL(route.request().url());
      if (url.pathname === '/api/props/index.php') {
        return route.fulfill({ status: 200, json: FIXTURE_PROPS });
      }
      const endpoint = url.pathname.split('/').pop();
      const fake = url.pathname.startsWith('/api/tactics/') && tacticsResponses.get(endpoint);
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
