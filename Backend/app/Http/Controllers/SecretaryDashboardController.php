<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\ManageRequest;
use App\Models\MassCollection;
use App\Models\PaymentTransaction;
use App\Models\CertificateReprint;
use App\Models\AppSetting;
use App\Models\ChurchExpense;
use App\Models\SpecialIntention;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SecretaryDashboardController extends Controller
{
    /**
     * Monthly parish activity + income share by service (secretary overview).
     */
    public function monthlyOverview(Request $request)
    {
        /** @var User|null $user */
        $user = $request->user();
        if (!$user || (!$user->isSecretary() && !$user->isCashier())) {
            return response()->json([
                'success' => false,
                'message' => 'Only the secretary or cashier can view the monthly overview.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'year' => 'nullable|integer|min:2020|max:2100',
            'month' => 'nullable|integer|min:1|max:12',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $now = Carbon::now();
        $year = (int) ($request->input('year') ?: $now->year);
        $month = (int) ($request->input('month') ?: $now->month);
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $requests = ManageRequest::with('service')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $activityByStatus = [
            'pending' => $requests->where('status', 'pending')->count(),
            'approved' => $requests->where('status', 'approved')->count(),
            'done' => $requests->where('status', 'done')->count(),
            'cancelled' => $requests->where('status', 'cancelled')->count(),
        ];

        $activityByService = [];
        foreach ($requests as $row) {
            $label = $row->service?->service_type ?: 'Other';
            if (!isset($activityByService[$label])) {
                $activityByService[$label] = [
                    'service_type' => $label,
                    'request_count' => 0,
                    'completed_count' => 0,
                ];
            }
            $activityByService[$label]['request_count']++;
            if ($row->status === 'done') {
                $activityByService[$label]['completed_count']++;
            }
        }

        $payments = PaymentTransaction::with('request.service')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $incomeByService = [];
        foreach ($payments as $payment) {
            $label = $payment->request?->service?->service_type ?: 'Other';
            if (!isset($incomeByService[$label])) {
                $incomeByService[$label] = [
                    'service_type' => $label,
                    'amount' => 0.0,
                    'payment_count' => 0,
                ];
            }
            $incomeByService[$label]['amount'] += (float) $payment->amount;
            $incomeByService[$label]['payment_count']++;
        }

        $reprintIncome = CertificateReprint::income()
            ->whereBetween('paid_at', [$start, $end])
            ->get(['amount']);
        if ($reprintIncome->isNotEmpty()) {
            $incomeByService['Certificate Reprint'] = [
                'service_type' => 'Certificate Reprint',
                'amount' => (float) $reprintIncome->sum('amount'),
                'payment_count' => $reprintIncome->count(),
            ];
        }

        $serviceFeesTotal = (float) $payments->sum('amount') + (float) $reprintIncome->sum('amount');
        $massTotal = (float) MassCollection::received()
            ->whereBetween('received_at', [$start, $end])
            ->sum('amount');
        $donationTotal = (float) Donation::received()
            ->whereBetween('received_at', [$start, $end])
            ->sum('amount');
        $intentionTotal = (float) SpecialIntention::received()
            ->whereBetween('received_at', [$start, $end])
            ->sum('amount');

        $otherIncome = [
            [
                'label' => 'Mass Collections',
                'amount' => $massTotal,
            ],
            [
                'label' => 'Donations',
                'amount' => $donationTotal,
            ],
            [
                'label' => 'Special Intentions',
                'amount' => $intentionTotal,
            ],
        ];

        $totalIncome = $serviceFeesTotal + $massTotal + $donationTotal + $intentionTotal;
        $operatingExpenses = (float) ChurchExpense::verified()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        $incomeShare = collect($incomeByService)
            ->map(function ($row) use ($serviceFeesTotal) {
                $amount = round((float) $row['amount'], 2);
                return [
                    'service_type' => $row['service_type'],
                    'amount' => $amount,
                    'payment_count' => (int) $row['payment_count'],
                    'percentage' => $serviceFeesTotal > 0
                        ? round(($amount / $serviceFeesTotal) * 100, 1)
                        : 0.0,
                ];
            })
            ->sortByDesc('amount')
            ->values()
            ->all();

        $activityShare = collect($activityByService)
            ->map(function ($row) use ($requests) {
                $count = (int) $row['request_count'];
                $total = $requests->count();
                return [
                    'service_type' => $row['service_type'],
                    'request_count' => $count,
                    'completed_count' => (int) $row['completed_count'],
                    'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('request_count')
            ->values()
            ->all();

        $unpaidCount = ManageRequest::query()
            ->whereIn('status', ['approved', 'done'])
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereBetween('created_at', [$start, $end])
            ->whereDoesntHave('service', function ($q) {
                $q->where('form_handler', 'special_intention')
                    ->orWhere('service_type', 'Special Intention');
            })
            ->count();

        $payload = [
            'year' => $year,
            'month' => $month,
            'month_label' => $start->format('F Y'),
            'period' => [
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
            ],
            'summary' => [
                'total_requests' => $requests->count(),
                'pending' => $activityByStatus['pending'],
                'approved' => $activityByStatus['approved'],
                'completed' => $activityByStatus['done'],
                'cancelled' => $activityByStatus['cancelled'],
                'unpaid_requests' => $unpaidCount,
                'service_fees_total' => round($serviceFeesTotal, 2),
                'mass_collections_total' => round($massTotal, 2),
                'donations_total' => round($donationTotal, 2),
                'special_intentions_total' => round($intentionTotal, 2),
                'total_income' => round($totalIncome, 2),
            ],
            'sharing' => AppSetting::splitNetIncome($totalIncome, $operatingExpenses),
            'activity_by_service' => $activityShare,
            'income_by_service' => $incomeShare,
            'other_income' => array_map(function ($row) use ($totalIncome) {
                $amount = round((float) $row['amount'], 2);
                return [
                    'label' => $row['label'],
                    'amount' => $amount,
                    'percentage' => $totalIncome > 0
                        ? round(($amount / $totalIncome) * 100, 1)
                        : 0.0,
                ];
            }, $otherIncome),
        ];

        Log::info('Secretary monthly overview loaded', [
            'year' => $year,
            'month' => $month,
            'total_requests' => $payload['summary']['total_requests'],
            'total_income' => $payload['summary']['total_income'],
            'secretary_id' => $user->user_id,
        ]);

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    /**
     * A few plain-language insights for the dashboard ("Income is up 12% from October").
     * ?for=secretary (requests and schedule) or ?for=cashier (money). Same month figures as the overview.
     */
    public function insights(Request $request)
    {
        /** @var User|null $user */
        $user = $request->user();
        if (!$user || (!$user->isSecretary() && !$user->isCashier())) {
            return response()->json(['success' => false, 'message' => 'Only the secretary or cashier can view insights.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'year' => 'nullable|integer|min:2020|max:2100',
            'month' => 'nullable|integer|min:1|max:12',
            'for' => 'nullable|in:secretary,cashier',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $now = Carbon::now();
        $start = Carbon::create((int) ($request->input('year') ?: $now->year), (int) ($request->input('month') ?: $now->month), 1)->startOfDay();
        $end = $start->copy()->endOfMonth();
        $prevStart = $start->copy()->subMonthNoOverflow()->startOfMonth();
        $prevEnd = $prevStart->copy()->endOfMonth();
        $isCurrentMonth = $start->isSameMonth($now);
        $for = $request->input('for') ?: ($user->isCashier() ? 'cashier' : 'secretary');

        $cur = $this->monthFigures($start, $end);
        $prev = $this->monthFigures($prevStart, $prevEnd);
        $prevLabel = $prevStart->format('F');

        $items = $for === 'cashier'
            ? $this->cashierInsights($cur, $prev, $prevLabel, $isCurrentMonth)
            : $this->secretaryInsights($cur, $prev, $prevLabel, $start, $end, $isCurrentMonth);

        return response()->json([
            'success' => true,
            'data' => [
                'month_label' => $start->format('F Y'),
                'for' => $for,
                'insights' => array_values(array_filter($items)),
            ],
        ]);
    }

    /** Request and money figures for one month (same rules as the monthly overview). */
    private function monthFigures(Carbon $start, Carbon $end): array
    {
        $requests = ManageRequest::with('service')->whereBetween('created_at', [$start, $end])->get();

        $serviceFees = (float) PaymentTransaction::whereBetween('created_at', [$start, $end])->sum('amount')
            + (float) CertificateReprint::income()->whereBetween('paid_at', [$start, $end])->sum('amount');
        $sources = [
            'Service fees' => $serviceFees,
            'Mass collections' => (float) MassCollection::received()->whereBetween('received_at', [$start, $end])->sum('amount'),
            'Donations' => (float) Donation::received()->whereBetween('received_at', [$start, $end])->sum('amount'),
            'Special intentions' => (float) SpecialIntention::received()->whereBetween('received_at', [$start, $end])->sum('amount'),
        ];

        $expenses = ChurchExpense::verified()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        return [
            'requests' => $requests,
            'income' => array_sum($sources),
            'sources' => $sources,
            'expenses' => (float) $expenses->sum('amount'),
            'expense_rows' => $expenses,
        ];
    }

    private function peso(float $n): string
    {
        return '₱' . number_format($n, 2);
    }

    /** "+12%" style change, or null when there is nothing to compare with. */
    private function change(float $now, float $before): ?int
    {
        if ($before <= 0) {
            return null;
        }

        return (int) round((($now - $before) / $before) * 100);
    }

    private function insight(string $key, string $tone, string $icon, string $text): array
    {
        return ['key' => $key, 'tone' => $tone, 'icon' => $icon, 'text' => $text];
    }

    private function secretaryInsights(array $cur, array $prev, string $prevLabel, Carbon $start, Carbon $end, bool $isCurrentMonth): array
    {
        $items = [];
        $count = $cur['requests']->count();
        $before = $prev['requests']->count();

        // 1. Requests compared with last month
        if ($count === 0) {
            $items[] = $this->insight('requests', 'info', 'requests', 'No requests yet this month.');
        } else {
            $pct = $this->change($count, $before);
            $diff = $count - $before;
            $text = "{$count} request" . ($count === 1 ? '' : 's') . ' this month';
            if ($pct === null) {
                $text .= '.';
            } elseif ($diff === 0) {
                $text .= ", the same as {$prevLabel}.";
            } elseif ($pct > 200) {
                $text .= ', about ' . round($count / max(1, $before)) . "× {$prevLabel} ({$before}).";
            } else {
                $text .= ', ' . abs($diff) . ($diff > 0 ? ' more' : ' fewer') . " than {$prevLabel} (" . ($pct > 0 ? '+' : '') . "{$pct}%).";
            }
            $items[] = $this->insight('requests', $diff >= 0 ? 'good' : 'info', $diff >= 0 ? 'trend_up' : 'trend_down', $text);
        }

        // 2. Most requested service
        $top = $cur['requests']->groupBy(fn ($r) => $r->service?->service_type ?: 'Other')
            ->map->count()->sortDesc();
        if ($top->isNotEmpty()) {
            $items[] = $this->insight('top_service', 'info', 'service',
                $top->keys()->first() . " was the most requested service ({$top->first()} of {$count}).");
        }

        // 3. Busiest day of the week for scheduled services this month
        $scheduled = ManageRequest::whereIn('status', ['approved', 'done'])
            ->whereBetween('preferred_date', [$start->toDateString(), $end->toDateString()])
            ->get(['preferred_date']);
        if ($scheduled->count() >= 3) {
            $byDay = $scheduled->groupBy(fn ($r) => Carbon::parse($r->preferred_date)->format('l'))->map->count()->sortDesc();
            $items[] = $this->insight('busiest_day', 'info', 'calendar',
                Str::plural($byDay->keys()->first()) . " are the busiest, with {$byDay->first()} of {$scheduled->count()} scheduled services.");
        }

        // 4. Cancellations, when they are a noticeable share
        $cancelled = $cur['requests']->where('status', 'cancelled')->count();
        if ($count >= 5 && $cancelled / $count >= 0.2) {
            $items[] = $this->insight('cancelled', 'warn', 'cancelled',
                "{$cancelled} of {$count} requests this month were cancelled.");
        }

        // 5. What needs attention now (only for the current month)
        if ($isCurrentMonth) {
            $pending = ManageRequest::where('status', 'pending')->count();
            $awaiting = ManageRequest::where('status', 'approved')->whereNotNull('downpayment_amount')
                ->whereColumn('amount_paid', '<', 'downpayment_amount')->where('payment_status', '!=', 'paid')->count();
            if ($pending + $awaiting > 0) {
                $parts = [];
                if ($pending) {
                    $parts[] = "{$pending} request" . ($pending === 1 ? '' : 's') . ' waiting for approval';
                }
                if ($awaiting) {
                    $parts[] = "{$awaiting} booking" . ($awaiting === 1 ? '' : 's') . ' waiting for a down payment';
                }
                $items[] = $this->insight('attention', 'warn', 'attention', ucfirst(implode(' and ', $parts)) . '.');
            } else {
                $items[] = $this->insight('attention', 'good', 'check', 'Nothing is waiting for approval or a down payment.');
            }
        }

        return $items;
    }

    private function cashierInsights(array $cur, array $prev, string $prevLabel, bool $isCurrentMonth): array
    {
        $items = [];
        $income = $cur['income'];

        // 1. Income compared with last month
        if ($income <= 0) {
            $items[] = $this->insight('income', 'info', 'income', 'No income recorded yet this month.');
        } else {
            $pct = $this->change($income, $prev['income']);
            $text = 'Income is ' . $this->peso($income);
            if ($pct === null) {
                $text .= ' this month.';
            } elseif ($pct === 0) {
                $text .= ", about the same as {$prevLabel}.";
            } elseif ($pct > 200) {
                $text .= ', about ' . round($income / $prev['income']) . "× {$prevLabel} (" . $this->peso($prev['income']) . ').';
            } else {
                $text .= ', ' . ($pct > 0 ? 'up' : 'down') . ' ' . abs($pct) . "% from {$prevLabel} (" . $this->peso($prev['income']) . ').';
            }
            $items[] = $this->insight('income', ($pct ?? 0) >= 0 ? 'good' : 'warn', ($pct ?? 0) >= 0 ? 'trend_up' : 'trend_down', $text);

            // 2. Biggest income source
            arsort($cur['sources']);
            $topSource = array_key_first($cur['sources']);
            $share = (int) round($cur['sources'][$topSource] / $income * 100);
            $items[] = $this->insight('top_source', 'info', 'income',
                "{$topSource} bring in the most income ({$share}%, " . $this->peso($cur['sources'][$topSource]) . ').');
        }

        // 3. Expenses against income, and the biggest expense
        if ($cur['expenses'] > 0) {
            $topExpense = $cur['expense_rows']->groupBy('category')
                ->map(fn ($rows) => ['label' => $rows->first()->category_label, 'amount' => (float) $rows->sum('amount')])
                ->sortByDesc('amount')->first();
            if ($income > 0) {
                $usedPct = (int) round($cur['expenses'] / $income * 100);
                $text = "Expenses used {$usedPct}% of income (" . $this->peso($cur['expenses']) . ').';
                $tone = $usedPct > 100 ? 'warn' : ($usedPct >= 70 ? 'warn' : 'info');
            } else {
                $text = 'Expenses are ' . $this->peso($cur['expenses']) . ' with no income yet.';
                $tone = 'warn';
            }
            if ($topExpense) {
                $text .= " The biggest is {$topExpense['label']} (" . $this->peso($topExpense['amount']) . ').';
            }
            $items[] = $this->insight('expenses', $tone, 'expense', $text);
        }

        // 4. Money still to collect (current month only)
        if ($isCurrentMonth) {
            $owing = ManageRequest::with('service')->whereIn('status', ['approved', 'done'])
                ->whereIn('payment_status', ['unpaid', 'partial'])->get()
                ->filter(fn ($r) => $r->service && (float) $r->service->fee > 0 && !$r->isSpecialIntention());
            $balance = $owing->sum(fn ($r) => max(0, (float) $r->service->fee - (float) $r->amount_paid));
            if ($owing->isNotEmpty() && $balance > 0) {
                $items[] = $this->insight('to_collect', 'warn', 'attention',
                    $this->peso($balance) . ' is still to collect from ' . $owing->count() . ' booked service' . ($owing->count() === 1 ? '' : 's') . '.');
            } else {
                $items[] = $this->insight('to_collect', 'good', 'check', 'Every booked service is fully paid.');
            }
        }

        return $items;
    }
}
