import React, { useEffect, useState } from 'react';
import { AlertTriangle, CheckCircle2, Wallet } from 'lucide-react';

const peso = (n: number) => `₱${Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const when = (d: Date) =>
  d.toLocaleString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });

const timeLeft = (ms: number) => {
  const totalMin = Math.max(1, Math.ceil(ms / 60000));
  if (totalMin >= 1440) {
    const d = Math.floor(totalMin / 1440);
    return `${d} day${d === 1 ? '' : 's'} left`;
  }
  if (totalMin >= 60) return `${Math.floor(totalMin / 60)}h left`;
  return `${totalMin} min left`;
};

interface DownpaymentIndicatorProps {
  amount?: number | null;
  dueAt?: string | null;
  state?: 'none' | 'paid' | 'due' | 'overdue';
}

/** Down payment amount, deadline and how close it is. Amber within a day, red once missed, green when paid. */
const DownpaymentIndicator: React.FC<DownpaymentIndicatorProps> = ({ amount, dueAt, state }) => {
  const [now, setNow] = useState(() => Date.now());

  useEffect(() => {
    if (!dueAt || state === 'paid') return;
    const id = window.setInterval(() => setNow(Date.now()), 60000);
    return () => window.clearInterval(id);
  }, [dueAt, state]);

  if (amount == null || !state || state === 'none') return null;

  if (state === 'paid') {
    return (
      <span className="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-green-200 bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
        <CheckCircle2 size={13} aria-hidden /> Down payment paid
      </span>
    );
  }

  const due = dueAt ? new Date(dueAt) : null;
  const msLeft = due ? due.getTime() - now : 0;
  const overdue = state === 'overdue' || (!!due && msLeft <= 0);
  const soon = !overdue && msLeft <= 24 * 3600000;

  const chip = overdue
    ? 'border-red-600 bg-red-600 text-white'
    : soon
      ? 'border-amber-300 bg-amber-100 text-amber-900'
      : 'border-slate-200 bg-slate-50 text-slate-700';
  const Icon = overdue || soon ? AlertTriangle : Wallet;

  return (
    <div title={due ? `Booking is cancelled if ${peso(amount)} is not paid by ${due.toLocaleString('en-US')}` : undefined}>
      <span className={`inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-1 text-xs font-semibold tabular-nums ${chip}`}>
        <Icon size={13} aria-hidden />
        {peso(amount)} {overdue ? 'not paid' : 'due'}
      </span>
      {due && (
        <p className={`mt-1 whitespace-nowrap text-xs ${overdue ? 'font-medium text-red-700' : soon ? 'text-amber-800' : 'text-slate-500'}`}>
          {overdue ? `missed ${when(due)}` : `by ${when(due)} · ${timeLeft(msLeft)}`}
        </p>
      )}
    </div>
  );
};

export default DownpaymentIndicator;
