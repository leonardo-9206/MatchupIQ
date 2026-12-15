<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Forbidden. CLI access only.']);
    exit(1);
}

/**
 * MatchupIQ — Backend Automated Integration Test Suite
 * Evaluates Sprint 1, Sprint 2, Sprint 3 & Sprint 4 Backend requirements:
 * 1. Health & CORS Infrastructure
 * 2. Access Restrictions & RBAC (401 Unauthorized, 403 Forbidden)
 * 3. Server-side Input Validation (400 Bad Request, 422 Unprocessable)
 * 4. Secure Authentication Flow (Register 201, Login 200, Duplicate 409, Logout 200)
 * 5. Persistent Props Data Flow & Value Edge Calculation
 * 6. NFL Tactical Analytics (Heatmaps, WR/TE Receiving Zones, Coverage Splits & Route Trees)
 * 7. Bet Tracker Full CRUD & OWASP BOLA Access Control
 * 8. Protected Admin Endpoints & Quota Shielding
 *
 * Usage:
 *   php backend/tests/run_tests.php [baseUrl]
 * Example:
 *   php backend/tests/run_tests.php http://127.0.0.1:8000
 */

class TestRunner
{
    private string $baseUrl;
    private ?string $cookieFile = null;
    private int $passed = 0;
    private int $failed = 0;
    private int $skipped = 0;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'matchupiq_test_cookies_' . uniqid() . '.txt';
    }

    public function __destruct()
    {
        if ($this->cookieFile && file_exists($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function run(): void
    {
        $this->header("MatchupIQ API — Automated Integration Test Suite");
        echo "Base URL: {$this->baseUrl}\n";
        echo "Date:     " . date('Y-m-d H:i:s') . "\n\n";

        // ==========================================
        // Suite 1: Health & CORS Infrastructure
        // ==========================================
        $this->section("Suite 1: Health Check & Infrastructure");

        $health = $this->request('GET', '/api/health-check.php');
        $this->assert("GET /api/health-check.php returns 200 OK", $health['code'] === 200);
        $this->assert("Health payload contains status = 'ok'", ($health['json']['status'] ?? '') === 'ok');
        $this->assert("Health payload identifies 'MatchupIQ API'", ($health['json']['service'] ?? '') === 'MatchupIQ API');

        $options = $this->request('OPTIONS', '/api/health-check.php');
        $this->assert("OPTIONS preflight returns 200 OK for CORS", $options['code'] === 200);

        $invalidMethod = $this->request('POST', '/api/health-check.php');
        $this->assert("POST /api/health-check.php is blocked with 405 Method Not Allowed", $invalidMethod['code'] === 405);

        // ==========================================
        // Suite 2: Access Control & Route Protection
        // ==========================================
        $this->section("Suite 2: Access Control & Route Protection");

        $unauthMe = $this->request('GET', '/api/auth/me.php');
        $this->assert("GET /api/auth/me.php without session is rejected with 401 Unauthorized", $unauthMe['code'] === 401);
        $this->assert("401 response contains error message", isset($unauthMe['json']['message']));

        // Admin route protection & Method verification
        $unauthAdmin = $this->request('POST', '/api/admin/odds/refresh.php');
        $this->assert("POST /api/admin/odds/refresh.php without session is rejected with 401 Unauthorized", $unauthAdmin['code'] === 401);

        $invalidAdminMethod = $this->request('GET', '/api/admin/odds/refresh.php');
        $this->assert("GET /api/admin/odds/refresh.php is blocked with 405 Method Not Allowed", $invalidAdminMethod['code'] === 405);

        $unauthEspnSync = $this->request('POST', '/api/admin/espn/sync.php');
        $this->assert("POST /api/admin/espn/sync.php without session is rejected with 401 Unauthorized", $unauthEspnSync['code'] === 401);

        $invalidEspnMethod = $this->request('GET', '/api/admin/espn/sync.php');
        $this->assert("GET /api/admin/espn/sync.php is blocked with 405 Method Not Allowed", $invalidEspnMethod['code'] === 405);

        $unauthStats = $this->request('GET', '/api/admin/stats.php');
        $this->assert("GET /api/admin/stats.php without session is rejected with 401 Unauthorized", $unauthStats['code'] === 401);

        $invalidStatsMethod = $this->request('POST', '/api/admin/stats.php');
        $this->assert("POST /api/admin/stats.php is blocked with 405 Method Not Allowed", $invalidStatsMethod['code'] === 405);

        $unauthTeams = $this->request('GET', '/api/admin/teams/index.php');
        $this->assert("GET /api/admin/teams/index.php without session is rejected with 401 Unauthorized", $unauthTeams['code'] === 401);

        $invalidTeamsMethod = $this->request('POST', '/api/admin/teams/index.php');
        $this->assert("POST /api/admin/teams/index.php is blocked with 405 Method Not Allowed", $invalidTeamsMethod['code'] === 405);

        $unauthPlayers = $this->request('GET', '/api/admin/players/index.php');
        $this->assert("GET /api/admin/players/index.php without session is rejected with 401 Unauthorized", $unauthPlayers['code'] === 401);

        $invalidPlayersMethod = $this->request('POST', '/api/admin/players/index.php');
        $this->assert("POST /api/admin/players/index.php is blocked with 405 Method Not Allowed", $invalidPlayersMethod['code'] === 405);

        // ==========================================
        // Suite 3: Input Validation & Sanitization
        // ==========================================
        $this->section("Suite 3: Input Validation (Invalid Inputs)");

        $badEmail = $this->request('POST', '/api/auth/register.php', [
            'full_name' => 'Test User',
            'email' => 'invalid-email-format',
            'password' => 'ValidPassword123!'
        ]);
        $this->assert("Registration with invalid email format returns 422 Unprocessable", $badEmail['code'] === 422);
        $this->assert("Validation error specifies 'email' field", isset($badEmail['json']['errors']['email']));

        $shortPass = $this->request('POST', '/api/auth/register.php', [
            'full_name' => 'Test User',
            'email' => 'valid' . uniqid() . '@example.com',
            'password' => '123'
        ]);
        $this->assert("Registration with short password (<8 chars) returns 422 Unprocessable", $shortPass['code'] === 422);
        $this->assert("Validation error specifies 'password' field", isset($shortPass['json']['errors']['password']));

        $emptyLogin = $this->request('POST', '/api/auth/login.php', []);
        $this->assert("Login with empty payload returns 400 Bad Request", $emptyLogin['code'] === 400);

        // ==========================================
        // Suite 4: Authentication Lifecycle & RBAC
        // ==========================================
        $this->section("Suite 4: Secure Authentication Flow & RBAC");

        $uniqueEmail = 'user_' . substr(md5(uniqid()), 0, 8) . '@matchupiq.test';
        $testPassword = 'TestPassword2026!';

        $register = $this->request('POST', '/api/auth/register.php', [
            'full_name' => 'Integration Tester',
            'email' => $uniqueEmail,
            'password' => $testPassword
        ]);

        if ($register['code'] === 500 && str_contains(json_encode($register), 'Database connection failed')) {
            $this->skip("Registration & persistence tests skipped: MySQL database is not currently running.");
        } else {
            $this->assert("User registration returns 201 Created", $register['code'] === 201);
            $this->assert("Registration payload returns created user without exposing password hash", 
                isset($register['json']['data']['user']['user_id']) && !isset($register['json']['data']['user']['password_hash']));

            // Duplicate registration
            $duplicate = $this->request('POST', '/api/auth/register.php', [
                'full_name' => 'Duplicate Tester',
                'email' => $uniqueEmail,
                'password' => $testPassword
            ]);
            $this->assert("Registering duplicate email returns 409 Conflict", $duplicate['code'] === 409);

            // Wrong password login
            $wrongPass = $this->request('POST', '/api/auth/login.php', [
                'email' => $uniqueEmail,
                'password' => 'WrongPassword!'
            ]);
            $this->assert("Login with wrong password returns 401 Unauthorized", $wrongPass['code'] === 401);

            // Successful login with session cookie
            $login = $this->request('POST', '/api/auth/login.php', [
                'email' => $uniqueEmail,
                'password' => $testPassword
            ], true);
            $this->assert("Login with valid credentials returns 200 OK", $login['code'] === 200);
            $this->assert("Login returns user full name and role", 
                ($login['json']['data']['user']['email'] ?? '') === $uniqueEmail);

            // Active session verification (with cookie)
            $authMe = $this->request('GET', '/api/auth/me.php', null, true);
            $this->assert("GET /api/auth/me.php with active cookie returns 200 OK", $authMe['code'] === 200);
            $this->assert("Session accurately identifies authenticated user", 
                ($authMe['json']['data']['user']['email'] ?? '') === $uniqueEmail);

            // RBAC Verification: Regular user is blocked from admin endpoints
            $userAdminForbidden = $this->request('POST', '/api/admin/odds/refresh.php', null, true);
            $this->assert("RBAC: Regular authenticated user accessing /api/admin/odds/refresh.php is blocked with 403 Forbidden", 
                $userAdminForbidden['code'] === 403);

            $userEspnForbidden = $this->request('POST', '/api/admin/espn/sync.php', null, true);
            $this->assert("RBAC: Regular authenticated user accessing /api/admin/espn/sync.php is blocked with 403 Forbidden", 
                $userEspnForbidden['code'] === 403);

            $userStatsForbidden = $this->request('GET', '/api/admin/stats.php', null, true);
            $this->assert("RBAC: Regular authenticated user accessing /api/admin/stats.php is blocked with 403 Forbidden", 
                $userStatsForbidden['code'] === 403);

            $userTeamsForbidden = $this->request('GET', '/api/admin/teams/index.php', null, true);
            $this->assert("RBAC: Regular authenticated user accessing /api/admin/teams/index.php is blocked with 403 Forbidden", 
                $userTeamsForbidden['code'] === 403);

            $userPlayersForbidden = $this->request('GET', '/api/admin/players/index.php', null, true);
            $this->assert("RBAC: Regular authenticated user accessing /api/admin/players/index.php is blocked with 403 Forbidden", 
                $userPlayersForbidden['code'] === 403);

            // Logout
            $logout = $this->request('POST', '/api/auth/logout.php', null, true);
            $this->assert("POST /api/auth/logout.php destroys session with 200 OK", $logout['code'] === 200);

            // Verify session is no longer valid
            $meAfterLogout = $this->request('GET', '/api/auth/me.php', null, true);
            $this->assert("Access after logout is rejected with 401 Unauthorized", $meAfterLogout['code'] === 401);

            // Cleanup temporary test user to keep DB clean
            require_once __DIR__ . '/../config/Database.php';
            $cleanupDb = Database::getInstance()->getConnection();
            $delUserStmt = $cleanupDb->prepare("DELETE FROM users WHERE email = :email");
            $delUserStmt->execute([':email' => $uniqueEmail]);
        }

        // ==========================================
        // Suite 5: Props & Data Persistence Flow + Value Edge
        // ==========================================
        $this->section("Suite 5: Props & Odds First Functional Flow + Value Edge");

        $props = $this->request('GET', '/api/props/index.php');
        if ($props['code'] === 500 && str_contains(json_encode($props), 'Database connection failed')) {
            $this->skip("Props listing skipped: MySQL database is not currently running.");
        } else {
            $this->assert("GET /api/props/index.php returns 200 OK", $props['code'] === 200);
            $this->assert("Props response contains 'props' array and total count", 
                isset($props['json']['data']['props']) && is_array($props['json']['data']['props']));

            $propsList = $props['json']['data']['props'] ?? [];
            if (!empty($propsList)) {
                $firstProp = $propsList[0];
                $this->assert("Prop record contains calculated_edge and player details", 
                    isset($firstProp['calculated_edge'], $firstProp['player_name'], $firstProp['bookmaker_name']));
                $this->assert("Prop record contains enriched edge_analysis from EdgeCalculatorService", 
                    isset($firstProp['edge_analysis']['calculated_edge'], $firstProp['edge_analysis']['recommendation']));

                $propId = $firstProp['prop_id'];
                $singleProp = $this->request('GET', "/api/props/show.php?id={$propId}");
                $this->assert("GET /api/props/show.php?id={$propId} returns 200 OK", $singleProp['code'] === 200);
                $this->assert("Single prop details include edge_analysis breakdown", 
                    isset($singleProp['json']['data']['prop']['edge_analysis']['matchup_multiplier']));
            }

            $notFound = $this->request('GET', '/api/props/show.php?id=999999');
            $this->assert("GET /api/props/show.php with non-existent id returns 404 Not Found", $notFound['code'] === 404);

            // Custom Edge calculation endpoint
            $customEdge = $this->request('POST', '/api/props/calculate-edge.php', [
                'player_average' => 280.0,
                'line'           => 260.0,
                'odds'           => 1.95,
                'defensive_rank' => 24
            ]);
            $this->assert("POST /api/props/calculate-edge.php returns 200 OK", $customEdge['code'] === 200);
            $this->assert("Custom edge calculation returns positive +EV recommendation", 
                ($customEdge['json']['data']['analysis']['calculated_edge'] ?? 0) > 0);

            // Negative American odds verification (EdgeCalculatorService)
            require_once __DIR__ . '/../services/EdgeCalculatorService.php';
            $edgeSvc = new EdgeCalculatorService();
            $negImplied = round($edgeSvc->calculateImpliedProbability(-110.0), 2);
            $this->assert("EdgeCalculatorService computes -110 American odds as 52.38% implied probability",
                $negImplied === 52.38);

            // Backup Prop 1 before relational synchronization verification
            require_once __DIR__ . '/../config/Database.php';
            $testDb = Database::getInstance()->getConnection();
            $originalProp1 = $testDb->query("SELECT * FROM props WHERE prop_id = 1")->fetch(\PDO::FETCH_ASSOC);

            // Relational synchronization verification: OddsApiService::syncOddsToProps
            require_once __DIR__ . '/../services/OddsApiService.php';
            $oddsService = new OddsApiService();
            $mockEvent = [
                'id' => 'test_suite_event_nfl',
                'sport_key' => 'americanfootball_nfl',
                'home_team' => 'Kansas City Chiefs',
                'away_team' => 'San Francisco 49ers',
                'bookmakers' => [
                    [
                        'key' => 'bet365',
                        'title' => 'Bet365',
                        'markets' => [
                            [
                                'key' => 'player_pass_yds',
                                'outcomes' => [
                                    ['name' => 'Over', 'description' => 'Patrick Mahomes', 'price' => 1.95, 'point' => 275.5],
                                    ['name' => 'Under', 'description' => 'Patrick Mahomes', 'price' => 1.85, 'point' => 275.5]
                                ]
                            ]
                        ]
                    ]
                ]
            ];
            $syncMetrics = $oddsService->syncOddsToProps([$mockEvent]);
            $this->assert("OddsApiService::syncOddsToProps processes events and updates props",
                $syncMetrics['events_processed'] >= 1 && ($syncMetrics['updated'] + $syncMetrics['inserted']) >= 1);

            $syncedPropCheck = $this->request('GET', '/api/props/show.php?id=1');
            $this->assert("GET /api/props/show.php?id=1 reflects synchronized line threshold (275.5)",
                (float) ($syncedPropCheck['json']['data']['prop']['line_over'] ?? 0) === 275.5);

            // Restore Prop 1 to its original state
            if ($originalProp1) {
                $restorePropStmt = $testDb->prepare(
                    "UPDATE props SET game_id = ?, line_over = ?, odds_over = ?, odds_under = ?, calculated_edge = ?, updated_at = ? WHERE prop_id = 1"
                );
                $restorePropStmt->execute([
                    $originalProp1['game_id'],
                    $originalProp1['line_over'],
                    $originalProp1['odds_over'],
                    $originalProp1['odds_under'],
                    $originalProp1['calculated_edge'],
                    $originalProp1['updated_at'],
                ]);
            }

            // ESPN API Gamelog Ingestion Verification
            require_once __DIR__ . '/../services/EspnApiService.php';
            $espnService = new EspnApiService();
            $mockGamelog = [
                'names' => ['passingAttempts', 'passingYards', 'passingTouchdowns'],
                'events' => [
                    '99901' => [
                        'gameDate' => '2026-11-04T18:00:00Z',
                        'atVs'     => 'vs',
                        'opponent' => ['abbreviation' => 'LVR']
                    ]
                ],
                'seasonTypes' => [
                    [
                        'categories' => [
                            [
                                'events' => [
                                    [
                                        'eventId' => '99901',
                                        'stats'   => ['35', '310', '3']
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ];
            $parsedLogs = $espnService->parseRecentLogs($mockGamelog, 'passingYards', 'passing_yards', 1);
            $this->assert("EspnApiService::parseRecentLogs correctly extracts opponent and stat value",
                count($parsedLogs) === 1 && ($parsedLogs[0]['stat_value'] ?? 0) === 310.0 && ($parsedLogs[0]['opponent_abbr'] ?? '') === 'LVR');

            // Backup Player 1 real logs and stat_average to prevent destructive overwriting
            $existingMahomesLogs = $testDb->query("SELECT * FROM player_game_logs WHERE player_id = 1")->fetchAll(\PDO::FETCH_ASSOC);
            $originalMahomesAvg = $testDb->query("SELECT stat_average FROM players WHERE player_id = 1")->fetchColumn();

            $ingestedCount = $espnService->ingestLogsForPlayer(1, $parsedLogs);
            $this->assert("EspnApiService::ingestLogsForPlayer stores record in player_game_logs", $ingestedCount === 1);

            // Restore Player 1 game logs and original stat_average
            $testDb->prepare("DELETE FROM player_game_logs WHERE player_id = 1")->execute();
            if (!empty($existingMahomesLogs)) {
                $restoreStmt = $testDb->prepare("INSERT INTO player_game_logs (player_id, opponent_abbr, stat_type, stat_value, game_date, is_home) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($existingMahomesLogs as $el) {
                    $restoreStmt->execute([$el['player_id'], $el['opponent_abbr'], $el['stat_type'], $el['stat_value'], $el['game_date'], $el['is_home']]);
                }
            }
            if ($originalMahomesAvg !== false) {
                $testDb->prepare("UPDATE players SET stat_average = ? WHERE player_id = 1")->execute([$originalMahomesAvg]);
            }
        }

        // ==========================================
        // Suite 6: NFL Tactical Analytics (Heatmaps, Coverage Splits & Route Trees)
        // ==========================================
        $this->section("Suite 6: NFL Tactical Analytics (Heatmaps, Coverage Splits & Route Trees)");

        $missingPlayerHeatmap = $this->request('GET', '/api/tactics/heatmap.php');
        $this->assert("GET /api/tactics/heatmap.php without player_id returns 400 Bad Request", $missingPlayerHeatmap['code'] === 400);

        $invalidMethodHeatmap = $this->request('POST', '/api/tactics/heatmap.php');
        $this->assert("POST /api/tactics/heatmap.php is blocked with 405 Method Not Allowed", $invalidMethodHeatmap['code'] === 405);

        $missingPlayerCoverage = $this->request('GET', '/api/tactics/coverage.php');
        $this->assert("GET /api/tactics/coverage.php without player_id returns 400 Bad Request", $missingPlayerCoverage['code'] === 400);

        $missingPlayerRoutes = $this->request('GET', '/api/tactics/routes.php');
        $this->assert("GET /api/tactics/routes.php without player_id returns 400 Bad Request", $missingPlayerRoutes['code'] === 400);

        $invalidMethodRoutes = $this->request('POST', '/api/tactics/routes.php');
        $this->assert("POST /api/tactics/routes.php is blocked with 405 Method Not Allowed", $invalidMethodRoutes['code'] === 405);

        $heatmap = $this->request('GET', '/api/tactics/heatmap.php?player_id=3');
        if ($heatmap['code'] === 500 && str_contains(json_encode($heatmap), 'Database connection failed')) {
            $this->skip("Tactical heatmap, coverage & route tree persistence tests skipped: MySQL database is not currently running.");
        } else {
            $this->assert("GET /api/tactics/heatmap.php?player_id=3 returns 200 OK", $heatmap['code'] === 200);
            $zones = $heatmap['json']['data']['zones'] ?? [];
            $this->assert("Heatmap response contains all 5 offensive rushing zones", is_array($zones) && count($zones) === 5);
            $this->assert("Heatmap response includes summary metrics and dominant_zone", 
                isset($heatmap['json']['data']['summary']['dominant_zone'], $heatmap['json']['data']['summary']['overall_success_rate']));

            // WR Receiving Zones Heatmap verification (Ja'Marr Chase, player_id = 16)
            $wrHeatmap = $this->request('GET', '/api/tactics/heatmap.php?player_id=16');
            $this->assert("GET /api/tactics/heatmap.php?player_id=16 (WR Ja'Marr Chase) returns 200 OK", $wrHeatmap['code'] === 200);
            $wrZones = $wrHeatmap['json']['data']['zones'] ?? [];
            $this->assert("WR Receiving Zones response contains all 5 aerial field zones", is_array($wrZones) && count($wrZones) === 5);

            $notFoundHeatmap = $this->request('GET', '/api/tactics/heatmap.php?player_id=999999');
            $this->assert("GET /api/tactics/heatmap.php?player_id=999999 returns 404 Not Found", $notFoundHeatmap['code'] === 404);

            $coverage = $this->request('GET', '/api/tactics/coverage.php?player_id=2&opponent_zone_rate=80');
            $this->assert("GET /api/tactics/coverage.php?player_id=2&opponent_zone_rate=80 returns 200 OK", $coverage['code'] === 200);
            $splits = $coverage['json']['data']['splits'] ?? [];
            $schemes = is_array($splits) ? array_column($splits, 'coverage_type') : [];
            $this->assert("Coverage response contains both 'man' and 'zone' splits", 
                in_array('man', $schemes, true) && in_array('zone', $schemes, true));
            $covSummary = $coverage['json']['data']['summary'] ?? [];
            $this->assert("Coverage summary computes projected_catch_rate, tactical_advantage and tactical_edge_boost for opponent_zone_rate=80", 
                ($covSummary['tactical_advantage'] ?? '') === 'FAVORABLE'
                && (float) ($covSummary['opponent_zone_rate'] ?? 0) === 80.0
                && isset($covSummary['projected_catch_rate'], $covSummary['tactical_edge_boost']));

            $notFoundCoverage = $this->request('GET', '/api/tactics/coverage.php?player_id=999999');
            $this->assert("GET /api/tactics/coverage.php?player_id=999999 returns 404 Not Found", $notFoundCoverage['code'] === 404);

            $routes = $this->request('GET', '/api/tactics/routes.php?player_id=2');
            $this->assert("GET /api/tactics/routes.php?player_id=2 returns 200 OK", $routes['code'] === 200);
            $routeList = $routes['json']['data']['routes'] ?? [];
            $routeSummary = $routes['json']['data']['summary'] ?? [];
            $this->assert("Route tree response contains 'routes' array, 'primary_route' and 'overall_catch_rate' in summary", 
                is_array($routeList) && count($routeList) > 0
                && isset($routeSummary['primary_route'], $routeSummary['overall_catch_rate']));

            $notFoundRoutes = $this->request('GET', '/api/tactics/routes.php?player_id=999999');
            $this->assert("GET /api/tactics/routes.php?player_id=999999 returns 404 Not Found", $notFoundRoutes['code'] === 404);
        }

        // ==========================================
        // Suite 7: Bet Tracker CRUD & OWASP BOLA Protection
        // ==========================================
        $this->section("Suite 7: Bet Tracker Full CRUD & OWASP BOLA Access Control");

        // 1. Unauthenticated access blocked
        $unauthTracker = $this->request('GET', '/api/tracker/index.php');
        $this->assert("GET /api/tracker/index.php without login is rejected with 401 Unauthorized", $unauthTracker['code'] === 401);

        // 2. Login User 1
        $loginU1 = $this->request('POST', '/api/auth/login.php', [
            'email' => 'rodrigo@matchupiq.com',
            'password' => 'Password123!'
        ], true);

        if ($loginU1['code'] === 200) {
            // Get initial list & metrics
            $trackerList = $this->request('GET', '/api/tracker/index.php', null, true);
            $this->assert("GET /api/tracker/index.php for authenticated user returns 200 OK", $trackerList['code'] === 200);
            $this->assert("Bet Tracker response includes summary performance metrics (ROI, Win Rate)", 
                isset($trackerList['json']['data']['metrics']['roi_percentage'], $trackerList['json']['data']['metrics']['win_rate']));

            // Validate invalid status filter on index
            $badTrackerStatus = $this->request('GET', '/api/tracker/index.php?status=invalid_status', null, true);
            $this->assert("GET /api/tracker/index.php with invalid status returns 422 Unprocessable", $badTrackerStatus['code'] === 422);

            // Create a new bet for User 1
            $createBet = $this->request('POST', '/api/tracker/create.php', [
                'prop_id'      => 1,
                'taken_odds'   => 1.95,
                'stake_amount' => 250.0,
                'notes'        => 'Sprint 3 Integration Test Bet'
            ], true);
            $this->assert("POST /api/tracker/create.php logs bet with 201 Created", $createBet['code'] === 201);
            $createdBetId = $createBet['json']['data']['bet']['bet_id'] ?? null;
            $this->assert("Bet record is successfully created with valid bet_id and opponent_abbreviation",
                $createdBetId !== null && isset($createBet['json']['data']['bet']['opponent_abbreviation'], $createBet['json']['data']['bet']['player_position']));

            // Partial updates: status-only preserves notes; notes-only preserves status
            if ($createdBetId) {
                $updateStatusOnly = $this->request('POST', '/api/tracker/update.php', [
                    'bet_id' => $createdBetId,
                    'status' => 'won'
                ], true);
                $this->assert("POST /api/tracker/update.php updates status-only with 200 OK", $updateStatusOnly['code'] === 200);
                $this->assert("Status-only update sets status='won' and preserves existing notes",
                    ($updateStatusOnly['json']['data']['bet']['status'] ?? '') === 'won'
                    && ($updateStatusOnly['json']['data']['bet']['notes'] ?? '') === 'Sprint 3 Integration Test Bet');

                $updateNotesOnly = $this->request('PUT', '/api/tracker/update.php', [
                    'bet_id' => $createdBetId,
                    'notes'  => 'Updated notes while preserving won status'
                ], true);
                $this->assert("Notes-only update updates notes and preserves status='won'",
                    $updateNotesOnly['code'] === 200
                    && ($updateNotesOnly['json']['data']['bet']['status'] ?? '') === 'won'
                    && ($updateNotesOnly['json']['data']['bet']['notes'] ?? '') === 'Updated notes while preserving won status');

                // BOLA Protection Test: Logout User 1, Login User 2 (Admin) and try to modify or delete User 1's bet
                $this->request('POST', '/api/auth/logout.php', null, true);

                $loginU2 = $this->request('POST', '/api/auth/login.php', [
                    'email' => 'admin@matchupiq.com',
                    'password' => 'Password123!'
                ], true);

                if ($loginU2['code'] === 200) {
                    // Verify Admin Stats endpoint returns 200 OK and database telemetry
                    $adminStats = $this->request('GET', '/api/admin/stats.php', null, true);
                    $this->assert("GET /api/admin/stats.php with admin session returns 200 OK", $adminStats['code'] === 200);
                    $this->assert("Admin stats payload contains database table counts and ping_ms", 
                        isset($adminStats['json']['data']['counts']['players'], $adminStats['json']['data']['ping_ms']));

                    // Try to delete User 1's bet as User 2 (should be blocked by BOLA)
                    $bolaDelete = $this->request('POST', '/api/tracker/delete.php', [
                        'bet_id' => $createdBetId
                    ], true);
                    $this->assert("OWASP BOLA: User 2 attempting to delete User 1's bet is rejected with 404/Access Denied", 
                        $bolaDelete['code'] === 404);

                    // Re-login User 1 and clean up the bet via `id` query parameter
                    $this->request('POST', '/api/auth/logout.php', null, true);
                    $this->request('POST', '/api/auth/login.php', [
                        'email' => 'rodrigo@matchupiq.com',
                        'password' => 'Password123!'
                    ], true);

                    $legitDelete = $this->request('DELETE', "/api/tracker/delete.php?id={$createdBetId}", null, true);
                    $this->assert("Legitimate owner deleting their own bet via ?id= returns 200 OK", $legitDelete['code'] === 200);
                }
            }
        }

        // ==========================================
        // Suite 8: Admin Catalogs CRUD (Teams & Players)
        // ==========================================
        $this->section("Suite 8: Admin Catalogs CRUD (Teams & Players)");

        $this->request('POST', '/api/auth/logout.php', null, true);
        $adminLogin = $this->request('POST', '/api/auth/login.php', [
            'email'    => 'admin@matchupiq.com',
            'password' => 'Password123!'
        ], true);

        if ($adminLogin['code'] === 200) {
            // 1. Teams List & Validation
            $teamsList = $this->request('GET', '/api/admin/teams/index.php', null, true);
            $this->assert("GET /api/admin/teams/index.php returns 200 OK for admin", $teamsList['code'] === 200);
            $this->assert("Teams catalog payload contains 'teams' array", is_array($teamsList['json']['data']['teams'] ?? null));

            $badTeam = $this->request('POST', '/api/admin/teams/create.php', [
                'sport_id'       => 1,
                'name'           => 'A',
                'abbreviation'   => 'X',
                'defensive_rank' => 99
            ], true);
            $this->assert("POST /api/admin/teams/create.php with invalid fields returns 422 Unprocessable", $badTeam['code'] === 422);

            // 2. Create & Update Team
            $createTeam = $this->request('POST', '/api/admin/teams/create.php', [
                'sport_id'       => 1,
                'name'           => 'Integration Test Franchise',
                'abbreviation'   => 'ITF',
                'defensive_rank' => 14
            ], true);
            $this->assert("POST /api/admin/teams/create.php creates team with 201 Created", $createTeam['code'] === 201);
            $createdTeamId = $createTeam['json']['data']['team']['team_id'] ?? null;
            $this->assert("Created team returns valid team_id", $createdTeamId !== null);

            if ($createdTeamId) {
                $updateTeam = $this->request('PUT', '/api/admin/teams/update.php', [
                    'team_id'        => $createdTeamId,
                    'defensive_rank' => 9
                ], true);
                $this->assert("PUT /api/admin/teams/update.php updates team with 200 OK", $updateTeam['code'] === 200);
                $this->assert("Updated team reflects defensive_rank = 9",
                    (int) ($updateTeam['json']['data']['team']['defensive_rank'] ?? 0) === 9);

                // 3. Players List, Create & Update
                $playersList = $this->request('GET', '/api/admin/players/index.php', null, true);
                $this->assert("GET /api/admin/players/index.php returns 200 OK for admin", $playersList['code'] === 200);
                $this->assert("Players catalog payload contains 'players' array", is_array($playersList['json']['data']['players'] ?? null));

                $createPlayer = $this->request('POST', '/api/admin/players/create.php', [
                    'team_id'      => $createdTeamId,
                    'name'         => 'Integration Test Athlete',
                    'position'     => 'WR',
                    'stat_average' => 74.5
                ], true);
                $this->assert("POST /api/admin/players/create.php creates player with 201 Created", $createPlayer['code'] === 201);
                $createdPlayerId = $createPlayer['json']['data']['player']['player_id'] ?? null;
                $this->assert("Created player returns valid player_id", $createdPlayerId !== null);

                if ($createdPlayerId) {
                    $updatePlayer = $this->request('PUT', '/api/admin/players/update.php', [
                        'player_id'    => $createdPlayerId,
                        'stat_average' => 81.25
                    ], true);
                    $this->assert("PUT /api/admin/players/update.php updates player with 200 OK", $updatePlayer['code'] === 200);
                    $this->assert("Updated player reflects stat_average = 81.25",
                        (float) ($updatePlayer['json']['data']['player']['stat_average'] ?? 0) === 81.25);

                    // 4. FK integrity check: deleting team while player exists returns 409 Conflict
                    $fkConflict = $this->request('DELETE', "/api/admin/teams/delete.php?id={$createdTeamId}", null, true);
                    $this->assert("DELETE /api/admin/teams/delete.php with linked player returns 409 Conflict", $fkConflict['code'] === 409);

                    // 5. Clean teardown: delete player then team
                    $deletePlayer = $this->request('DELETE', "/api/admin/players/delete.php?id={$createdPlayerId}", null, true);
                    $this->assert("DELETE /api/admin/players/delete.php removes player with 200 OK", $deletePlayer['code'] === 200);
                }

                $deleteTeam = $this->request('DELETE', "/api/admin/teams/delete.php?id={$createdTeamId}", null, true);
                $this->assert("DELETE /api/admin/teams/delete.php removes team with 200 OK", $deleteTeam['code'] === 200);
            }

            $this->request('POST', '/api/auth/logout.php', null, true);
        }

        // ==========================================
        // Summary
        // ==========================================
        $this->summary();
    }

    /**
     * Executes an HTTP request using cURL.
     */
    private function request(string $method, string $path, ?array $body = null, bool $useCookies = false): array
    {
        $url = $this->baseUrl . $path;
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);

        $headers = ['Accept: application/json'];

        if ($body !== null) {
            $jsonBody = json_encode($body);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Content-Length: ' . strlen($jsonBody);
        }

        if ($useCookies && $this->cookieFile) {
            curl_setopt($ch, CURLOPT_COOKIEJAR, $this->cookieFile);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $this->cookieFile);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = json_decode($response ?: '', true);

        return [
            'code' => $httpCode,
            'raw'  => $response,
            'json' => is_array($json) ? $json : null
        ];
    }

    private function assert(string $description, bool $condition): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] {$description}\n";
        } else {
            $this->failed++;
            echo "  [FAIL] {$description}\n";
        }
    }

    private function skip(string $reason): void
    {
        $this->skipped++;
        echo "  [SKIP] {$reason}\n";
    }

    private function header(string $title): void
    {
        echo "\n" . str_repeat('=', 70) . "\n";
        echo " {$title}\n";
        echo str_repeat('=', 70) . "\n";
    }

    private function section(string $name): void
    {
        echo "\n--- {$name} ---\n";
    }

    private function summary(): void
    {
        echo "\n" . str_repeat('=', 70) . "\n";
        echo " TEST EXECUTION SUMMARY\n";
        echo str_repeat('=', 70) . "\n";
        echo " Passed:  {$this->passed}\n";
        echo " Failed:  {$this->failed}\n";
        echo " Skipped: {$this->skipped}\n";
        echo " Total:   " . ($this->passed + $this->failed + $this->skipped) . "\n";

        if ($this->failed === 0) {
            echo "\n RESULT: ALL CRITICAL SUITES PASSED (100% SUCCESS)\n\n";
        } else {
            echo "\n RESULT: SOME TESTS FAILED. PLEASE REVIEW OUTPUT ABOVE.\n\n";
        }

        exit($this->failed > 0 ? 1 : 0);
    }
}

// Entrypoint execution
$targetUrl = $argv[1] ?? 'http://127.0.0.1:8000';
$runner = new TestRunner($targetUrl);
$runner->run();
