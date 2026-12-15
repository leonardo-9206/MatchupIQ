import { test, expect } from './fixtures.js';

test.describe('Admin Panel RBAC and Catalogs CRUD', () => {
  test('hides admin panel for standard users and allows admin to view KPIs and CRUD teams/players', async ({ page }) => {
    page.on('dialog', (dialog) => dialog.accept());

    await page.goto('/');

    // 1. Standard user cannot see Admin Panel tab
    await page.getByRole('button', { name: 'Ingresar' }).click();
    await page.getByPlaceholder('ejemplo@correo.com').fill('user@matchupiq.com');
    await page.getByPlaceholder('••••••••').fill('Password123!');
    await page.getByRole('button', { name: 'Entrar a MatchupIQ' }).click();

    await expect(page.getByText('Analista E2E')).toBeVisible();
    await expect(page.getByRole('button', { name: /Panel Admin/i })).toHaveCount(0);

    // 2. Logout and login as Admin
    await page.getByTitle('Cerrar Sesión').click();
    await page.getByRole('button', { name: 'Ingresar' }).click();
    await page.getByPlaceholder('ejemplo@correo.com').fill('admin@matchupiq.com');
    await page.getByPlaceholder('••••••••').fill('AdminPass123!');
    await page.getByRole('button', { name: 'Entrar a MatchupIQ' }).click();

    await expect(page.getByRole('button', { name: /Panel Admin/i })).toBeVisible();
    await page.getByRole('button', { name: /Panel Admin/i }).click();

    // 3. Real telemetry KPIs & dynamic average defensive rank ((8 + 5) / 2 = #6.5)
    await expect(page.getByText('4.2 ms')).toBeVisible();
    await expect(page.getByText('#6.5')).toBeVisible();

    // 4. Create, Edit (prefilled!), and Delete a Player
    await page.getByRole('button', { name: 'Nuevo Jugador' }).click();
    await page.getByPlaceholder('Ej. Patrick Mahomes').fill('Xavier Worthy');
    await page.getByPlaceholder('Ej. 282.40').fill('64.5');
    await page.getByRole('button', { name: 'Guardar' }).click();
    await expect(page.getByText('Xavier Worthy')).toBeVisible();

    const worthyRow = page.locator('tr', { hasText: 'Xavier Worthy' });
    await worthyRow.getByTitle('Editar Jugador').click();
    await expect(page.getByPlaceholder('Ej. Patrick Mahomes')).toHaveValue('Xavier Worthy');
    await page.getByPlaceholder('Ej. Patrick Mahomes').fill('Xavier Worthy Jr');
    await page.getByRole('button', { name: 'Actualizar', exact: true }).click();
    await expect(page.getByText('Xavier Worthy Jr')).toBeVisible();

    await page.locator('tr', { hasText: 'Xavier Worthy Jr' }).getByTitle('Eliminar Jugador').click();
    await expect(page.getByText('Xavier Worthy Jr')).toHaveCount(0);

    // 5. Switch to Teams catalog: verify 409 conflict on team with players, plus create/edit/delete team
    await page.getByRole('button', { name: /Catálogo de Equipos/i }).click();
    await page.locator('tr', { hasText: 'Kansas City Chiefs' }).getByTitle('Eliminar Equipo').click();
    await expect(page.getByRole('alert')).toContainText('Cannot delete team with associated players.');

    await page.getByRole('button', { name: 'Nuevo Equipo' }).click();
    await page.getByPlaceholder('Ej. Kansas City Chiefs').fill('Buffalo Bills');
    await page.getByPlaceholder('KC').fill('BUF');
    await page.getByRole('button', { name: 'Guardar' }).click();
    await expect(page.getByText('Buffalo Bills')).toBeVisible();

    const billsRow = page.locator('tr', { hasText: 'Buffalo Bills' });
    await billsRow.getByTitle('Editar Equipo').click();
    await expect(page.getByPlaceholder('Ej. Kansas City Chiefs')).toHaveValue('Buffalo Bills');
    await page.getByPlaceholder('Ej. Kansas City Chiefs').fill('Buffalo Bills NFL');
    await page.getByRole('button', { name: 'Actualizar', exact: true }).click();
    await expect(page.getByText('Buffalo Bills NFL')).toBeVisible();

    await page.locator('tr', { hasText: 'Buffalo Bills NFL' }).getByTitle('Eliminar Equipo').click();
    await expect(page.getByText('Buffalo Bills NFL')).toHaveCount(0);
  });
});
