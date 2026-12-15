<?php
/**
 * PropsController
 * Thin HTTP orchestrator for player props, odds, and Value Edge endpoints.
 * Delegates persistence to PropRepositoryInterface and enrichment/calculations to PropEnrichmentService.
 */

require_once __DIR__ . '/../repositories/PropRepository.php';
require_once __DIR__ . '/../services/PropEnrichmentService.php';
require_once __DIR__ . '/../middlewares/Validator.php';
require_once __DIR__ . '/../config/Response.php';

class PropsController
{
    private PropRepositoryInterface $propRepository;
    private PropEnrichmentService $propEnrichmentService;

    public function __construct(
        ?PropRepositoryInterface $propRepository = null,
        ?PropEnrichmentService $propEnrichmentService = null
    ) {
        $this->propRepository = $propRepository ?? new PropRepository();
        $this->propEnrichmentService = $propEnrichmentService ?? new PropEnrichmentService();
    }

    /**
     * Lists all props with optional sport filtering and pagination limits.
     * GET /api/props/index.php?sport=nfl&limit=20
     */
    public function index(): void
    {
        try {
            $sport = isset($_GET['sport']) && is_string($_GET['sport']) ? trim($_GET['sport']) : null;
            $limit = isset($_GET['limit']) ? max(1, min(500, (int) $_GET['limit'])) : 300;

            $props = $this->propRepository->getAll($sport, $limit);
            $enrichedProps = $this->propEnrichmentService->enrichPropsCollection($props);

            Response::success('Props retrieved successfully.', [
                'total'  => count($enrichedProps),
                'filter' => [
                    'sport' => $sport,
                    'limit' => $limit,
                ],
                'props'  => $enrichedProps,
            ], 200);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('Props Controller Error: ' . $e->getMessage());
            Response::error('Failed to retrieve props.', 500);
        }
    }

    /**
     * Displays a single prop by ID with full Edge analytical breakdown and recent game trends.
     * GET /api/props/show.php?id=1
     */
    public function show(): void
    {
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;

        if (!$id || $id <= 0) {
            Response::error('A valid integer "id" parameter is required.', 400);
        }

        try {
            $prop = $this->propRepository->findById((int) $id);

            if (!$prop) {
                Response::error('Prop not found.', 404);
            }

            $peerProps = $this->propRepository->findByPlayerAndBetType($prop->playerId, $prop->betType);
            $enriched = $this->propEnrichmentService->enrichProp($prop, null, $peerProps);

            Response::success('Prop retrieved successfully.', ['prop' => $enriched], 200);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('Props Controller Show Error: ' . $e->getMessage());
            Response::error('Failed to retrieve prop details.', 500);
        }
    }

    /**
     * On-demand calculation endpoint: computes Edge for custom arbitrary parameters.
     * POST /api/props/calculate-edge.php
     */
    public function calculateCustomEdge(): void
    {
        $raw = Response::readRawInput();
        $input = json_decode($raw ?: '', true) ?: [];

        $validator = Validator::make($input, [
            'player_average' => 'required|numeric|min:0',
            'line'           => 'required|numeric|min:0.1',
            'odds'           => 'required|numeric',
            'defensive_rank' => 'integer|min:1|max:32',
        ]);

        if ($validator->fails()) {
            Response::error('Validation failed for edge calculation parameters.', 422, $validator->errors());
        }

        $validated = $validator->validated();
        $analysis = $this->propEnrichmentService->calculateCustomEdge(
            (float) $validated['player_average'],
            (float) $validated['line'],
            (float) $validated['odds'],
            isset($validated['defensive_rank']) ? (int) $validated['defensive_rank'] : 16
        );

        Response::success('Value Edge calculated successfully.', ['analysis' => $analysis], 200);
    }
}
