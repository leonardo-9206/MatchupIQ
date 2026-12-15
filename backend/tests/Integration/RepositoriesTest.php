<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../repositories/UserRepository.php';
require_once __DIR__ . '/../../repositories/TeamRepository.php';
require_once __DIR__ . '/../../repositories/PlayerRepository.php';
require_once __DIR__ . '/../../repositories/PropRepository.php';
require_once __DIR__ . '/../../repositories/BetTrackerRepository.php';
require_once __DIR__ . '/../../repositories/GameLogRepository.php';
require_once __DIR__ . '/../../repositories/HeatmapRepository.php';
require_once __DIR__ . '/../../repositories/CoverageRepository.php';
require_once __DIR__ . '/../../repositories/RouteRepository.php';
require_once __DIR__ . '/../../repositories/SystemStatsRepository.php';

final class RepositoriesTest extends TestCase
{
    public function testUserTeamAndPlayerRepositoriesCrud(): void
    {
        $db = TestDbFactory::createSeededSqlite();

        // UserRepository
        $userRepo = new UserRepository($db);
        $this->assertTrue($userRepo->emailExists('admin@matchupiq.com'));
        $this->assertFalse($userRepo->emailExists('ghost@matchupiq.com'));
        $this->assertSame('Admin User', $userRepo->findByEmail('admin@matchupiq.com')->fullName);
        $this->assertNull($userRepo->findByEmail('ghost@matchupiq.com'));
        $newUid = $userRepo->create('New Tester', 'tester@matchupiq.com', password_hash('Secret123!', PASSWORD_BCRYPT), 2);
        $this->assertSame('tester@matchupiq.com', $userRepo->findById($newUid)->email);
        $this->assertNull($userRepo->findById(9999));

        // TeamRepository
        $teamRepo = new TeamRepository($db);
        $this->assertCount(4, $teamRepo->getAll());
        $this->assertTrue($teamRepo->sportExists(1));
        $this->assertFalse($teamRepo->sportExists(99));
        $createdTeam = $teamRepo->create(1, 'Buffalo Bills', 'buf', 9);
        $this->assertSame('BUF', $createdTeam->abbreviation);
        $updatedTeam = $teamRepo->update($createdTeam->teamId, ['name' => 'Bills Updated', 'abbreviation' => 'bff', 'defensive_rank' => 6, 'sport_id' => 1]);
        $this->assertSame('Bills Updated', $updatedTeam->name);
        $this->assertSame($updatedTeam->teamId, $teamRepo->update($createdTeam->teamId, [])->teamId);
        $this->assertNull($teamRepo->update(9999, ['name' => 'Missing']));
        $this->assertTrue($teamRepo->delete($createdTeam->teamId));
        $this->assertFalse($teamRepo->delete(9999));

        // PlayerRepository
        $playerRepo = new PlayerRepository($db);
        $this->assertCount(5, $playerRepo->getAll());
        $this->assertTrue($playerRepo->teamExists(1));
        $this->assertFalse($playerRepo->teamExists(99));
        $createdPlayer = $playerRepo->create(1, 'Xavier Worthy', 'wr', 55.5);
        $this->assertSame('WR', $createdPlayer->position);
        $updatedPlayer = $playerRepo->update($createdPlayer->playerId, ['name' => 'X. Worthy', 'position' => 'wr', 'team_id' => 2, 'stat_average' => 62.0]);
        $this->assertSame(62.0, $updatedPlayer->statAverage);
        $this->assertSame($updatedPlayer->playerId, $playerRepo->update($createdPlayer->playerId, [])->playerId);
        $this->assertNull($playerRepo->update(9999, ['name' => 'Missing']));
        $this->assertTrue($playerRepo->delete($createdPlayer->playerId));
        $this->assertFalse($playerRepo->delete(9999));
    }

    public function testPropBetTrackerGameLogTacticalAndSystemStatsRepositories(): void
    {
        $db = TestDbFactory::createSeededSqlite();

        // PropRepository
        $propRepo = new PropRepository($db);
        $this->assertCount(4, $propRepo->getAll(null, 50));
        $this->assertCount(3, $propRepo->getAll('nfl', 50));
        $this->assertCount(1, $propRepo->getAll('ligamx', 50));
        $this->assertNotNull($propRepo->findById(1));
        $this->assertNull($propRepo->findById(999));
        $this->assertCount(2, $propRepo->findByPlayerAndBetType(1, 'passing_yards'));

        // BetTrackerRepository
        $betRepo = new BetTrackerRepository($db);
        $betId = $betRepo->create(2, 1, 1.95, 100.0, 'Initial');
        $found = $betRepo->findByIdAndUser($betId, 2);
        $this->assertSame('SF', $found->opponentAbbreviation);
        $this->assertNull($betRepo->findByIdAndUser($betId, 1));
        $this->assertCount(1, $betRepo->getByUserId(2, 'pending'));
        $this->assertTrue($betRepo->update($betId, 2, ['status' => 'won', 'notes' => 'Cashed']));
        $this->assertFalse($betRepo->update($betId, 2, []));
        $this->assertTrue($betRepo->delete($betId, 2));
        $this->assertFalse($betRepo->delete($betId, 2));

        // GameLogRepository
        $logRepo = new GameLogRepository($db);
        $this->assertTrue($logRepo->tableExists('player_game_logs'));
        $this->assertTrue($logRepo->tableExists('player_game_logs')); // cache hit
        $this->assertFalse($logRepo->tableExists('nonexistent_table'));
        $this->assertCount(3, $logRepo->getRecentLogsByPlayerAndStat(1, 'passing_yards', 5));
        $batch = $logRepo->getRecentLogsBatch([1, 2], 2);
        $this->assertCount(2, $batch[1]['passing_yards']);
        $this->assertSame([], $logRepo->getRecentLogsBatch([], 5));

        // Tactical Repositories
        $hmRepo = new HeatmapRepository($db);
        $this->assertCount(3, $hmRepo->getZonesByPlayerId(3));

        $covRepo = new CoverageRepository($db);
        $this->assertCount(2, $covRepo->getSplitsByPlayerId(2));

        $routeRepo = new RouteRepository($db);
        $this->assertCount(2, $routeRepo->getRoutesByPlayerId(2));

        // SystemStatsRepository
        $statsRepo = new SystemStatsRepository($db);
        $this->assertGreaterThanOrEqual(0.0, $statsRepo->measurePingMs());
        $counts = $statsRepo->getTableRowCounts();
        $this->assertSame(5, $counts['players']);
        $this->assertSame(4, $counts['teams']);
        $cacheStatus = $statsRepo->getLatestOddsCacheStatus();
        $this->assertTrue($cacheStatus['active']);
        $this->assertSame('2026-12-07', $statsRepo->getLatestGameLogDate());
    }
}
