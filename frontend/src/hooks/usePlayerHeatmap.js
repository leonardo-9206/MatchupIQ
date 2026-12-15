import useTacticsData from './useTacticsData.js';
import { getPlayerHeatmap } from '../services/tacticsService.js';

/**
 * Loads heatmap zones for a player whenever playerId changes.
 * Passing null or undefined skips the network request.
 */
export default function usePlayerHeatmap(playerId) {
  const state = useTacticsData(getPlayerHeatmap, playerId);
  return { ...state, zones: state.zones ?? [] };
}
