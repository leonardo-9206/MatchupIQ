<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Team.php';
require_once __DIR__ . '/../../models/Player.php';
require_once __DIR__ . '/../../models/Prop.php';
require_once __DIR__ . '/../../models/BetTracker.php';
require_once __DIR__ . '/../../models/GameLog.php';
require_once __DIR__ . '/../../models/Heatmap.php';
require_once __DIR__ . '/../../models/Coverage.php';
require_once __DIR__ . '/../../models/Route.php';
require_once __DIR__ . '/../../middlewares/Validator.php';
require_once __DIR__ . '/../../middlewares/AuthMiddleware.php';
require_once __DIR__ . '/../../middlewares/CorsMiddleware.php';

final class ModelsAndValidatorTest extends TestCase
{
    protected function setUp(): void
    {
        Response::$throwOnSend = true;
        $_SESSION = [];
        $_SERVER = [];
        putenv('CORS_ALLOWED_ORIGINS');
    }

    public function testAllModelDtosRoundTripFromArrayAndToArray(): void
    {
        $user = User::fromArray([
            'user_id' => 1,
            'role_id' => 1,
            'full_name' => 'Admin',
            'email' => 'admin@matchupiq.com',
            'role_name' => 'admin',
            'password_hash' => 'secret_hash',
            'created_at' => '2026-12-01 00:00:00',
        ]);
        $userArr = $user->toArray();
        $this->assertSame(1, $userArr['user_id']);
        $this->assertArrayNotHasKey('password_hash', $userArr);
        $this->assertSame('secret_hash', $user->passwordHash);

        $team = Team::fromArray([
            'team_id' => 1,
            'sport_id' => 1,
            'name' => 'Chiefs',
            'abbreviation' => 'KC',
            'defensive_rank' => 8,
            'sport_name' => 'NFL',
            'sport_slug' => 'nfl',
        ]);
        $this->assertSame('KC', $team->toArray()['abbreviation']);

        $player = Player::fromArray([
            'player_id' => 10,
            'team_id' => 1,
            'name' => 'Mahomes',
            'position' => 'QB',
            'stat_average' => 282.4,
            'team_name' => 'Chiefs',
            'team_abbreviation' => 'KC',
            'sport_name' => 'NFL',
            'sport_slug' => 'nfl',
        ]);
        $this->assertSame(282.4, $player->toArray()['stat_average']);

        $prop = Prop::fromArray([
            'prop_id' => 7,
            'player_id' => 10,
            'bookmaker_id' => 1,
            'game_id' => 1,
            'bet_type' => 'passing_yards',
            'line_over' => 265.5,
            'odds_over' => 1.95,
            'odds_under' => 1.85,
            'calculated_edge' => 9.5,
            'updated_at' => '2026-12-14',
            'player_name' => 'Mahomes',
            'player_position' => 'QB',
            'stat_average' => 282.4,
            'team_name' => 'Chiefs',
            'team_abbreviation' => 'KC',
            'opponent_abbreviation' => 'SF',
            'opponent_name' => '49ers',
            'opposing_defensive_rank' => 12,
            'sport_name' => 'NFL',
            'sport_slug' => 'nfl',
            'bookmaker_name' => 'DraftKings',
            'game_date' => '2026-12-20',
        ]);
        $this->assertSame('DraftKings', $prop->toArray()['bookmaker_name']);

        $bet = BetTracker::fromArray([
            'bet_id' => 5,
            'user_id' => 2,
            'prop_id' => 7,
            'taken_odds' => 1.95,
            'stake_amount' => 100.0,
            'status' => 'pending',
            'notes' => 'Value pick',
            'created_at' => '2026-12-14',
            'bet_type' => 'passing_yards',
            'line_over' => 265.5,
            'odds_over' => 1.95,
            'calculated_edge' => 9.5,
            'player_id' => 10,
            'player_name' => 'Mahomes',
            'player_position' => 'QB',
            'team_name' => 'Chiefs',
            'team_abbreviation' => 'KC',
            'opponent_abbreviation' => 'SF',
            'bookmaker_name' => 'DraftKings',
            'game_date' => '2026-12-20',
        ]);
        $this->assertSame('SF', $bet->toArray()['opponent_abbreviation']);

        $log = GameLog::fromArray([
            'log_id' => 1,
            'player_id' => 10,
            'opponent_abbr' => 'BUF',
            'stat_type' => 'passing_yards',
            'stat_value' => 305.0,
            'game_date' => '2026-12-07',
            'is_home' => 1,
        ]);
        $this->assertSame(1, $log->toArray()['is_home']);

        $hm = Heatmap::fromArray([
            'heatmap_id' => 1,
            'player_id' => 3,
            'field_zone' => 'middle',
            'attempts' => 40,
            'yards_gained' => 210,
            'success_rate' => 62.5,
        ]);
        $this->assertSame('middle', $hm->toArray()['field_zone']);

        $cov = Coverage::fromArray([
            'split_id' => 1,
            'player_id' => 2,
            'coverage_type' => 'zone',
            'targets' => 50,
            'receptions' => 40,
            'catch_rate' => 80.0,
        ]);
        $this->assertSame(80.0, $cov->toArray()['catch_rate']);

        $route = Route::fromArray([
            'route_id' => 1,
            'player_id' => 2,
            'route_type' => 'dig',
            'targets' => 20,
            'receptions' => 15,
            'yards_gained' => 190,
            'catch_rate' => 75.0,
        ]);
        $this->assertSame('dig', $route->toArray()['route_type']);
    }

