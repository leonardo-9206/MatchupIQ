import { test, expect } from './fixtures.js';

test.describe('Authentication and Bet Tracker CRUD', () => {
  test('registers user, logs out, logs back in, and runs full Bet Tracker CRUD with reload persistence', async ({ page }) => {
    await page.goto('/');

    // 1. Bet Tracker guest guard
    await page.getByRole('button', { name: /Mis Apuestas/i }).click();
    await expect(page.getByText('Inicia sesión para acceder a Mis Apuestas')).toBeVisible();

    // 2. Register opens directly in "Crear Cuenta" mode
    await page.getByRole('button', { name: 'Registro' }).click();
    await expect(page.getByRole('heading', { name: 'Crear Cuenta' })).toBeVisible();

    await page.getByPlaceholder('Juan Pérez').fill('Analista E2E');
    await page.getByPlaceholder('ejemplo@correo.com').fill('e2e@matchupiq.com');
    await page.getByPlaceholder('••••••••').fill('Password123!');
    await page.getByRole('button', { name: 'Registrarme' }).click();

    await expect(page.getByText('Analista E2E')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Seguimiento Personal de Apuestas' })).toBeVisible();

    // 3. Create bet manually via prop selector
    await page.getByRole('button', { name: 'Registrar Nueva Apuesta' }).click();
    await expect(page.getByLabel('Seleccionar Proposición')).toBeVisible();
    await page.getByPlaceholder('200').fill('250');
    await page.getByPlaceholder(/Rival permite/i).fill('Pick E2E inicial');
    await page.getByRole('button', { name: 'Guardar en Tracker' }).click();

    await expect(page.getByText('Pick E2E inicial')).toBeVisible();

    // 4. Edit note inline
    await page.getByTitle('Editar Notas').click();
    await page.getByPlaceholder('Escribe tus notas de análisis...').fill('Nota actualizada E2E');
    await page.getByRole('button', { name: 'Guardar' }).click();
    await expect(page.getByText('Nota actualizada E2E')).toBeVisible();

    // 5. Update status to Won (preserving notes)
    await page.getByTitle('Marcar como Ganada').click();
    await expect(page.getByRole('button', { name: 'Ganadas (1)' })).toBeVisible();
    await expect(page.getByText('Nota actualizada E2E')).toBeVisible();

    // 6. Delete bet and confirm removal persists after page reload
    await page.getByTitle('Eliminar Apuesta').click();
    await expect(page.getByText(/No tienes apuestas registradas/)).toBeVisible();

    await page.reload();
    await page.getByRole('button', { name: /Mis Apuestas/i }).click();
    await expect(page.getByText(/No tienes apuestas registradas/)).toBeVisible();

    // 7. Logout and login again
    await page.getByTitle('Cerrar Sesión').click();
    await expect(page.getByText('Inicia sesión para acceder a Mis Apuestas')).toBeVisible();

    await page.getByRole('button', { name: 'Ingresar' }).click();
    await expect(page.getByRole('heading', { name: 'Iniciar Sesión' })).toBeVisible();
    await page.getByPlaceholder('ejemplo@correo.com').fill('e2e@matchupiq.com');
    await page.getByPlaceholder('••••••••').fill('Password123!');
    await page.getByRole('button', { name: 'Entrar a MatchupIQ' }).click();
    await expect(page.getByRole('heading', { name: 'Seguimiento Personal de Apuestas' })).toBeVisible();
  });
});
