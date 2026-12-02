import React, { useEffect, useState } from 'react';
import axios from 'axios';
import { CalendarClock, Loader2, X } from 'lucide-react';
import { manageRequestAPI, type ManageRequest } from '../../../../../library/manage-request';

const pad = (n: number) => String(n).padStart(2, '0');
const ymd = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const peso = (n: number) => `₱${Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

interface DownpaymentDueModalProps {
  requestId: number;
  /** e.g. "Baptism for Juan Dela Cruz" */
  label: string;
  amount: number;
  /** Current deadline (ISO) */
  dueAt?: string | null;
  /** Service date (YYYY-MM-DD); the deadline can't be later */
  serviceDate: string;
  onClose: () => void;
  onSaved: (updated: ManageRequest, message: string) => void;
}

/** Secretary changes the down payment deadline of a booked service. */
const DownpaymentDueModal: React.FC<DownpaymentDueModalProps> = ({ requestId, label, amount, dueAt, serviceDate, onClose, onSaved }) => {
  const today = ymd(new Date());
  const [date, setDate] = useState(dueAt ? ymd(new Date(dueAt)) : today);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape' && !saving) onClose();
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [onClose, saving]);

  const maxDate = serviceDate.slice(0, 10);

  const save = async () => {
    if (!date) {
      setError('Choose the due date.');
      return;
    }
    if (date < today || date > maxDate) {
      setError('Pick a date from today up to the service date.');
      return;
    }
    setSaving(true);
    setError(null);
    try {
      console.log('[Downpayment] Set due date', requestId, date);
      const res = await manageRequestAPI.setDownpaymentDue(requestId, date);
      if (res.data?.success && res.data.data) {
        onSaved(res.data.data, res.data.message || 'Down payment due date saved.');
      } else {
        setError(res.data?.message || 'Could not save the due date.');
      }
    } catch (err) {
      console.error('[Downpayment] Save failed', err);
      setError(axios.isAxiosError(err) ? err.response?.data?.message || 'Could not save the due date.' : 'Could not save the due date.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div
      className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px]"
      onMouseDown={(e) => {
        if (e.target === e.currentTarget && !saving) onClose();
      }}
    >
      <div role="dialog" aria-modal="true" aria-labelledby="dp-due-title" className="w-full max-w-md rounded-xl border border-slate-200 bg-white shadow-2xl">
        <div className="flex items-start justify-between gap-3 border-b border-slate-200 p-5">
          <div className="flex items-start gap-3">
            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700">
              <CalendarClock size={20} aria-hidden />
            </div>
            <div>
              <h3 id="dp-due-title" className="text-lg font-bold text-slate-800">Down payment due date</h3>
              <p className="text-sm text-slate-500">{label}</p>
            </div>
          </div>
          <button type="button" onClick={onClose} disabled={saving} aria-label="Close" className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-50">
            <X size={18} />
          </button>
        </div>

        <div className="space-y-4 p-5">
          <div className="flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3 text-sm">
            <span className="text-slate-600">Down payment</span>
            <span className="font-semibold tabular-nums text-slate-900">{peso(amount)}</span>
          </div>
          <label className="block text-sm font-medium text-slate-700">
            Pay by (end of day)
            <input
              type="date"
              value={date}
              min={today}
              max={maxDate}
              disabled={saving}
              onChange={(e) => {
                setDate(e.target.value);
                setError(null);
              }}
              className="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-transparent focus:ring-2 focus:ring-blue-500"
            />
          </label>
          <p className="text-xs text-slate-600">
            If it isn&apos;t paid by then, the booking is cancelled automatically. The parishioner is notified of the new date.
          </p>
          {error && (
            <p role="alert" className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>
          )}
        </div>

        <div className="flex justify-end gap-2 rounded-b-xl border-t border-slate-200 bg-slate-50 px-5 py-4">
          <button type="button" onClick={onClose} disabled={saving} className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50">
            Cancel
          </button>
          <button type="button" onClick={save} disabled={saving} className="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">
            {saving && <Loader2 size={14} className="animate-spin" aria-hidden />}
            Save due date
          </button>
        </div>
      </div>
    </div>
  );
};

export default DownpaymentDueModal;
