<?php
/**
 * SystemStatsRepositoryInterface
 * Contract for database telemetry, row counts, and sync indicators.
 */

interface SystemStatsRepositoryInterface
{
    public function measurePingMs(): float;

    /**
     * @return array<string, int>
     */
    public function getTableRowCounts(): array;

    /**
     * @return array{active: bool, fetched_at: ?string, expires_at: ?string}
     */
    public function getLatestOddsCacheStatus(): array;

    public function getLatestGameLogDate(): ?string;
}
