import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import AddBetModal from './AddBetModal.jsx';
import BetTrackerView from './BetTrackerView.jsx';

const propsCatalog = [
  {
    prop_id: 1,
    player_name: 'Patrick Mahomes',
    player_position: 'QB',
    team_name: 'Kansas City Chiefs',
    team_abbreviation: 'KC',
    bet_type: 'passing_yards',
    line_over: 265.5,
    odds_over: 1.95,
    american_odds: '-105',
    calculated_edge: 11.2,
    best_bookmaker: 'Bovada',
    bookmakers_odds: [
      { name: 'Bovada', decimal: 2.05, over: '+105' },
      { name: 'FanDuel', decimal: 1.91, over: '-110' },
    ],
  },
  {
    prop_id: 2,
    player_name: 'Travis Kelce',
    player_position: 'TE',
    team_name: 'Kansas City Chiefs',
    team_abbreviation: 'KC',
    bet_type: 'receiving_yards',
    line_over: 68.5,
    odds_over: 2.1,
    calculated_edge: -1.5,
    best_bookmaker: 'DraftKings',
    bookmakers_odds: [],
  },
];

const sampleBets = [
  {
    bet_id: 10,
    player_name: 'Patrick Mahomes',
    player_position: 'QB',
    team_abbreviation: 'KC',
    opponent_abbreviation: 'SF',
    bet_type: 'passing_yards',
    line_over: 265.5,
    bookmaker_name: 'DraftKings',
    stake_amount: 100,
    taken_odds: 2.0,
    status: 'won',
    notes: 'Buena línea',
    created_at: '2026-12-10',
  },
  {
    bet_id: 11,
    player_name: 'Travis Kelce',
    player_position: 'TE',
    team_abbreviation: 'KC',
    bet_type: 'receiving_yards',
    line_over: 68.5,
    bookmaker_name: 'FanDuel',
    stake_amount: 50,
    taken_odds: 1.91,
    status: 'pending',
    notes: '',
    created_at: '2026-12-11',
  },
  {
    bet_id: 12,
    player_name: 'Isiah Pacheco',
    player_position: 'RB',
    team_abbreviation: 'KC',
    bet_type: 'rushing_yards',
    line_over: 64.5,
    bookmaker_name: 'BetMGM',
    stake_amount: 50,
    taken_odds: 1.9,
    status: 'lost',
    notes: null,
    created_at: '2026-12-12',
  },
];

describe('AddBetModal', () => {
  it('renders prop selector when opened manually without preselected prop and submits valid bet', async () => {
    const onBetAdded = vi.fn().mockResolvedValue({ success: true });
    const onClose = vi.fn();

    render(
      <AddBetModal isOpen onClose={onClose} prop={null} propsData={propsCatalog} onBetAdded={onBetAdded} />
    );

    const propSelect = screen.getByLabelText('Seleccionar Proposición');
    expect(propSelect).toHaveValue('1');

    // Bookmaker list includes custom bookmaker Bovada + FanDuel + USA defaults
    const bookmakerSelect = screen.getAllByRole('combobox')[1];
    expect(bookmakerSelect).toHaveValue('Bovada');
    fireEvent.change(bookmakerSelect, { target: { value: 'FanDuel' } });

    fireEvent.change(propSelect, { target: { value: '2' } });
    fireEvent.change(screen.getByPlaceholderText('200'), { target: { value: '150' } });
    fireEvent.change(screen.getByPlaceholderText(/Rival permite/i), { target: { value: 'Clave en zona roja' } });
    fireEvent.click(screen.getByRole('button', { name: 'Guardar en Tracker' }));

    await waitFor(() =>
      expect(onBetAdded).toHaveBeenCalledWith({
        prop_id: 2,
        taken_odds: 2.1,
        stake_amount: 150,
        bookmaker_name: 'DraftKings',
        notes: 'Clave en zona roja',
      })
    );
    expect(onClose).toHaveBeenCalled();
  });

  it('shows empty catalog warning, validates invalid stake, and keeps modal open on server error', async () => {
    const { rerender } = render(
      <AddBetModal isOpen onClose={vi.fn()} prop={null} propsData={[]} onBetAdded={vi.fn()} />
    );
    expect(screen.getByText(/No hay proposiciones cargadas/)).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Guardar en Tracker' })).toBeDisabled();

    const onBetAdded = vi.fn().mockResolvedValue({ success: false, message: 'Prop expirado' });
    rerender(
      <AddBetModal isOpen onClose={vi.fn()} prop={propsCatalog[0]} propsData={propsCatalog} onBetAdded={onBetAdded} />
    );

    const form = screen.getByRole('button', { name: 'Guardar en Tracker' }).closest('form');
    fireEvent.change(screen.getByPlaceholderText('200'), { target: { value: '0' } });
    fireEvent.submit(form);
    expect(await screen.findByText('El monto apostado debe ser mayor o igual a 1.')).toBeInTheDocument();

    fireEvent.change(screen.getByPlaceholderText('200'), { target: { value: '50' } });
    fireEvent.submit(form);
    expect(await screen.findByText('Prop expirado')).toBeInTheDocument();
  });
});

