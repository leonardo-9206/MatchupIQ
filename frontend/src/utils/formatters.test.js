import { describe, it, expect } from 'vitest';
import { BET_TYPE_LABELS, formatBetType, formatAmericanOdds } from './formatters.js';

describe('formatters', () => {
  describe('formatBetType', () => {
    it('maps every known snake_case key to its Spanish label', () => {
      for (const [key, label] of Object.entries(BET_TYPE_LABELS)) {
        expect(formatBetType(key)).toBe(label);
      }
      expect(formatBetType('  PASSING_YARDS  ')).toBe('Yardas por Pase');
    });

    it('returns default label for empty or non-string values', () => {
      expect(formatBetType(null)).toBe('Player Prop');
      expect(formatBetType(undefined)).toBe('Player Prop');
      expect(formatBetType('')).toBe('Player Prop');
      expect(formatBetType(123)).toBe('Player Prop');
    });

    it('keeps human-readable labels containing spaces unchanged', () => {
      expect(formatBetType('Yardas Totales')).toBe('Yardas Totales');
    });

    it('title-cases unknown snake_case keys', () => {
      expect(formatBetType('longest_reception')).toBe('Longest Reception');
      expect(formatBetType('interceptions__thrown')).toBe('Interceptions  Thrown');
    });
  });

  describe('formatAmericanOdds', () => {
    it('returns em-dash for invalid, NaN, or <= 1.0 decimal odds', () => {
      expect(formatAmericanOdds(1.0)).toBe('—');
      expect(formatAmericanOdds(0.5)).toBe('—');
      expect(formatAmericanOdds(-1.5)).toBe('—');
      expect(formatAmericanOdds(NaN)).toBe('—');
      expect(formatAmericanOdds('invalid')).toBe('—');
    });

    it('formats positive American odds when decimal >= 2.0', () => {
      expect(formatAmericanOdds(2.0)).toBe('+100');
      expect(formatAmericanOdds(2.1)).toBe('+110');
      expect(formatAmericanOdds('2.50')).toBe('+150');
    });

    it('formats negative American odds when 1.0 < decimal < 2.0', () => {
      expect(formatAmericanOdds(1.91)).toBe('-110');
      expect(formatAmericanOdds(1.5)).toBe('-200');
    });
  });
});
