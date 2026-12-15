import { test, expect, propCard } from './fixtures.js';

test.describe('Dashboard, filters, and StatsDrawer', () => {
  test('loads props, keeps fixed Todos count across NFL and Liga MX filters, searches, and opens StatsDrawer', async ({ page }) => {
    await page.goto('/');

    // Initial load: all 4 fixture props, Todos (4) fixed, no admin button for guest
    await expect(page.getByRole('button', { name: 'Todos (4)' })).toBeVisible();
    await expect(page.getByText('Actualizar Cuotas en Vivo')).toHaveCount(0);
    await expect(propCard(page, 'Patrick Mahomes')).toBeVisible();
    await expect(propCard(page, 'Henry Martín')).toBeVisible();

    // Filter NFL -> Todos (4) remains fixed, Liga MX card disappears
    await page.getByRole('button', { name: /NFL/i }).click();
    await expect(page.getByRole('button', { name: 'Todos (4)' })).toBeVisible();
    await expect(propCard(page, 'Patrick Mahomes')).toBeVisible();
    await expect(propCard(page, 'Henry Martín')).toHaveCount(0);

    // Filter Liga MX -> Todos (4) remains fixed, Henry Martín visible
    await page.getByRole('button', { name: /Liga MX/i }).click();
    await expect(page.getByRole('button', { name: 'Todos (4)' })).toBeVisible();
    await expect(propCard(page, 'Henry Martín')).toBeVisible();
    await expect(propCard(page, 'Patrick Mahomes')).toHaveCount(0);

    // Return to Todos and search by player name
    await page.getByRole('button', { name: 'Todos (4)' }).click();
    const searchInput = page.getByPlaceholder('Buscar por jugador, equipo o estadística...');
    await searchInput.fill('Mahomes');
    await expect(propCard(page, 'Patrick Mahomes')).toBeVisible();
    await expect(propCard(page, 'Travis Kelce')).toHaveCount(0);

    // Open StatsDrawer and verify comparative odds, recent games, and close button
    await propCard(page, 'Patrick Mahomes').getByRole('button', { name: /Estadísticas y Momios/i }).click();
    await expect(page.getByText('Momios en Estados Unidos')).toBeVisible();
    await expect(page.getByText('★ Mejor Precio del Mercado')).toBeVisible();
    await expect(page.getByText('310 ✓ SUPERÓ')).toBeVisible();

    await page.getByRole('button', { name: 'Cerrar panel de estadísticas' }).click();
    await expect(page.getByText('Momios en Estados Unidos')).toBeHidden();
  });
});
