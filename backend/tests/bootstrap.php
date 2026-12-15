<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Response.php';

// Enable exception-based response capture for in-process PHPUnit controller/middleware tests
Response::$throwOnSend = true;

final class TestDbFactory
{
    public static function createSeededSqlite(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');

        // Register MySQL-compatible helper functions for SQLite test runs
        $pdo->sqliteCreateFunction('NOW', static fn(): string => date('Y-m-d H:i:s'), 0);
        $pdo->sqliteCreateFunction('FIELD', static function ($needle, ...$haystack): int {
            $idx = array_search($needle, $haystack, true);
            return $idx === false ? 0 : $idx + 1;
        });

        $pdo->exec("
            CREATE TABLE roles (
                role_id INTEGER PRIMARY KEY AUTOINCREMENT,
                role_name TEXT NOT NULL UNIQUE
            );
            CREATE TABLE users (
                user_id INTEGER PRIMARY KEY AUTOINCREMENT,
                role_id INTEGER NOT NULL,
                full_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (role_id) REFERENCES roles(role_id)
            );
            CREATE TABLE sports (
                sport_id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE
            );
            CREATE TABLE teams (
                team_id INTEGER PRIMARY KEY AUTOINCREMENT,
                sport_id INTEGER NOT NULL,
                name TEXT NOT NULL,
                abbreviation TEXT NOT NULL,
                defensive_rank INTEGER NOT NULL,
                FOREIGN KEY (sport_id) REFERENCES sports(sport_id)
            );
            CREATE TABLE players (
                player_id INTEGER PRIMARY KEY AUTOINCREMENT,
                team_id INTEGER NOT NULL,
                name TEXT NOT NULL,
                position TEXT NOT NULL,
                stat_average REAL NOT NULL DEFAULT 0.0,
                FOREIGN KEY (team_id) REFERENCES teams(team_id)
            );
            CREATE TABLE games (
                game_id INTEGER PRIMARY KEY AUTOINCREMENT,
                sport_id INTEGER NOT NULL,
                home_team_id INTEGER NOT NULL,
                away_team_id INTEGER NOT NULL,
                game_date TEXT NOT NULL,
                FOREIGN KEY (sport_id) REFERENCES sports(sport_id),
                FOREIGN KEY (home_team_id) REFERENCES teams(team_id),
                FOREIGN KEY (away_team_id) REFERENCES teams(team_id)
            );
            CREATE TABLE bookmakers (
                bookmaker_id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                affiliate_url TEXT NULL
            );
            CREATE TABLE props (
                prop_id INTEGER PRIMARY KEY AUTOINCREMENT,
                player_id INTEGER NOT NULL,
                bookmaker_id INTEGER NOT NULL,
                game_id INTEGER NOT NULL,
                bet_type TEXT NOT NULL,
                line_over REAL NOT NULL,
                odds_over REAL NOT NULL,
                odds_under REAL NOT NULL,
                calculated_edge REAL NOT NULL DEFAULT 0.0,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE,
                FOREIGN KEY (bookmaker_id) REFERENCES bookmakers(bookmaker_id),
                FOREIGN KEY (game_id) REFERENCES games(game_id) ON DELETE CASCADE
            );
            CREATE TABLE bet_tracker (
                bet_id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                prop_id INTEGER NOT NULL,
                taken_odds REAL NOT NULL,
                stake_amount REAL NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending',
                notes TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                FOREIGN KEY (prop_id) REFERENCES props(prop_id) ON DELETE CASCADE
            );
            CREATE TABLE player_heatmaps (
                heatmap_id INTEGER PRIMARY KEY AUTOINCREMENT,
                player_id INTEGER NOT NULL,
                field_zone TEXT NOT NULL,
                attempts INTEGER NOT NULL DEFAULT 0,
                yards_gained INTEGER NOT NULL DEFAULT 0,
                success_rate REAL NOT NULL DEFAULT 0.0,
                FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE
            );
            CREATE TABLE coverage_splits (
                split_id INTEGER PRIMARY KEY AUTOINCREMENT,
                player_id INTEGER NOT NULL,
                coverage_type TEXT NOT NULL,
                targets INTEGER NOT NULL DEFAULT 0,
                receptions INTEGER NOT NULL DEFAULT 0,
                catch_rate REAL NOT NULL DEFAULT 0.0,
                FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE
            );
            CREATE TABLE player_routes (
                route_id INTEGER PRIMARY KEY AUTOINCREMENT,
                player_id INTEGER NOT NULL,
                route_type TEXT NOT NULL,
                targets INTEGER NOT NULL DEFAULT 0,
                receptions INTEGER NOT NULL DEFAULT 0,
                yards_gained INTEGER NOT NULL DEFAULT 0,
                catch_rate REAL NOT NULL DEFAULT 0.0,
                FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE
            );
            CREATE TABLE player_game_logs (
                log_id INTEGER PRIMARY KEY AUTOINCREMENT,
                player_id INTEGER NOT NULL,
                opponent_abbr TEXT NOT NULL,
                stat_type TEXT NOT NULL,
                stat_value REAL NOT NULL,
                game_date TEXT NOT NULL,
                is_home INTEGER NOT NULL DEFAULT 1,
                FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE
            );
            CREATE TABLE odds_cache (
                cache_id INTEGER PRIMARY KEY AUTOINCREMENT,
                cache_key TEXT NOT NULL UNIQUE,
                sport_key TEXT NOT NULL,
                response_data TEXT NOT NULL,
                fetched_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                expires_at TEXT NOT NULL
            );
        ");

        $adminHash = password_hash('AdminPass123!', PASSWORD_BCRYPT);
        $userHash = password_hash('UserPass123!', PASSWORD_BCRYPT);

        $pdo->exec("
            INSERT INTO roles (role_id, role_name) VALUES (1, 'admin'), (2, 'user');
            INSERT INTO users (user_id, role_id, full_name, email, password_hash) VALUES
                (1, 1, 'Admin User', 'admin@matchupiq.com', '{$adminHash}'),
                (2, 2, 'Standard User', 'user@matchupiq.com', '{$userHash}');
            INSERT INTO sports (sport_id, name, slug) VALUES
                (1, 'NFL', 'nfl'),
                (2, 'Liga MX', 'ligamx');
            INSERT INTO teams (team_id, sport_id, name, abbreviation, defensive_rank) VALUES
                (1, 1, 'Kansas City Chiefs', 'KC', 8),
                (2, 1, 'San Francisco 49ers', 'SF', 12),
                (3, 2, 'Club America', 'AME', 5),
                (4, 2, 'Chivas Guadalajara', 'GDL', 14);
            INSERT INTO players (player_id, team_id, name, position, stat_average) VALUES
                (1, 1, 'Patrick Mahomes', 'QB', 285.5),
                (2, 1, 'Travis Kelce', 'TE', 72.4),
                (3, 1, 'Isiah Pacheco', 'RB', 74.0),
                (4, 2, 'Brock Purdy', 'QB', 252.0),
                (5, 3, 'Henry Martin', 'ST', 1.8);
            INSERT INTO games (game_id, sport_id, home_team_id, away_team_id, game_date) VALUES
                (1, 1, 1, 2, '2026-12-20 18:00:00'),
                (2, 2, 3, 4, '2026-12-21 20:00:00');
            INSERT INTO bookmakers (bookmaker_id, name, affiliate_url) VALUES
                (1, 'DraftKings', 'https://draftkings.com'),
                (2, 'FanDuel', 'https://fanduel.com'),
                (3, 'BetMGM', 'https://betmgm.com');
            INSERT INTO props (prop_id, player_id, bookmaker_id, game_id, bet_type, line_over, odds_over, odds_under, calculated_edge) VALUES
                (1, 1, 1, 1, 'passing_yards', 265.5, 1.95, 1.85, 11.2),
                (2, 1, 2, 1, 'passing_yards', 265.5, 2.02, 1.80, 12.1),
                (3, 2, 1, 1, 'receiving_yards', 64.5, 1.91, 1.89, 8.4),
                (4, 5, 3, 2, 'goals', 0.5, 2.10, 1.72, 6.5);
            INSERT INTO player_heatmaps (player_id, field_zone, attempts, yards_gained, success_rate) VALUES
                (3, 'left_end', 14, 72, 57.1),
                (3, 'middle', 52, 260, 65.4),
                (3, 'right_end', 18, 90, 61.1);
            INSERT INTO coverage_splits (player_id, coverage_type, targets, receptions, catch_rate) VALUES
                (2, 'man', 35, 26, 74.29),
                (2, 'zone', 58, 46, 79.31);
            INSERT INTO player_routes (player_id, route_type, targets, receptions, yards_gained, catch_rate) VALUES
                (2, 'slant', 18, 15, 165, 83.33),
                (2, 'dig', 22, 17, 210, 77.27);
            INSERT INTO player_game_logs (player_id, opponent_abbr, stat_type, stat_value, game_date, is_home) VALUES
                (1, 'BUF', 'passing_yards', 310.0, '2026-12-07', 1),
                (1, 'BAL', 'passing_yards', 275.0, '2026-11-30', 0),
                (1, 'CIN', 'passing_yards', 290.0, '2026-11-23', 1);
            INSERT INTO odds_cache (cache_key, sport_key, response_data, fetched_at, expires_at) VALUES
                ('odds_americanfootball_nfl_h2h', 'americanfootball_nfl', '[{\"id\":\"ev1\"}]', '2026-12-14 12:00:00', '2099-01-01 00:00:00');
        ");

        return $pdo;
    }

    public static function captureResponse(callable $fn): ResponseSentException
    {
        try {
            $fn();
        } catch (ResponseSentException $e) {
            return $e;
        }
        throw new RuntimeException('Expected ResponseSentException was not thrown.');
    }
}
