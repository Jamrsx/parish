import React, { useEffect, useState } from 'react';
import {
  AlertTriangle,
  CalendarDays,
  CheckCircle2,
  ClipboardList,
  Lightbulb,
  Receipt,
  Sparkles,
  TrendingDown,
  TrendingUp,
  Wallet,
  XCircle,
  type LucideIcon,
} from 'lucide-react';
import { dashboardInsightsAPI, type DashboardInsight, type InsightTone } from '../../../../library/secretary-dashboard';

const ICONS: Record<string, LucideIcon> = {
  trend_up: TrendingUp,
  trend_down: TrendingDown,
  requests: ClipboardList,
  service: Sparkles,
  calendar: CalendarDays,
  cancelled: XCircle,
  attention: AlertTriangle,
  check: CheckCircle2,
  income: Wallet,
  expense: Receipt,
};

const TONE: Record<InsightTone, string> = {
  good: 'bg-green-50 text-green-700',
  warn: 'bg-amber-50 text-amber-700',
  info: 'bg-blue-50 text-blue-700',
};

interface InsightsCardProps {
  forRole: 'secretary' | 'cashier';
  year: number;
  month: number;
}

/** A few plain-language takeaways for the selected month. */
const InsightsCard: React.FC<InsightsCardProps> = ({ forRole, year, month }) => {
  const [result, setResult] = useState<{ key: string; items: DashboardInsight[]; error?: string } | null>(null);
  const requestKey = `${forRole}-${year}-${month}`;

  useEffect(() => {
    let cancelled = false;
    dashboardInsightsAPI
      .get(forRole, year, month)
      .then((res) => {
        if (cancelled) return;
        console.log('[Insights]', requestKey, res.data?.data?.insights);
        setResult({ key: requestKey, items: res.data?.data?.insights ?? [] });
      })
      .catch((err) => {
        if (cancelled) return;
        console.error('[Insights] Failed', err);
        setResult({ key: requestKey, items: [], error: 'Could not load insights.' });
      });
    return () => {
      cancelled = true;
    };
  }, [forRole, year, month, requestKey]);

  const loading = result?.key !== requestKey;

  return (
    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby={`insights-${forRole}`}>
      <div className="mb-3 flex items-center gap-2">
        <Lightbulb size={18} className="text-blue-600" aria-hidden />
        <h3 id={`insights-${forRole}`} className="text-sm font-semibold text-slate-900">
          Insights
        </h3>
      </div>

      {loading ? (
        <div className="space-y-2.5" aria-label="Loading insights">
          {Array.from({ length: 3 }).map((_, i) => (
            <div key={i} className="h-8 animate-pulse rounded-lg bg-slate-100" />
          ))}
        </div>
      ) : result?.error ? (
        <p className="text-sm text-red-600">{result.error}</p>
      ) : result && result.items.length > 0 ? (
        <ul className="space-y-2.5">
          {result.items.map((item) => {
            const Icon = ICONS[item.icon] ?? Lightbulb;
            return (
              <li key={item.key} className="flex items-start gap-3">
                <span className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-lg ${TONE[item.tone] ?? TONE.info}`}>
                  <Icon size={16} aria-hidden />
                </span>
                <p className="pt-1.5 text-sm leading-snug text-slate-700">{item.text}</p>
              </li>
            );
          })}
        </ul>
      ) : (
        <p className="text-sm text-slate-500">Nothing to point out for this month yet.</p>
      )}
    </section>
  );
};

export default InsightsCard;
