<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../services/OddsApiService.php';
require_once __DIR__ . '/../../services/EspnApiService.php';

final class TestableOddsApiService extends OddsApiService
{
    /** @var callable */
    private $curlHandler;

    public function __construct(PDO $db, callable $curlHandler)
    {
        parent::__construct($db);
        $this->curlHandler = $curlHandler;
    }

    protected function executeCurl(string $url): array
    {
        return ($this->curlHandler)($url);
    }
}

final class TestableEspnApiService extends EspnApiService
{
    /** @var callable */
    private $curlHandler;

    public function __construct(PDO $db, callable $curlHandler)
    {
        parent::__construct($db);
        $this->curlHandler = $curlHandler;
    }

    protected function executeCurl(string $url): array
    {
        return ($this->curlHandler)($url);
    }
}

final class ExternalApiServicesTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('ODDS_AUTO_FETCH');
    }

    public function testOddsApiServiceCacheHitDevLockStaleFallbackPositionGuardAndLiveProps(): void
    {
        $db = TestDbFactory::createSeededSqlite();
        putenv('ODDS_AUTO_FETCH=true');

        $capturedUrls = [];
        $fakeCurl = function (string $url) use (&$capturedUrls): array {
            $capturedUrls[] = $url;

            if (str_contains($url, '/sports/?')) {
                return ['success' => true, 'data' => [['key' => 'americanfootball_nfl', 'title' => 'NFL']]];
            }

            if (str_contains($url, '/events/ev100/odds')) {
                return [
                    'success' => true,
                    'data' => [
                        'id' => 'ev100',
                        'sport_key' => 'americanfootball_nfl',
                        'home_team' => 'Kansas City Chiefs',
                        'away_team' => 'San Francisco 49ers',
                        'commence_time' => '2026-12-22T20:00:00Z',
                        'bookmakers' => [
                            [
                                'title' => 'DraftKings',
                                'markets' => [
                                    [
                                        'key' => 'player_pass_yds',
                                        'outcomes' => [
                                            ['description' => 'Patrick Mahomes', 'name' => 'Over', 'point' => 270.5, 'price' => 1.95],
                                            ['description' => 'Patrick Mahomes', 'name' => 'Under', 'point' => 270.5, 'price' => 1.85],
                                            ['description' => 'Brock Purdy', 'name' => 'Over', 'point' => 245.5, 'price' => 1.92],
                                        ],
                                    ],
                                    // Position guard MUST skip QB rushing_yards so Mahomes never gets cross-stat edge
                                    [
                                        'key' => 'player_rush_yds',
                                        'outcomes' => [
                                            ['description' => 'Patrick Mahomes', 'name' => 'Over', 'point' => 18.5, 'price' => 1.91],
                                            ['description' => 'Isiah Pacheco', 'name' => 'Over', 'point' => 68.5, 'price' => 1.94],
                                        ],
                                    ],
                                    [
                                        'key' => 'player_reception_yds',
                                        'outcomes' => [
                                            ['description' => 'Travis Kelce', 'name' => 'Over', 'point' => 65.5, 'price' => 1.90],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ];
            }

            if (str_contains($url, '/events?')) {
                return ['success' => true, 'data' => [['id' => 'ev100', 'commence_time' => gmdate('Y-m-d\TH:i:s\Z', time() + 7200)]]];
            }

            // Standard /odds endpoint with h2h
            return [
                'success' => true,
                'requests_remaining' => '450',
                'data' => [
                    [
                        'id' => 'ev100',
                        'sport_key' => 'americanfootball_nfl',
                        'home_team' => 'Kansas City Chiefs',
                        'away_team' => 'San Francisco 49ers',
                        'commence_time' => '2026-12-22T20:00:00Z',
                        'bookmakers' => [
                            [
                                'title' => 'Caesars',
                                'markets' => [
                                    [
                                        'key' => 'h2h',
                                        'outcomes' => [
                                            ['name' => 'Kansas City Chiefs', 'price' => 1.75],
                                            ['name' => 'San Francisco 49ers', 'price' => 2.15],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
        };

        $service = new TestableOddsApiService($db, $fakeCurl);

        // 1. Cache hit from seeded odds_cache
        $hit = $service->getOdds('americanfootball_nfl', ['h2h'], false);
        $this->assertTrue($hit['success']);
        $this->assertSame('cache', $hit['source']);

        // 2. Force refresh hits external API, saves cache, and updates props
        $fresh = $service->getOdds('americanfootball_nfl', ['h2h'], true);
        $this->assertTrue($fresh['success']);
        $this->assertSame('external_api', $fresh['source']);

        // 3. Live player props sync verifies oddsFormat=decimal, away team QB included, and QB rushing_yards blocked
        $live = $service->syncAllLivePlayerProps('americanfootball_nfl');
        $this->assertGreaterThanOrEqual(1, $live['events_processed']);
        $this->assertTrue(
            count(array_filter($capturedUrls, fn($u) => str_contains($u, 'oddsFormat=decimal'))) > 0,
            'syncAllLivePlayerProps must include oddsFormat=decimal'
        );

        // Verify Mahomes has NO rushing_yards prop inserted (position guard worked!)
        $qbRushCount = (int) $db->query("SELECT COUNT(*) FROM props WHERE player_id = 1 AND bet_type = 'rushing_yards'")->fetchColumn();
        $this->assertSame(0, $qbRushCount);

        // Verify away team QB (Brock Purdy, player_id=4) DID get passing_yards prop inserted
        $awayQbPass = (int) $db->query("SELECT COUNT(*) FROM props WHERE player_id = 4 AND bet_type = 'passing_yards'")->fetchColumn();
        $this->assertGreaterThanOrEqual(1, $awayQbPass);

        // 3b. Test game-level totals market (updateExistingGameProps), new game insertion, Liga MX sport_id, fuzzy player match, and normalizeBetType
        $totalsAndNewGame = $service->syncOddsToProps([
            [
                'id' => 'ev-totals',
                'sport_key' => 'americanfootball_nfl',
                'home_team' => 'Kansas City Chiefs',
                'away_team' => 'San Francisco 49ers',
                'commence_time' => '2026-12-25T20:00:00Z',
                'bookmakers' => [
                    [
                        'title' => 'NewSportsbook',
                        'markets' => [
                            [
                                'key' => 'totals',
                                'outcomes' => [
                                    ['name' => 'Over', 'point' => 48.5, 'price' => 1.93],
                                    ['name' => 'Under', 'point' => 48.5, 'price' => 1.88],
                                ],
                            ],
                            [
                                'key' => 'player_receptions',
                                'outcomes' => [
                                    ['description' => 'Kelce', 'name' => 'Over', 'point' => 5.5, 'price' => 1.90],
                                ],
                            ],
                            [
                                'key' => 'player_pass_tds',
                                'outcomes' => [
                                    ['description' => 'Unknown Player XYZ', 'name' => 'Over', 'point' => 1.5, 'price' => 1.85],
                                ],
                            ],
                            [
                                'key' => 'spreads',
                                'outcomes' => [
                                    ['name' => 'Kansas City Chiefs', 'point' => -3.5, 'price' => 1.91],
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'DraftKings',
                        'markets' => [
                            [
                                'key' => 'totals',
                                'outcomes' => [
                                    ['name' => 'Over', 'point' => 49.5, 'price' => 1.94],
                                    ['name' => 'Under', 'point' => 49.5, 'price' => 1.87],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'ev-ligamx',
                'sport_key' => 'soccer_mexico_ligamx',
                'home_team' => 'Club America',
                'away_team' => 'Chivas Guadalajara',
                'commence_time' => '2026-12-26T20:00:00Z',
                'bookmakers' => [
                    [
                        'title' => 'BetMGM',
                        'markets' => [
                            [
                                'key' => 'player_goals',
                                'outcomes' => [
                                    ['description' => 'Henry Martin', 'name' => 'Over', 'point' => 0.5, 'price' => 2.15],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], 'americanfootball_nfl');
        $this->assertSame(2, $totalsAndNewGame['events_processed']);

        // Also test creating a brand-new game when no game exists for either team
        $db->exec("INSERT INTO teams (team_id, sport_id, name, abbreviation, defensive_rank) VALUES (10, 1, 'Buffalo Bills', 'BUF', 9), (11, 1, 'Baltimore Ravens', 'BAL', 6)");
        $db->exec("INSERT INTO players (player_id, team_id, name, position, stat_average) VALUES (10, 10, 'Josh Allen', 'QB', 260.0)");
        $newGameSync = $service->syncOddsToProps([
            [
                'id' => 'ev-new-game',
                'sport_key' => 'americanfootball_nfl',
                'home_team' => 'Baltimore Ravens',
                'away_team' => 'Buffalo Bills',
                'commence_time' => '2026-12-27T20:00:00Z',
                'bookmakers' => [
                    [
                        'title' => 'DraftKings',
                        'markets' => [
                            [
                                'key' => 'player_pass_yds',
                                'outcomes' => [
                                    ['description' => 'Josh Allen', 'name' => 'Over', 'point' => 245.5, 'price' => 1.91],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], 'americanfootball_nfl');
        $this->assertSame(1, $newGameSync['inserted']);

        // 4. getSports caches catalog
        $sports = $service->getSports(true);
        $this->assertSame('external_api', $sports['source']);
        $sportsCached = $service->getSports(false);
        $this->assertSame('cache', $sportsCached['source']);

        // 5. Dev lock (ODDS_AUTO_FETCH=false) returns stale cache without external call
        $db->exec("UPDATE odds_cache SET expires_at = '2020-01-01 00:00:00'");
        putenv('ODDS_AUTO_FETCH=false');
        $devLockedService = new TestableOddsApiService($db, fn() => ['success' => false, 'error' => 'Should not be called']);
        $devLock = $devLockedService->getOdds('americanfootball_nfl', ['h2h'], false);
        $this->assertSame('cache_dev_lock', $devLock['source']);

        // 6. Stale cache fallback when forceRefresh external API fails
        $failingService = new TestableOddsApiService($db, fn() => ['success' => false, 'error' => 'Timeout']);
        $staleFallback = $failingService->getOdds('americanfootball_nfl', ['h2h'], true);
        $this->assertSame('stale_cache_fallback', $staleFallback['source']);

        // 7. Pure API error when no cache exists for key
        $err = $failingService->getOdds('soccer_mexico_ligamx', ['h2h'], true);
        $this->assertFalse($err['success']);
        $this->assertSame('api_error', $err['source']);

        // 8. Purge expired cache deletes expired rows
        $purged = $service->purgeExpiredCache(1);
        $this->assertGreaterThanOrEqual(1, $purged);

        // 9. Additional edge cases: empty events, missing teams, fuzzy game match, getSports dev lock & error
        $this->assertSame(['updated' => 0, 'inserted' => 0, 'events_processed' => 0], $service->syncOddsToProps([]));
        $fuzzyAndSkip = $service->syncOddsToProps([
            'invalid-entry',
            ['home_team' => '', 'away_team' => ''],
            ['home_team' => 'Nonexistent Home', 'away_team' => 'Nonexistent Away'],
            [
                'sport_key' => 'americanfootball_nfl',
                'home_team' => 'Kansas City Chiefs',
                'away_team' => 'Unknown Visitor',
                'bookmakers' => [
                    ['title' => '', 'markets' => []],
                    ['title' => 'DraftKings', 'markets' => [['key' => 'h2h', 'outcomes' => []]]],
                ],
            ],
        ]);
        $this->assertSame(1, $fuzzyAndSkip['events_processed']);

        $devSports = $devLockedService->getSports(false);
        $this->assertSame('cache_dev_lock', $devSports['source']);

        $errSports = $failingService->getSports(true);
        $this->assertFalse($errSports['success']);

        $eventsFail = $failingService->syncAllLivePlayerProps('americanfootball_nfl');
        $this->assertSame(0, $eventsFail['events_processed']);

        // 10. Real executeCurl error handling against an unreachable local port (fast connection refused)
        putenv('ODDS_API_BASE_URL=http://127.0.0.1:1');
        $realCurlOdds = new OddsApiService($db);
        $curlErr = $realCurlOdds->getSports(true);
        $this->assertFalse($curlErr['success']);
        putenv('ODDS_API_BASE_URL');
    }

    public function testEspnApiServiceParsesLogsIngestsSyncsTeamsRankingsAndRosters(): void
    {
        $db = TestDbFactory::createSeededSqlite();

        $fakeCurl = function (string $url): array {
            if (str_contains($url, '/gamelog')) {
                return [
                    'success' => true,
                    'data' => [
                        'names' => ['completions', 'passingYards', 'rushingYards', 'receivingYards'],
                        'events' => [
                            'g1' => ['gameDate' => '2026-12-10T18:00Z', 'atVs' => 'vs', 'opponent' => ['abbreviation' => 'LAC']],
                            'g2' => ['gameDate' => '2026-12-03T18:00Z', 'atVs' => '@', 'opponent' => ['abbreviation' => 'DEN']],
                        ],
                        'seasonTypes' => [
                            [
                                'categories' => [
                                    [
                                        'events' => [
                                            ['eventId' => 'g1', 'stats' => ['24', '312', '12', '0']],
                                            ['eventId' => 'g2', 'stats' => ['21', '268', '8', '0']],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ];
            }

            if (str_contains($url, '/standings')) {
                return [
                    'success' => true,
                    'data' => [
                        'children' => [
                            [
                                'standings' => [
                                    'entries' => [
                                        ['team' => ['abbreviation' => 'KC'], 'stats' => [['name' => 'pointsAgainst', 'value' => 210]]],
                                        ['team' => ['abbreviation' => 'SF'], 'stats' => [['name' => 'pointsAgainst', 'value' => 240]]],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ];
            }

            if (str_contains($url, '/teams?limit=')) {
                return [
                    'success' => true,
                    'data' => [
                        'sports' => [[
                            'leagues' => [[
                                'teams' => [
                                    ['team' => ['id' => '12', 'displayName' => 'Kansas City Chiefs', 'abbreviation' => 'KC']],
                                    ['team' => ['id' => '2', 'displayName' => 'Buffalo Bills', 'abbreviation' => 'BUF']],
                                ],
                            ]],
                        ]],
                    ],
                ];
            }

            if (str_contains($url, '/roster')) {
                return [
                    'success' => true,
                    'data' => [
                        'athletes' => [
                            [
                                'items' => [
                                    ['id' => '3139477', 'fullName' => 'Patrick Mahomes', 'position' => ['abbreviation' => 'QB']],
                                ],
                            ],
                        ],
                    ],
                ];
            }

            if (str_contains($url, 'search/v2')) {
                if (str_contains($url, 'Ghost')) {
                    return ['success' => true, 'data' => ['results' => []]];
                }
                return [
                    'success' => true,
                    'data' => [
                        'results' => [
                            [
                                'contents' => [
                                    ['type' => 'player', 'link' => ['web' => 'https://www.espn.com/nfl/player/_/id/3918298/josh-allen']],
                                ],
                            ],
                        ],
                    ],
                ];
            }

            if (str_contains($url, '/athletes/3918298')) {
                return [
                    'success' => true,
                    'data' => [
                        'athlete' => [
                            'displayName' => 'Josh Allen',
                            'position' => ['abbreviation' => 'QB'],
                            'team' => ['abbreviation' => 'BUF', 'displayName' => 'Buffalo Bills'],
                        ],
                    ],
                ];
            }

            return ['success' => false, 'error' => 'Unhandled URL'];
        };

        $service = new TestableEspnApiService($db, $fakeCurl);

        // Normalize name
        $this->assertSame('patrick mahomes', $service->normalizePlayerName('Patrick Mahomes II'));
        $this->assertSame('devon achane', $service->normalizePlayerName("De'Von Achane Jr."));

        // Fetch & parse gamelog (including fallback stat index + empty cases)
        $raw = $service->fetchGamelog(3139477);
        $this->assertNotNull($raw);
        $parsed = $service->parseRecentLogs($raw, 'passingYards', 'passing_yards', 5);
        $this->assertCount(2, $parsed);
        $this->assertSame(312.0, $parsed[0]['stat_value']);
        $fallbackParsed = $service->parseRecentLogs($raw, 'passing', 'passing_yards', 5);
        $this->assertCount(2, $fallbackParsed);
        $this->assertSame([], $service->parseRecentLogs([], 'passingYards', 'passing_yards', 5));

        // Ingest logs for player 1 + empty guard
        $inserted = $service->ingestLogsForPlayer(1, $parsed);
        $this->assertSame(2, $inserted);
        $this->assertSame(0, $service->ingestLogsForPlayer(1, []));

        // Sync defensive rankings from ESPN standings (real ranking order: KC=1, SF=2)
        $ranks = $service->syncDefensiveRankings();
        $this->assertSame(2, $ranks['updated']);
        $kcRank = (int) $db->query("SELECT defensive_rank FROM teams WHERE abbreviation = 'KC'")->fetchColumn();
        $this->assertSame(1, $kcRank);

        // Sync NFL teams (returns abbreviation -> team_id map)
        $abbrMap = $service->syncNflTeams();
        $this->assertArrayHasKey('BUF', $abbrMap);
        $this->assertArrayHasKey('KC', $abbrMap);

        // Fetch roster map & search fallback
        $rosterMap = $service->fetchRosterMap();
        $this->assertArrayHasKey('patrick mahomes', $rosterMap);

        $fallback = $service->searchAthleteFallback('Josh Allen');
        $this->assertSame(3918298, $fallback['espn_id']);
        $this->assertNull($service->searchAthleteFallback('Ghost Player'));

        // Sync player list (existing, fallback-inserted, and unresolved)
        $syncList = $service->syncPlayerList(['Patrick Mahomes', 'Josh Allen', 'Ghost Player', '']);
        $this->assertTrue($syncList['success']);
        $this->assertSame(1, $syncList['updated']);
        $this->assertSame(1, $syncList['inserted']);
        $this->assertSame(1, $syncList['fallback_used']);
        $this->assertSame(['Ghost Player'], $syncList['unresolved']);

        // Sync all preset athletes (inserts missing SF/BUF/KC players, ingests logs, and recalculates real props)
        $presetResult = $service->syncAllPresetAthletes(5);
        $this->assertTrue($presetResult['success']);
        $this->assertGreaterThanOrEqual(4, $presetResult['athletes_synced']);
        $this->assertGreaterThanOrEqual(1, $presetResult['players_created']);
        $this->assertGreaterThanOrEqual(1, $presetResult['props_created']);

        // Test failing ESPN curl gracefully returns null / empty / error
        $failingEspn = new TestableEspnApiService($db, fn() => ['success' => false, 'error' => 'Down']);
        $this->assertNull($failingEspn->fetchGamelog(3139477));
        $this->assertSame([], $failingEspn->syncNflTeams());
        $this->assertSame([], $failingEspn->fetchRosterMap());
        $this->assertNull($failingEspn->searchAthleteFallback('Josh Allen'));
        $this->assertSame(0, $failingEspn->syncDefensiveRankings()['updated']);

        // Test empty standings payload and real executeCurl error handling against unreachable local port
        $emptyStandingsEspn = new TestableEspnApiService($db, fn() => ['success' => true, 'data' => ['children' => []]]);
        $this->assertFalse($emptyStandingsEspn->syncDefensiveRankings()['success']);

        $realEspn = new EspnApiService($db);
        $espnRef = new ReflectionMethod(EspnApiService::class, 'executeCurl');
        $espnRef->setAccessible(true);
        $realCurlResult = $espnRef->invoke($realEspn, 'http://127.0.0.1:1/unreachable');
        $this->assertFalse($realCurlResult['success']);
        $this->assertStringContainsString('cURL network error', $realCurlResult['error']);
    }
}