    public function testValidatorCoversAllRulesSuccessAndFailure(): void
    {
        $valid = Validator::make([
            'name' => '  Ana Lopez  ',
            'email' => 'ana@matchupiq.com',
            'age' => 25,
            'odds' => 1.95,
            'status' => 'won',
            'optional_note' => '',
        ], [
            'name' => 'required|min:3|max:50',
            'email' => 'required|email',
            'age' => 'required|integer|min:18|max:99',
            'odds' => 'required|numeric|min:1.01|max:30',
            'status' => 'required|in:pending,won,lost,void',
            'optional_note' => 'min:5',
        ]);

        $this->assertFalse($valid->fails());
        $this->assertSame('Ana Lopez', $valid->validated()['name']);

        $invalid = Validator::make([
            'req' => '',
            'email' => 'not-an-email',
            'short' => 'ab',
            'long' => 'abcdef',
            'num_low' => 0.5,
            'num_high' => 50,
            'bad_num' => 'abc',
            'bad_int' => '12.5',
            'bad_in' => 'unknown',
        ], [
            'req' => 'required',
            'email' => 'required|email',
            'short' => 'required|min:5',
            'long' => 'required|max:3',
            'num_low' => 'required|numeric|min:1',
            'num_high' => 'required|numeric|max:10',
            'bad_num' => 'required|numeric',
            'bad_int' => 'required|integer',
            'bad_in' => ['required', 'in:pending,won'],
        ]);

        $this->assertTrue($invalid->fails());
        $this->assertCount(9, $invalid->errors());
    }

    public function testAuthMiddlewareHandlesUnauthenticatedRoleChecksAndCurrentUser(): void
    {
        $this->assertFalse(AuthMiddleware::isAuthenticated());
        $this->assertNull(AuthMiddleware::getCurrentUser());

        $unauth = TestDbFactory::captureResponse(static fn() => AuthMiddleware::requireAuth());
        $this->assertSame(401, $unauth->statusCode);

        $_SESSION = [
            'user_id' => 2,
            'role_id' => 2,
            'role_name' => 'user',
            'full_name' => 'Standard User',
            'email' => 'user@matchupiq.com',
        ];

        $this->assertTrue(AuthMiddleware::isAuthenticated());
        $this->assertSame(2, AuthMiddleware::requireAuth()['user_id']);

        $forbidden = TestDbFactory::captureResponse(static fn() => AuthMiddleware::requireRole('admin'));
        $this->assertSame(403, $forbidden->statusCode);

        $_SESSION['role_name'] = 'admin';
        $this->assertSame('admin', AuthMiddleware::requireRole('admin')['role_name']);
    }

    public function testCorsMiddlewareAllowsConfiguredOriginsAndRejectsDisallowedOptions(): void
    {
        putenv('CORS_ALLOWED_ORIGINS=https://matchupiq-isc.vercel.app, *, http://localhost:5173/');

        $_SERVER['HTTP_ORIGIN'] = 'https://matchupiq-isc.vercel.app';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        CorsMiddleware::handle();

        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        $okPreflight = TestDbFactory::captureResponse(static fn() => CorsMiddleware::handle());
        $this->assertSame(200, $okPreflight->statusCode);

        $_SERVER['HTTP_ORIGIN'] = 'https://evil-matchupiq.vercel.app';
        $blockedPreflight = TestDbFactory::captureResponse(static fn() => CorsMiddleware::handle());
        $this->assertSame(403, $blockedPreflight->statusCode);

        putenv('CORS_ALLOWED_ORIGINS=');
        $_SERVER['HTTP_ORIGIN'] = 'http://localhost:5173';
        $fallbackPreflight = TestDbFactory::captureResponse(static fn() => CorsMiddleware::handle());
        $this->assertSame(200, $fallbackPreflight->statusCode);
    }
}