describe('BetTrackerView & BetCard', () => {
  it('filters bets by status, renders error banner, edits notes (preserving editor on failure), updates status, and deletes', async () => {
    const onUpdateStatus = vi.fn().mockResolvedValue({ success: true });
    const onUpdateNotes = vi
      .fn()
      .mockResolvedValueOnce({ success: false })
      .mockResolvedValueOnce({ success: true });
    const onDeleteBet = vi.fn().mockResolvedValue({ success: true });
    const onOpenAddModal = vi.fn();
    const onDismissError = vi.fn();

    render(
      <BetTrackerView
        bets={sampleBets}
        errorMessage="Error temporal"
        onDismissError={onDismissError}
        onUpdateStatus={onUpdateStatus}
        onUpdateNotes={onUpdateNotes}
        onDeleteBet={onDeleteBet}
        onOpenAddModal={onOpenAddModal}
      />
    );

    expect(screen.getByRole('alert')).toHaveTextContent('Error temporal');
    fireEvent.click(screen.getByLabelText('Cerrar error'));
    expect(onDismissError).toHaveBeenCalled();

    // Filter tabs
    fireEvent.click(screen.getByRole('button', { name: 'Pendientes (1)' }));
    expect(screen.getByText('Travis Kelce')).toBeInTheDocument();
    expect(screen.queryByText('Patrick Mahomes')).not.toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Ganadas (1)' }));
    expect(screen.getByText('Patrick Mahomes')).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Perdidas (1)' }));
    expect(screen.getByText('Isiah Pacheco')).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Todas (3)' }));

    // Edit note: failure keeps editor open; success closes it
    fireEvent.click(screen.getAllByTitle('Editar Notas')[0]);
    const input = screen.getByPlaceholderText('Escribe tus notas de análisis...');
    fireEvent.change(input, { target: { value: 'Nota editada' } });
    fireEvent.click(screen.getByRole('button', { name: 'Guardar' }));
    await waitFor(() => expect(onUpdateNotes).toHaveBeenCalledWith(10, 'Nota editada'));
    expect(screen.getByPlaceholderText('Escribe tus notas de análisis...')).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Guardar' }));
    await waitFor(() =>
      expect(screen.queryByPlaceholderText('Escribe tus notas de análisis...')).not.toBeInTheDocument()
    );

    // Open and cancel inline note editor
    fireEvent.click(screen.getAllByTitle('Editar Notas')[0]);
    fireEvent.click(screen.getByRole('button', { name: 'Cancelar' }));
    expect(screen.queryByPlaceholderText('Escribe tus notas de análisis...')).not.toBeInTheDocument();

    // Status change & delete
    fireEvent.click(screen.getAllByTitle('Marcar como Ganada')[1]);
    expect(onUpdateStatus).toHaveBeenCalledWith(11, 'won');

    fireEvent.click(screen.getAllByTitle('Marcar como Perdida')[0]);
    expect(onUpdateStatus).toHaveBeenCalledWith(10, 'lost');

    fireEvent.click(screen.getAllByTitle('Marcar como Pendiente')[0]);
    expect(onUpdateStatus).toHaveBeenCalledWith(10, 'pending');

    fireEvent.click(screen.getAllByTitle('Eliminar Apuesta')[0]);
    expect(onDeleteBet).toHaveBeenCalledWith(10);

    fireEvent.click(screen.getByRole('button', { name: 'Registrar Nueva Apuesta' }));
    expect(onOpenAddModal).toHaveBeenCalledWith(null);
  });

  it('renders empty state when there are no bets matching filter', () => {
    const onOpenAddModal = vi.fn();
    render(
      <BetTrackerView
        bets={[]}
        onUpdateStatus={vi.fn()}
        onUpdateNotes={vi.fn()}
        onDeleteBet={vi.fn()}
        onOpenAddModal={onOpenAddModal}
      />
    );

    expect(screen.getByText(/No tienes apuestas registradas/)).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'Agregar tu primera apuesta' }));
    expect(onOpenAddModal).toHaveBeenCalledWith(null);
  });
});
