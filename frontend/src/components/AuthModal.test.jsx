import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import AuthModal from './AuthModal.jsx';

vi.mock('../services/authService.js', () => ({
  loginUser: vi.fn(),
  registerUser: vi.fn(),
}));

import { loginUser, registerUser } from '../services/authService.js';

describe('AuthModal', () => {
  it('returns null when closed and syncs mode with initialMode on open', () => {
    const { rerender, container } = render(
      <AuthModal isOpen={false} onClose={vi.fn()} initialMode="login" onAuthSuccess={vi.fn()} />
    );
    expect(container.firstChild).toBeNull();

    rerender(<AuthModal isOpen onClose={vi.fn()} initialMode="register" onAuthSuccess={vi.fn()} />);
    expect(screen.getByRole('heading', { name: 'Crear Cuenta' })).toBeInTheDocument();

    rerender(<AuthModal isOpen onClose={vi.fn()} initialMode="login" onAuthSuccess={vi.fn()} />);
    expect(screen.getByRole('heading', { name: 'Iniciar Sesión' })).toBeInTheDocument();
  });

  it('submits login successfully and handles backend errors and exceptions', async () => {
    const onAuthSuccess = vi.fn();
    const onClose = vi.fn();
    loginUser.mockResolvedValueOnce({ success: false, message: 'Credenciales incorrectas' });

    render(<AuthModal isOpen onClose={onClose} initialMode="login" onAuthSuccess={onAuthSuccess} />);

    fireEvent.change(screen.getByPlaceholderText('ejemplo@correo.com'), { target: { value: 'a@b.com' } });
    fireEvent.change(screen.getByPlaceholderText('••••••••'), { target: { value: 'wrong' } });
    fireEvent.click(screen.getByRole('button', { name: 'Entrar a MatchupIQ' }));

    expect(await screen.findByText('Credenciales incorrectas')).toBeInTheDocument();
    expect(onClose).not.toHaveBeenCalled();

    loginUser.mockRejectedValueOnce(new Error('Boom'));
    fireEvent.click(screen.getByRole('button', { name: 'Entrar a MatchupIQ' }));
    expect(await screen.findByText('Ocurrió un error inesperado')).toBeInTheDocument();

    loginUser.mockResolvedValueOnce({ success: true, user: { user_id: 1, email: 'a@b.com' } });
    fireEvent.click(screen.getByRole('button', { name: 'Entrar a MatchupIQ' }));
    await waitFor(() => expect(onAuthSuccess).toHaveBeenCalledWith({ user_id: 1, email: 'a@b.com' }));
    expect(onClose).toHaveBeenCalled();
  });

  it('switches between modes, validates blank full name, and submits registration', async () => {
    const onAuthSuccess = vi.fn();
    const onClose = vi.fn();

    render(<AuthModal isOpen onClose={onClose} initialMode="login" onAuthSuccess={onAuthSuccess} />);

    fireEvent.click(screen.getByRole('button', { name: 'Regístrate aquí' }));
    expect(screen.getByRole('heading', { name: 'Crear Cuenta' })).toBeInTheDocument();

    fireEvent.change(screen.getByPlaceholderText('Juan Pérez'), { target: { value: '   ' } });
    fireEvent.change(screen.getByPlaceholderText('ejemplo@correo.com'), { target: { value: 'new@b.com' } });
    fireEvent.change(screen.getByPlaceholderText('••••••••'), { target: { value: 'Secret123!' } });
    fireEvent.click(screen.getByRole('button', { name: 'Registrarme' }));
    expect(await screen.findByText('El nombre completo es requerido.')).toBeInTheDocument();

    registerUser.mockResolvedValueOnce({ success: false, message: 'Correo duplicado' });
    fireEvent.change(screen.getByPlaceholderText('Juan Pérez'), { target: { value: 'Ana López' } });
    fireEvent.click(screen.getByRole('button', { name: 'Registrarme' }));
    expect(await screen.findByText('Correo duplicado')).toBeInTheDocument();

    registerUser.mockResolvedValueOnce({ success: true, user: { user_id: 5, full_name: 'Ana López' } });
    fireEvent.click(screen.getByRole('button', { name: 'Registrarme' }));
    await waitFor(() => expect(onAuthSuccess).toHaveBeenCalledWith({ user_id: 5, full_name: 'Ana López' }));

    fireEvent.click(screen.getByRole('button', { name: 'Inicia sesión' }));
    expect(screen.getByRole('heading', { name: 'Iniciar Sesión' })).toBeInTheDocument();
  });
});
