<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/PropsController.php';
require_once __DIR__ . '/../../controllers/TrackerController.php';
require_once __DIR__ . '/../../controllers/TacticsController.php';
require_once __DIR__ . '/../../controllers/AdminController.php';

final class FakeOddsApiForAdmin extends OddsApiService
{
    public array $getOddsResult = ['success' => true, 'count' => 3, 'props_synced' => ['updated' => 1, 'inserted' => 2, 'events_processed' => 1]];
    public array $livePropsResult = ['updated' => 2, 'inserted' => 1, 'events_processed' => 1];

    public function getOdds(string $sportKey = 'americanfootball_nfl', array $markets = ['h2h'], bool $forceRefresh = false): array
    {
        return $this->getOddsResult;
    }

    public function syncAllLivePlayerProps(string $sportKey = 'americanfootball_nfl'): array
    {
        return $this->livePropsResult;
    }
}

final class FakeEspnApiForAdmin extends EspnApiService
{
    public function syncDefensiveRankings(): array
    {
        return ['updated' => 2];
    }

    public function syncAllPresetAthletes(int $limit = 5): array
    {
        return ['synced' => 5];
    }
}

final class ControllersTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = TestDbFactory::createSeededSqlite();
        Response::$throwOnSend = true;
        Response::$rawInputOverride = null;
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
    }

    protected function tearDown(): void
    {
        Response::$rawInputOverride = null;
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
    }

    private function loginAs(int $userId, string $roleName): void
    {
        $_SESSION = [
            'user_id'   => $userId,
            'role_id'   => $roleName === 'admin' ? 1 : 2,
            'role_name' => $roleName,
            'full_name' => $roleName === 'admin' ? 'Admin User' : 'Standard User',
            'email'     => $roleName === 'admin' ? 'admin@matchupiq.com' : 'user@matchupiq.com',
        ];
    }

    public function testAuthControllerRegisterLoginMeAndLogout(): void
    {
        $controller = new AuthController(new UserRepository($this->db));

        // 422 invalid register
        Response::$rawInputOverride = json_encode(['full_name' => 'A', 'email' => 'bad', 'password' => '123']);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->register())->statusCode);

        // 409 duplicate email
        Response::$rawInputOverride = json_encode(['full_name' => 'Dup User', 'email' => 'user@matchupiq.com', 'password' => 'Secret123!']);
        $this->assertSame(409, TestDbFactory::captureResponse(fn() => $controller->register())->statusCode);

        // 201 register success
        Response::$rawInputOverride = json_encode(['full_name' => 'Fresh User', 'email' => 'fresh@matchupiq.com', 'password' => 'Secret123!']);
        $reg = TestDbFactory::captureResponse(fn() => $controller->register());
        $this->assertSame(201, $reg->statusCode);
        $this->assertSame('fresh@matchupiq.com', $reg->payload['data']['user']['email']);

        // 200 me active session
        $me = TestDbFactory::captureResponse(fn() => $controller->me());
        $this->assertSame(200, $me->statusCode);

        // 401 me when user deleted from DB
        $_SESSION['user_id'] = 99999;
        $this->assertSame(401, TestDbFactory::captureResponse(fn() => $controller->me())->statusCode);

        // 401 me when unauthenticated
        $_SESSION = [];
        $this->assertSame(401, TestDbFactory::captureResponse(fn() => $controller->me())->statusCode);

        // 400 login missing fields, 401 bad credentials, 200 valid login
        Response::$rawInputOverride = json_encode(['email' => 'bad']);
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->login())->statusCode);

        Response::$rawInputOverride = json_encode(['email' => 'user@matchupiq.com', 'password' => 'WrongPass!']);
        $this->assertSame(401, TestDbFactory::captureResponse(fn() => $controller->login())->statusCode);

        Response::$rawInputOverride = json_encode(['email' => 'user@matchupiq.com', 'password' => 'UserPass123!']);
        $login = TestDbFactory::captureResponse(fn() => $controller->login());
        $this->assertSame(200, $login->statusCode);

        // 200 logout clears session
        $logout = TestDbFactory::captureResponse(fn() => $controller->logout());
        $this->assertSame(200, $logout->statusCode);
        $this->assertSame([], $_SESSION);
    }

    public function testPropsControllerIndexShowAndCalculateCustomEdge(): void
    {
        $controller = new PropsController(
            new PropRepository($this->db),
            new PropEnrichmentService(new EdgeCalculatorService(), new GameLogRepository($this->db))
        );

        $_GET = ['sport' => 'nfl', 'limit' => '10'];
        $idx = TestDbFactory::captureResponse(fn() => $controller->index());
        $this->assertSame(200, $idx->statusCode);
        // 3 raw NFL rows deduplicate to 2 unique (player_id, bet_type) markets (Mahomes' 2 bookmakers consolidated)
        $this->assertSame(2, $idx->payload['data']['total']);

        // Show 400, 404, 200
        $_GET = [];
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->show())->statusCode);

        $_GET = ['id' => '999'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->show())->statusCode);

        $_GET = ['id' => '1'];
        $show = TestDbFactory::captureResponse(fn() => $controller->show());
        $this->assertSame(200, $show->statusCode);
        $this->assertCount(2, $show->payload['data']['prop']['bookmakers_odds']);

        // Custom edge 422 & 200
        Response::$rawInputOverride = json_encode(['player_average' => -5]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->calculateCustomEdge())->statusCode);

        Response::$rawInputOverride = json_encode([
            'player_average' => 285.0,
            'line' => 260.5,
            'odds' => -110,
            'defensive_rank' => 24,
        ]);
        $calc = TestDbFactory::captureResponse(fn() => $controller->calculateCustomEdge());
        $this->assertSame(200, $calc->statusCode);
        $this->assertArrayHasKey('calculated_edge', $calc->payload['data']['analysis']);
    }

    public function testTrackerControllerCrudValidationAndBola(): void
    {
        $service = new BetTrackerService(new BetTrackerRepository($this->db), new PropRepository($this->db));
        $controller = new TrackerController($service);

        // 401 when unauthenticated
        $this->assertSame(401, TestDbFactory::captureResponse(fn() => $controller->index())->statusCode);

        $this->loginAs(2, 'user');

        // 422 invalid status filter on index
        $_GET = ['status' => 'bogus'];
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->index())->statusCode);
        $_GET = [];

        // 422 & 404 & 201 on create
        Response::$rawInputOverride = json_encode(['prop_id' => 0]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->create())->statusCode);

        Response::$rawInputOverride = json_encode(['prop_id' => 999, 'taken_odds' => 1.95, 'stake_amount' => 100]);
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->create())->statusCode);

        Response::$rawInputOverride = json_encode(['prop_id' => 1, 'taken_odds' => 1.95, 'stake_amount' => 100, 'notes' => 'Solid pick']);
        $created = TestDbFactory::captureResponse(fn() => $controller->create());
        $this->assertSame(201, $created->statusCode);
        $betId = $created->payload['data']['bet']['bet_id'];

        // 200 index
        $idx = TestDbFactory::captureResponse(fn() => $controller->index());
        $this->assertSame(200, $idx->statusCode);
        $this->assertSame(1, $idx->payload['data']['total']);

        // Update 422 missing status+notes, 422 invalid status, 200 partial status, 200 partial notes
        Response::$rawInputOverride = json_encode(['bet_id' => $betId]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->update())->statusCode);

        Response::$rawInputOverride = json_encode(['bet_id' => $betId, 'status' => 'invalid']);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->update())->statusCode);

        Response::$rawInputOverride = json_encode(['bet_id' => $betId, 'status' => 'won']);
        $updStatus = TestDbFactory::captureResponse(fn() => $controller->update());
        $this->assertSame(200, $updStatus->statusCode);
        $this->assertSame('Solid pick', $updStatus->payload['data']['bet']['notes']);

        Response::$rawInputOverride = json_encode(['bet_id' => $betId, 'notes' => 'New note']);
        $updNotes = TestDbFactory::captureResponse(fn() => $controller->update());
        $this->assertSame(200, $updNotes->statusCode);
        $this->assertSame('won', $updNotes->payload['data']['bet']['status']);

        // BOLA: user 1 cannot update or delete user 2's bet -> 404
        $this->loginAs(1, 'admin');
        Response::$rawInputOverride = json_encode(['bet_id' => $betId, 'status' => 'lost']);
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->update())->statusCode);

        Response::$rawInputOverride = json_encode(['bet_id' => $betId]);
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->delete())->statusCode);

        // Delete 400 invalid id, then 200 via query ?id=
        $this->loginAs(2, 'user');
        Response::$rawInputOverride = '';
        $_GET = [];
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->delete())->statusCode);

        $_GET = ['id' => (string) $betId];
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->delete())->statusCode);
    }

    public function testTacticsControllerHeatmapCoverageAndRoutes(): void
    {
        $controller = new TacticsController(
            new PlayerRepository($this->db),
            new HeatmapRepository($this->db),
            new CoverageRepository($this->db),
            new HeatmapEngine(new RouteRepository($this->db)),
            new CoverageService(new EdgeCalculatorService())
        );

        // Heatmap: 400, 404 missing player, 404 no data, 200
        $_GET = [];
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->heatmap())->statusCode);
        $_GET = ['player_id' => '999'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->heatmap())->statusCode);
        $_GET = ['player_id' => '1'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->heatmap())->statusCode);
        $_GET = ['player_id' => '3'];
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->heatmap())->statusCode);

        // Coverage: 400 id, 400 bad zone_rate, 400 out-of-range, 404 player, 404 no splits, 200
        $_GET = [];
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->coverage())->statusCode);
        $_GET = ['player_id' => '2', 'opponent_zone_rate' => 'abc'];
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->coverage())->statusCode);
        $_GET = ['player_id' => '2', 'opponent_zone_rate' => '150'];
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->coverage())->statusCode);
        $_GET = ['player_id' => '999'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->coverage())->statusCode);
        $_GET = ['player_id' => '1'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->coverage())->statusCode);
        $_GET = ['player_id' => '2', 'opponent_zone_rate' => '80'];
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->coverage())->statusCode);

        // Routes: 400, 404 player, 404 no routes, 200
        $_GET = [];
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->routes())->statusCode);
        $_GET = ['player_id' => '999'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->routes())->statusCode);
        $_GET = ['player_id' => '1'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->routes())->statusCode);
        $_GET = ['player_id' => '2'];
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->routes())->statusCode);
    }

    public function testAdminControllerRbacStatsSyncAndCatalogCrudWith409Conflicts(): void
    {
        $oddsFake = new FakeOddsApiForAdmin($this->db);
        $espnFake = new FakeEspnApiForAdmin($this->db);
        $controller = new AdminController(
            $oddsFake,
            $espnFake,
            new TeamRepository($this->db),
            new PlayerRepository($this->db),
            new SystemStatsRepository($this->db)
        );

        // RBAC 403 for non-admin
        $this->loginAs(2, 'user');
        $this->assertSame(403, TestDbFactory::captureResponse(fn() => $controller->getDatabaseStats())->statusCode);

        // Admin authenticated
        $this->loginAs(1, 'admin');

        // Telemetry stats & Syncs
        $stats = TestDbFactory::captureResponse(fn() => $controller->getDatabaseStats());
        $this->assertSame(200, $stats->statusCode);
        $this->assertSame(5, $stats->payload['data']['counts']['players']);

        Response::$rawInputOverride = json_encode(['sport' => 'americanfootball_nfl', 'markets' => ['h2h']]);
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->refreshOdds())->statusCode);

        $oddsFake->getOddsResult = ['success' => false, 'http_code' => 429, 'error' => 'Quota'];
        $this->assertSame(429, TestDbFactory::captureResponse(fn() => $controller->refreshOdds())->statusCode);

        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->syncEspnData())->statusCode);

        // Teams CRUD: list, 422, 422 bad sport, 201 create, 200 update, 404 update, 409 FK conflict, 200 delete, 400/404 delete
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->listTeams())->statusCode);

        Response::$rawInputOverride = json_encode(['name' => 'A']);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->createTeam())->statusCode);

        Response::$rawInputOverride = json_encode(['sport_id' => 99, 'name' => 'Ghost Team', 'abbreviation' => 'GH', 'defensive_rank' => 10]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->createTeam())->statusCode);

        Response::$rawInputOverride = json_encode(['sport_id' => 1, 'name' => 'Miami Dolphins', 'abbreviation' => 'MIA', 'defensive_rank' => 15]);
        $createdTeam = TestDbFactory::captureResponse(fn() => $controller->createTeam());
        $this->assertSame(201, $createdTeam->statusCode);
        $teamId = $createdTeam->payload['data']['team']['team_id'];

        Response::$rawInputOverride = json_encode(['team_id' => $teamId, 'name' => 'Dolphins Updated', 'defensive_rank' => 11]);
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->updateTeam())->statusCode);

        Response::$rawInputOverride = json_encode(['team_id' => 0]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->updateTeam())->statusCode);

        Response::$rawInputOverride = json_encode(['team_id' => $teamId, 'sport_id' => 999]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->updateTeam())->statusCode);

        Response::$rawInputOverride = json_encode(['team_id' => 9999, 'name' => 'Missing']);
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->updateTeam())->statusCode);

        // 409 conflict deleting team 1 (has associated players & games)
        $_GET = ['id' => '1'];
        $this->assertSame(409, TestDbFactory::captureResponse(fn() => $controller->deleteTeam())->statusCode);

        $_GET = ['id' => (string) $teamId];
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->deleteTeam())->statusCode);

        $_GET = ['id' => '9999'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->deleteTeam())->statusCode);
        $_GET = [];
        Response::$rawInputOverride = '';
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->deleteTeam())->statusCode);

        // Players CRUD: list, 422, 422 bad team, 201 create, 200 update, 404 update, 200 delete, 404/400 delete
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->listPlayers())->statusCode);

        Response::$rawInputOverride = json_encode(['name' => 'A']);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->createPlayer())->statusCode);

        Response::$rawInputOverride = json_encode(['team_id' => 999, 'name' => 'Ghost Player', 'position' => 'WR', 'stat_average' => 50]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->createPlayer())->statusCode);

        Response::$rawInputOverride = json_encode(['team_id' => 1, 'name' => 'Rashee Rice', 'position' => 'WR', 'stat_average' => 78.5]);
        $createdPlayer = TestDbFactory::captureResponse(fn() => $controller->createPlayer());
        $this->assertSame(201, $createdPlayer->statusCode);
        $playerId = $createdPlayer->payload['data']['player']['player_id'];

        Response::$rawInputOverride = json_encode(['player_id' => $playerId, 'stat_average' => 84.0]);
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->updatePlayer())->statusCode);

        Response::$rawInputOverride = json_encode(['player_id' => 0]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->updatePlayer())->statusCode);

        Response::$rawInputOverride = json_encode(['player_id' => $playerId, 'team_id' => 999]);
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->updatePlayer())->statusCode);

        Response::$rawInputOverride = json_encode(['player_id' => 9999, 'stat_average' => 10.0]);
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->updatePlayer())->statusCode);

        $_GET = ['id' => (string) $playerId];
        $this->assertSame(200, TestDbFactory::captureResponse(fn() => $controller->deletePlayer())->statusCode);

        $_GET = ['id' => '9999'];
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->deletePlayer())->statusCode);

        $_GET = [];
        Response::$rawInputOverride = '';
        $this->assertSame(400, TestDbFactory::captureResponse(fn() => $controller->deletePlayer())->statusCode);

        // JSON body ID resolution fallback (team_id / player_id) & $_POST fallback
        Response::$rawInputOverride = json_encode(['team_id' => 9999]);
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->deleteTeam())->statusCode);

        Response::$rawInputOverride = json_encode(['player_id' => 9999]);
        $this->assertSame(404, TestDbFactory::captureResponse(fn() => $controller->deletePlayer())->statusCode);

        Response::$rawInputOverride = 'not-json';
        $_POST = ['name' => 'A'];
        $this->assertSame(422, TestDbFactory::captureResponse(fn() => $controller->createTeam())->statusCode);
        $_POST = [];
    }

    public function testControllersHandleUnexpectedDatabaseExceptionsWith500(): void
    {
        $brokenDb = new PDO('sqlite::memory:');
        $brokenDb->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->loginAs(1, 'admin');

        // AdminController 500 error branches across telemetry and catalog CRUD
        $throwingOdds = new class($brokenDb) extends OddsApiService {
            public function getOdds(string $sportKey = 'americanfootball_nfl', array $markets = ['h2h'], bool $forceRefresh = false): array
            {
                throw new RuntimeException('Odds boom');
            }
        };
        $throwingEspn = new class($brokenDb) extends EspnApiService {
            public function syncAllPresetAthletes(int $limit = 5): array
            {
                throw new RuntimeException('ESPN boom');
            }
        };
        $adminCtrl = new AdminController(
            $throwingOdds,
            $throwingEspn,
            new TeamRepository($brokenDb),
            new PlayerRepository($brokenDb),
            new SystemStatsRepository($brokenDb)
        );

        Response::$rawInputOverride = json_encode([]);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->refreshOdds())->statusCode);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->syncEspnData())->statusCode);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->getDatabaseStats())->statusCode);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->listTeams())->statusCode);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->listPlayers())->statusCode);

        Response::$rawInputOverride = json_encode(['sport_id' => 1, 'name' => 'Test Team', 'abbreviation' => 'TT', 'defensive_rank' => 5]);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->createTeam())->statusCode);
        Response::$rawInputOverride = json_encode(['team_id' => 1, 'name' => 'Test Team']);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->updateTeam())->statusCode);
        $_GET = ['id' => '1'];
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->deleteTeam())->statusCode);

        Response::$rawInputOverride = json_encode(['team_id' => 1, 'name' => 'Test Player', 'position' => 'WR', 'stat_average' => 50]);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->createPlayer())->statusCode);
        Response::$rawInputOverride = json_encode(['player_id' => 1, 'name' => 'Test Player']);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->updatePlayer())->statusCode);
        $_GET = ['id' => '1'];
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $adminCtrl->deletePlayer())->statusCode);

        // PropsController 500 error branches
        $propsCtrl = new PropsController(
            new PropRepository($brokenDb),
            new PropEnrichmentService(new EdgeCalculatorService(), new GameLogRepository($brokenDb))
        );
        $_GET = [];
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $propsCtrl->index())->statusCode);
        $_GET = ['id' => '1'];
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $propsCtrl->show())->statusCode);

        // TacticsController 500 error branches
        $tacticsCtrl = new TacticsController(
            new PlayerRepository($brokenDb),
            new HeatmapRepository($brokenDb),
            new CoverageRepository($brokenDb),
            new HeatmapEngine(new RouteRepository($brokenDb)),
            new CoverageService(new EdgeCalculatorService())
        );
        $_GET = ['player_id' => '1'];
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $tacticsCtrl->heatmap())->statusCode);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $tacticsCtrl->coverage())->statusCode);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $tacticsCtrl->routes())->statusCode);

        // TrackerController 500 error branches
        $trackerCtrl = new TrackerController(
            new BetTrackerService(new BetTrackerRepository($brokenDb), new PropRepository($brokenDb))
        );
        $_GET = [];
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $trackerCtrl->index())->statusCode);
        Response::$rawInputOverride = json_encode(['bet_id' => 1, 'status' => 'won']);
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $trackerCtrl->update())->statusCode);
        $_GET = ['bet_id' => '1'];
        $this->assertSame(500, TestDbFactory::captureResponse(fn() => $trackerCtrl->delete())->statusCode);
    }
}
