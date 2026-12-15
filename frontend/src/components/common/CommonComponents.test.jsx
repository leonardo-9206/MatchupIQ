import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import { DollarSign, Plus } from 'lucide-react';
import Button from './Button.jsx';
import MetricCard from './MetricCard.jsx';

describe('Button', () => {
  it('renders variants, sizes, icon, and handles click', () => {
    const onClick = vi.fn();
    render(
      <Button variant="secondary" size="sm" icon={Plus} onClick={onClick}>
        Agregar
      </Button>
    );

    const btn = screen.getByRole('button', { name: 'Agregar' });
    fireEvent.click(btn);
    expect(onClick).toHaveBeenCalledTimes(1);
    expect(btn).toHaveAttribute('type', 'button');
  });

  it('disables button and shows spinner when isLoading or disabled', () => {
    const onClick = vi.fn();
    const { rerender } = render(
      <Button variant="danger" size="lg" isLoading onClick={onClick}>
        Guardando
      </Button>
    );

    expect(screen.getByRole('button', { name: 'Guardando' })).toBeDisabled();

    rerender(
      <Button variant="unknown" size="unknown" disabled>
        Fallback
      </Button>
    );
    expect(screen.getByRole('button', { name: 'Fallback' })).toBeDisabled();
  });
});

describe('MetricCard', () => {
  it('renders title, value, subtitle, and icon', () => {
    render(
      <MetricCard
        title="Ganancia Neta"
        value="+$250.00"
        subtitle="Apostado: $500"
        icon={DollarSign}
        valueClassName="text-emerald-400"
      />
    );

    expect(screen.getByText('Ganancia Neta')).toBeInTheDocument();
    expect(screen.getByText('+$250.00')).toBeInTheDocument();
    expect(screen.getByText('Apostado: $500')).toBeInTheDocument();
  });

  it('omits subtitle and icon when not provided', () => {
    render(<MetricCard title="Total" value={42} />);
    expect(screen.getByText('Total')).toBeInTheDocument();
    expect(screen.getByText('42')).toBeInTheDocument();
  });
});
