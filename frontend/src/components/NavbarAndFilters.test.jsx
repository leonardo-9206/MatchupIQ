import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import Navbar from './Navbar.jsx';
import HeroFilters from './HeroFilters.jsx';

describe('Navbar', () => {
  it('renders guest actions and hides Admin Panel tab', () => {
    const onSelectTab = vi.fn();
    const onOpenLogin = vi.fn();
    const onOpenRegister = vi.fn();

    render(
      <Navbar
        activeTab="dashboard"
        onSelectTab={onSelectTab}
        currentUser={null}
        onOpenLogin={onOpenLogin}
        onOpenRegister={onOpenRegister}
        onLogout={vi.fn()}
        trackerBetsCount={0}
      />
    );

    expect(screen.queryByRole('button', { name: /Admin Panel/i })).not.toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: /Catálogo/i }));
    fireEvent.click(screen.getByRole('button', { name: /Bet Tracker/i }));
    fireEvent.click(screen.getByRole('button', { name: /Dashboard/i }));
    expect(onSelectTab).toHaveBeenCalledWith('catalog');
    expect(onSelectTab).toHaveBeenCalledWith('tracker');
    expect(onSelectTab).toHaveBeenCalledWith('dashboard');

    fireEvent.click(screen.getByRole('button', { name: /Ingresar/i }));
    fireEvent.click(screen.getByRole('button', { name: /Registro/i }));
    expect(onOpenLogin).toHaveBeenCalledTimes(1);
    expect(onOpenRegister).toHaveBeenCalledTimes(1);
  });

  it('renders admin tab, pending tracker badge, and user profile + logout', () => {
    const onSelectTab = vi.fn();
    const onLogout = vi.fn();

    render(
      <Navbar
        activeTab="admin"
        onSelectTab={onSelectTab}
        currentUser={{ full_name: 'Carlos Admin', email: 'admin@matchupiq.com', role_name: 'admin' }}
        onOpenLogin={vi.fn()}
        onOpenRegister={vi.fn()}
        onLogout={onLogout}
        trackerBetsCount={3}
      />
    );

    expect(screen.getByText('3')).toBeInTheDocument();
    expect(screen.getByText('Carlos Admin')).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: /Admin Panel/i }));
    expect(onSelectTab).toHaveBeenCalledWith('admin');

    fireEvent.click(screen.getByTitle('Cerrar Sesión'));
    expect(onLogout).toHaveBeenCalledTimes(1);
  });

  it('falls back to email and initial U when full_name is missing', () => {
    render(
      <Navbar
        activeTab="tracker"
        onSelectTab={vi.fn()}
        currentUser={{ email: 'user@test.com' }}
        onOpenLogin={vi.fn()}
        onOpenRegister={vi.fn()}
        onLogout={vi.fn()}
      />
    );

    expect(screen.getByText('U')).toBeInTheDocument();
    expect(screen.getByText('user@test.com')).toBeInTheDocument();
    expect(screen.getByText('Usuario')).toBeInTheDocument();
  });
});

describe('HeroFilters', () => {
  it('hides admin sync button for non-admins and triggers sport + search callbacks', () => {
    const onSelectSport = vi.fn();
    const onSearchChange = vi.fn();

    render(
      <HeroFilters
        selectedSport="all"
        onSelectSport={onSelectSport}
        searchQuery="Mahomes"
        onSearchChange={onSearchChange}
        totalPropsCount={42}
        isAdmin={false}
      />
    );

    expect(screen.queryByText(/Actualizar Cuotas en Vivo/i)).not.toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Todos (42)' })).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: /NFL/i }));
    fireEvent.click(screen.getByRole('button', { name: /Liga MX/i }));
    fireEvent.click(screen.getByRole('button', { name: 'Todos (42)' }));
    expect(onSelectSport).toHaveBeenCalledWith('nfl');
    expect(onSelectSport).toHaveBeenCalledWith('ligamx');
    expect(onSelectSport).toHaveBeenCalledWith('all');

    fireEvent.change(screen.getByPlaceholderText(/Buscar por jugador/i), { target: { value: 'Kelce' } });
    expect(onSearchChange).toHaveBeenCalledWith('Kelce');

    fireEvent.click(screen.getByRole('button', { name: 'Limpiar' }));
    expect(onSearchChange).toHaveBeenCalledWith('');
  });

  it('shows admin live sync button, loading label, success, and error banners', () => {
    const onRefreshOdds = vi.fn();
    const { rerender } = render(
      <HeroFilters
        selectedSport="nfl"
        onSelectSport={vi.fn()}
        searchQuery=""
        onSearchChange={vi.fn()}
        totalPropsCount={10}
        isAdmin
        isRefreshingOdds={false}
        onRefreshOdds={onRefreshOdds}
        refreshSuccessMsg="Sincronizado"
      />
    );

    fireEvent.click(screen.getByRole('button', { name: /Actualizar Cuotas en Vivo/i }));
    expect(onRefreshOdds).toHaveBeenCalledTimes(1);
    expect(screen.getByText('Sincronizado')).toBeInTheDocument();

    rerender(
      <HeroFilters
        selectedSport="ligamx"
        onSelectSport={vi.fn()}
        searchQuery=""
        onSearchChange={vi.fn()}
        totalPropsCount={10}
        isAdmin
        isRefreshingOdds
        onRefreshOdds={onRefreshOdds}
        refreshErrorMsg="Error de red"
      />
    );

    expect(screen.getByText('Sincronizando cuotas...')).toBeInTheDocument();
    expect(screen.getByText('Error de red')).toBeInTheDocument();
  });
});
