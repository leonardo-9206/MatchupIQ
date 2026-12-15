<?php
/**
 * HTTP controller for Bet Tracker CRUD endpoints, delegated to BetTrackerService.
 */

require_once __DIR__ . '/../services/BetTrackerService.php';
require_once __DIR__ . '/../middlewares/AuthMiddleware.php';
require_once __DIR__ . '/../middlewares/Validator.php';
require_once __DIR__ . '/../config/Response.php';

class TrackerController
{
    private BetTrackerService $trackerService;

    public function __construct(?BetTrackerService $trackerService = null)
    {
        $this->trackerService = $trackerService ?? new BetTrackerService();
    }

    /**
     * Lists user bets and summary performance metrics with optional validated status filter.
     * GET /api/tracker/index.php?status=pending
     */
    public function index(): void
    {
        $currentUser = AuthMiddleware::requireAuth();
        $userId = (int) $currentUser['user_id'];

        $status = null;
        if (isset($_GET['status']) && is_string($_GET['status']) && trim($_GET['status']) !== '') {
            $status = trim($_GET['status']);
            $validator = Validator::make(['status' => $status], [
                'status' => 'in:pending,won,lost,void',
            ]);
            if ($validator->fails()) {
                Response::error('Invalid status filter.', 422, $validator->errors());
            }
        }

        try {
            $result = $this->trackerService->getUserBetsWithMetrics($userId, $status);

            Response::success('User bets and metrics retrieved successfully.', $result, 200);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('Tracker Controller Index Error: ' . $e->getMessage());
            Response::error('Failed to retrieve bet history.', 500);
        }
    }

    /**
     * Logs a new bet for the authenticated user.
     * POST /api/tracker/create.php
     */
    public function create(): void
    {
        $currentUser = AuthMiddleware::requireAuth();
        $userId = (int) $currentUser['user_id'];

        $raw = Response::readRawInput();
        $input = json_decode($raw ?: '', true) ?: [];

        $validator = Validator::make($input, [
            'prop_id'      => 'required|integer|min:1',
            'taken_odds'   => 'required|numeric|min:1.01',
            'stake_amount' => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            Response::error('Validation failed for bet creation.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $propId = (int) $validated['prop_id'];
        $takenOdds = (float) $validated['taken_odds'];
        $stakeAmount = (float) $validated['stake_amount'];
        $notes = isset($input['notes']) && is_string($input['notes']) ? trim($input['notes']) : null;

        if (!$this->trackerService->propExists($propId)) {
            Response::error('Referenced prop does not exist.', 404);
        }

        try {
            $createdBet = $this->trackerService->createBet($userId, $propId, $takenOdds, $stakeAmount, $notes);

            Response::success('Bet logged successfully.', ['bet' => $createdBet], 201);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('Tracker Controller Create Error: ' . $e->getMessage());
            Response::error('Failed to log bet.', 500);
        }
    }

    /**
     * Partially or fully updates an existing bet owned by the current user.
     */
    public function update(): void
    {
        $currentUser = AuthMiddleware::requireAuth();
        $userId = (int) $currentUser['user_id'];

        $raw = Response::readRawInput();
        $input = json_decode($raw ?: '', true) ?: [];

        $hasStatus = array_key_exists('status', $input);
        $hasNotes = array_key_exists('notes', $input);

        $rules = ['bet_id' => 'required|integer|min:1'];
        if ($hasStatus) {
            $rules['status'] = 'required|in:pending,won,lost,void';
        }

        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            Response::error('Validation failed for bet update.', 422, $validator->errors());
        }

        if (!$hasStatus && !$hasNotes) {
            Response::error('At least one of "status" or "notes" must be provided.', 422, [
                'update' => 'Provide status, notes, or both.',
            ]);
        }

        $validated = $validator->validated();
        $betId = (int) $validated['bet_id'];

        $updateFields = [];
        if ($hasStatus) {
            $updateFields['status'] = (string) $validated['status'];
        }
        if ($hasNotes) {
            $updateFields['notes'] = is_string($input['notes']) ? trim($input['notes']) : null;
        }

        try {
            $updatedBet = $this->trackerService->updateBet($userId, $betId, $updateFields);

            if (!$updatedBet) {
                Response::error('Bet not found.', 404);
            }

            Response::success('Bet updated successfully.', ['bet' => $updatedBet], 200);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('Tracker Controller Update Error: ' . $e->getMessage());
            Response::error('Failed to update bet.', 500);
        }
    }

    /**
     * Deletes a bet owned by the current user (`bet_id` or `id` via JSON or query string).
     */
    public function delete(): void
    {
        $currentUser = AuthMiddleware::requireAuth();
        $userId = (int) $currentUser['user_id'];

        $raw = Response::readRawInput();
        $input = json_decode($raw ?: '', true) ?: [];

        $rawId = $input['bet_id'] ?? $input['id'] ?? $_GET['bet_id'] ?? $_GET['id'] ?? null;
        $betId = filter_var($rawId, FILTER_VALIDATE_INT);

        if (!$betId || $betId <= 0) {
            Response::error('A valid integer "bet_id" or "id" is required.', 400);
        }

        try {
            $deleted = $this->trackerService->deleteBet($userId, (int) $betId);

            if (!$deleted) {
                Response::error('Bet not found.', 404);
            }

            Response::success('Bet removed successfully.', null, 200);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('Tracker Controller Delete Error: ' . $e->getMessage());
            Response::error('Failed to delete bet.', 500);
        }
    }
}
