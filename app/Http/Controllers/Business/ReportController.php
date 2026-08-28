<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\User;
use App\Services\ResponseService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

class ReportController extends Controller
{
    private const PRESETS = [
        'today',
        'this_week',
        'this_month',
        'last_month',
        'this_year',
        'custom',
    ];

    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(
        Request $request,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'reports.view',
        );

        $validated = $request->validate([
            'preset' => [
                'nullable',
                Rule::in(self::PRESETS),
            ],

            'date_from' => [
                'nullable',
                'date',
            ],

            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],
        ]);

        $preset = $validated['preset']
            ?? 'this_month';

        [
            $dateFrom,
            $dateTo,
        ] = $this->dateRange(
            $preset,
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null,
        );

        $businessId =
            (int) $user->business_id;

        $invoiceQuery = DB::table('invoices')
            ->where(
                'business_id',
                $businessId,
            )
            ->whereBetween(
                'created_at',
                [
                    $dateFrom,
                    $dateTo,
                ],
            );

        $billableInvoiceQuery =
            (clone $invoiceQuery)
                ->whereIn(
                    'status',
                    [
                        'issued',
                        'partially_paid',
                        'paid',
                    ],
                );

        $invoiceCount =
            (clone $invoiceQuery)->count();

        $billableInvoiceCount =
            (clone $billableInvoiceQuery)
                ->count();

        $billedAmount =
            (clone $billableInvoiceQuery)
                ->sum('total');

        $paymentQuery =
            DB::table('invoice_payments')
                ->where(
                    'business_id',
                    $businessId,
                )
                ->whereBetween(
                    'paid_at',
                    [
                        $dateFrom,
                        $dateTo,
                    ],
                );

        $paymentCount =
            (clone $paymentQuery)->count();

        $collectedAmount =
            (clone $paymentQuery)
                ->sum('amount');

        $expenseQuery = DB::table('expenses')
            ->where(
                'business_id',
                $businessId,
            )
            ->where(
                'status',
                'recorded',
            )
            ->whereDate(
                'expense_date',
                '>=',
                $dateFrom->toDateString(),
            )
            ->whereDate(
                'expense_date',
                '<=',
                $dateTo->toDateString(),
            );

        $expenseCount =
            (clone $expenseQuery)->count();

        $expenseAmount =
            (clone $expenseQuery)
                ->sum('amount');

        $repairJobQuery =
            DB::table('repair_jobs')
                ->where(
                    'business_id',
                    $businessId,
                )
                ->whereBetween(
                    'created_at',
                    [
                        $dateFrom,
                        $dateTo,
                    ],
                );

        $inventoryMovementQuery =
            DB::table('inventory_movements')
                ->where(
                    'business_id',
                    $businessId,
                )
                ->whereBetween(
                    'created_at',
                    [
                        $dateFrom,
                        $dateTo,
                    ],
                );

        $inventorySummary =
            DB::table('inventory_items')
                ->where(
                    'business_id',
                    $businessId,
                )
                ->selectRaw(
                    '
                    COUNT(*) as item_count,
                    COALESCE(SUM(quantity), 0) as quantity_on_hand,
                    COALESCE(SUM(quantity * cost_price), 0) as stock_cost_value
                    ',
                )
                ->first();

        $cashRegisterQuery =
            DB::table('cash_register_sessions')
                ->where(
                    'business_id',
                    $businessId,
                )
                ->whereBetween(
                    'opened_at',
                    [
                        $dateFrom,
                        $dateTo,
                    ],
                );

        $cashRegisterSummary =
            (clone $cashRegisterQuery)
                ->selectRaw(
                    '
                    COUNT(*) as session_count,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN status = ?
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) as open_count,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN status = ?
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) as closed_count,

                    COALESCE(
                        SUM(cash_in_total),
                        0
                    ) as cash_in_total,

                    COALESCE(
                        SUM(cash_out_total),
                        0
                    ) as cash_out_total,

                    COALESCE(
                        SUM(closing_variance),
                        0
                    ) as closing_variance_total
                    ',
                    [
                        'open',
                        'closed',
                    ],
                )
                ->first();

        $netProfit =
            (float) $collectedAmount -
            (float) $expenseAmount;

        return $this->responseService->render(
            'Business/Reports/Index',
            [
                'filters' => [
                    'preset' => $preset,

                    'date_from' =>
                        $dateFrom->toDateString(),

                    'date_to' =>
                        $dateTo->toDateString(),
                ],

                'presets' =>
                    $this->presetOptions(),

                'salesSummary' => [
                    'invoice_count' =>
                        $invoiceCount,

                    'billable_invoice_count' =>
                        $billableInvoiceCount,

                    'draft_count' =>
                        (clone $invoiceQuery)
                            ->where(
                                'status',
                                'draft',
                            )
                            ->count(),

                    'issued_count' =>
                        (clone $invoiceQuery)
                            ->where(
                                'status',
                                'issued',
                            )
                            ->count(),

                    'partially_paid_count' =>
                        (clone $invoiceQuery)
                            ->where(
                                'status',
                                'partially_paid',
                            )
                            ->count(),

                    'paid_count' =>
                        (clone $invoiceQuery)
                            ->where(
                                'status',
                                'paid',
                            )
                            ->count(),

                    'voided_count' =>
                        (clone $invoiceQuery)
                            ->where(
                                'status',
                                Invoice::STATUS_VOID,
                            )
                            ->count(),

                    'billed_amount' =>
                        $this->formatMoney(
                            $billedAmount,
                        ),
                ],

                'paymentSummary' => [
                    'payment_count' =>
                        $paymentCount,

                    'collected_amount' =>
                        $this->formatMoney(
                            $collectedAmount,
                        ),

                    'by_method' =>
                        $this->paymentMethodBreakdown(
                            clone $paymentQuery,
                        ),
                ],

                'expenseSummary' => [
                    'expense_count' =>
                        $expenseCount,

                    'expense_amount' =>
                        $this->formatMoney(
                            $expenseAmount,
                        ),

                    'by_method' =>
                        $this->expenseMethodBreakdown(
                            clone $expenseQuery,
                        ),

                    'by_category' =>
                        $this->expenseCategoryBreakdown(
                            clone $expenseQuery,
                        ),
                ],

                'profitSummary' => [
                    'revenue' =>
                        $this->formatMoney(
                            $collectedAmount,
                        ),

                    'expenses' =>
                        $this->formatMoney(
                            $expenseAmount,
                        ),

                    'net_profit' =>
                        $this->formatMoney(
                            $netProfit,
                        ),

                    'is_profit' =>
                        $netProfit >= 0,
                ],

                'repairJobSummary' => [
                    'job_count' =>
                        (clone $repairJobQuery)
                            ->count(),

                    'completed_count' =>
                        (clone $repairJobQuery)
                            ->where(
                                'status',
                                'completed',
                            )
                            ->count(),

                    'delivered_count' =>
                        (clone $repairJobQuery)
                            ->where(
                                'status',
                                'delivered',
                            )
                            ->count(),

                    'final_cost_total' =>
                        $this->formatMoney(
                            (clone $repairJobQuery)
                                ->sum('final_cost'),
                        ),

                    'by_status' =>
                        $this->statusBreakdown(
                            clone $repairJobQuery,
                        ),
                ],

                'inventorySummary' => [
                    'movement_count' =>
                        (clone $inventoryMovementQuery)
                            ->count(),

                    'item_count' =>
                        (int) (
                            $inventorySummary
                                ?->item_count
                            ?? 0
                        ),

                    'quantity_on_hand' =>
                        $this->formatQuantity(
                            $inventorySummary
                                ?->quantity_on_hand
                            ?? 0,
                        ),

                    'stock_cost_value' =>
                        $this->formatMoney(
                            $inventorySummary
                                ?->stock_cost_value
                            ?? 0,
                        ),
                ],

                'cashRegisterSummary' => [
                    'session_count' =>
                        (int) (
                            $cashRegisterSummary
                                ?->session_count
                            ?? 0
                        ),

                    'open_count' =>
                        (int) (
                            $cashRegisterSummary
                                ?->open_count
                            ?? 0
                        ),

                    'closed_count' =>
                        (int) (
                            $cashRegisterSummary
                                ?->closed_count
                            ?? 0
                        ),

                    'cash_in_total' =>
                        $this->formatMoney(
                            $cashRegisterSummary
                                ?->cash_in_total
                            ?? 0,
                        ),

                    'cash_out_total' =>
                        $this->formatMoney(
                            $cashRegisterSummary
                                ?->cash_out_total
                            ?? 0,
                        ),

                    'closing_variance_total' =>
                        $this->formatMoney(
                            $cashRegisterSummary
                                ?->closing_variance_total
                            ?? 0,
                        ),
                ],

                'dailyTrend' =>
                    $this->dailyTrend(
                        $businessId,
                        $dateFrom,
                        $dateTo,
                    ),
            ],
        );
    }

    private function businessUser(
        Request $request,
    ): User {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if(
            $user === null ||
            $user->business_id === null,
            403,
        );

        app(PermissionRegistrar::class)
            ->setPermissionsTeamId(
                $user->business_id,
            );

        return $user;
    }

    private function ensureCan(
        User $user,
        string $permission,
    ): void {
        abort_unless(
            $user->isOwner() ||
            $user->can($permission),
            403,
        );
    }

    /**
     * @return array{
     *     0: Carbon,
     *     1: Carbon
     * }
     */
    private function dateRange(
        string $preset,
        ?string $customDateFrom,
        ?string $customDateTo,
    ): array {
        $now = now();

        return match ($preset) {
            'today' => [
                $now->copy()->startOfDay(),
                $now->copy()->endOfDay(),
            ],

            'this_week' => [
                $now->copy()->startOfWeek(),
                $now->copy()->endOfWeek(),
            ],

            'last_month' => [
                $now
                    ->copy()
                    ->subMonthNoOverflow()
                    ->startOfMonth(),

                $now
                    ->copy()
                    ->subMonthNoOverflow()
                    ->endOfMonth(),
            ],

            'this_year' => [
                $now->copy()->startOfYear(),
                $now->copy()->endOfYear(),
            ],

            'custom' =>
                $this->customDateRange(
                    $customDateFrom,
                    $customDateTo,
                ),

            default => [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ],
        };
    }

    /**
     * @return array{
     *     0: Carbon,
     *     1: Carbon
     * }
     */
    private function customDateRange(
        ?string $dateFrom,
        ?string $dateTo,
    ): array {
        if (
            $dateFrom === null ||
            $dateTo === null
        ) {
            throw ValidationException::withMessages([
                'date_from' =>
                    'Select both dates for a custom report range.',

                'date_to' =>
                    'Select both dates for a custom report range.',
            ]);
        }

        return [
            Carbon::parse($dateFrom)
                ->startOfDay(),

            Carbon::parse($dateTo)
                ->endOfDay(),
        ];
    }

    /**
     * @return array<int, array{
     *     value: string,
     *     label: string
     * }>
     */
    private function presetOptions(): array
    {
        return [
            [
                'value' => 'today',
                'label' => 'Today',
            ],
            [
                'value' => 'this_week',
                'label' => 'This Week',
            ],
            [
                'value' => 'this_month',
                'label' => 'This Month',
            ],
            [
                'value' => 'last_month',
                'label' => 'Last Month',
            ],
            [
                'value' => 'this_year',
                'label' => 'This Year',
            ],
            [
                'value' => 'custom',
                'label' => 'Custom Range',
            ],
        ];
    }

    /**
     * @return array<int, array{
     *     method: string,
     *     label: string,
     *     count: int,
     *     amount: string
     * }>
     */
    private function paymentMethodBreakdown(
        Builder $query,
    ): array {
        return $query
            ->select([
                'payment_method',
            ])
            ->selectRaw(
                'COUNT(*) as payment_count',
            )
            ->selectRaw(
                'COALESCE(SUM(amount), 0) as payment_amount',
            )
            ->groupBy('payment_method')
            ->orderByDesc('payment_amount')
            ->get()
            ->map(
                fn (object $item): array => [
                    'method' =>
                        (string) $item
                            ->payment_method,

                    'label' =>
                        $this->label(
                            (string) $item
                                ->payment_method,
                        ),

                    'count' =>
                        (int) $item
                            ->payment_count,

                    'amount' =>
                        $this->formatMoney(
                            $item->payment_amount,
                        ),
                ],
            )
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{
     *     method: string,
     *     label: string,
     *     count: int,
     *     amount: string
     * }>
     */
    private function expenseMethodBreakdown(
        Builder $query,
    ): array {
        return $query
            ->select([
                'payment_method',
            ])
            ->selectRaw(
                'COUNT(*) as expense_count',
            )
            ->selectRaw(
                'COALESCE(SUM(amount), 0) as expense_amount',
            )
            ->groupBy('payment_method')
            ->orderByDesc('expense_amount')
            ->get()
            ->map(
                fn (object $item): array => [
                    'method' =>
                        (string) $item
                            ->payment_method,

                    'label' =>
                        $this->label(
                            (string) $item
                                ->payment_method,
                        ),

                    'count' =>
                        (int) $item
                            ->expense_count,

                    'amount' =>
                        $this->formatMoney(
                            $item->expense_amount,
                        ),
                ],
            )
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{
     *     category_id: int,
     *     category_name: string,
     *     count: int,
     *     amount: string
     * }>
     */
    private function expenseCategoryBreakdown(
        Builder $query,
    ): array {
        return $query
            ->join(
                'expense_categories',
                function ($join): void {
                    $join
                        ->on(
                            'expense_categories.id',
                            '=',
                            'expenses.expense_category_id',
                        )
                        ->on(
                            'expense_categories.business_id',
                            '=',
                            'expenses.business_id',
                        );
                },
            )
            ->select([
                'expense_categories.id',
                'expense_categories.name',
            ])
            ->selectRaw(
                'COUNT(expenses.id) as expense_count',
            )
            ->selectRaw(
                'COALESCE(SUM(expenses.amount), 0) as expense_amount',
            )
            ->groupBy(
                'expense_categories.id',
                'expense_categories.name',
            )
            ->orderByDesc('expense_amount')
            ->limit(10)
            ->get()
            ->map(
                fn (object $item): array => [
                    'category_id' =>
                        (int) $item->id,

                    'category_name' =>
                        (string) $item->name,

                    'count' =>
                        (int) $item
                            ->expense_count,

                    'amount' =>
                        $this->formatMoney(
                            $item->expense_amount,
                        ),
                ],
            )
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{
     *     status: string,
     *     label: string,
     *     count: int
     * }>
     */
    private function statusBreakdown(
        Builder $query,
    ): array {
        return $query
            ->select([
                'status',
            ])
            ->selectRaw(
                'COUNT(*) as status_count',
            )
            ->groupBy('status')
            ->orderByDesc('status_count')
            ->get()
            ->map(
                fn (object $item): array => [
                    'status' =>
                        (string) $item->status,

                    'label' =>
                        $this->label(
                            (string) $item->status,
                        ),

                    'count' =>
                        (int) $item
                            ->status_count,
                ],
            )
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{
     *     date: string,
     *     collected: string,
     *     expenses: string,
     *     net: string
     * }>
     */
    private function dailyTrend(
        int $businessId,
        Carbon $dateFrom,
        Carbon $dateTo,
    ): array {
        $payments = DB::table('invoice_payments')
            ->where(
                'business_id',
                $businessId,
            )
            ->whereBetween(
                'paid_at',
                [
                    $dateFrom,
                    $dateTo,
                ],
            )
            ->selectRaw(
                'DATE(paid_at) as report_date',
            )
            ->selectRaw(
                'COALESCE(SUM(amount), 0) as collected_amount',
            )
            ->groupByRaw(
                'DATE(paid_at)',
            )
            ->pluck(
                'collected_amount',
                'report_date',
            );

        $expenses = DB::table('expenses')
            ->where(
                'business_id',
                $businessId,
            )
            ->where(
                'status',
                'recorded',
            )
            ->whereDate(
                'expense_date',
                '>=',
                $dateFrom->toDateString(),
            )
            ->whereDate(
                'expense_date',
                '<=',
                $dateTo->toDateString(),
            )
            ->selectRaw(
                'DATE(expense_date) as report_date',
            )
            ->selectRaw(
                'COALESCE(SUM(amount), 0) as expense_amount',
            )
            ->groupByRaw(
                'DATE(expense_date)',
            )
            ->pluck(
                'expense_amount',
                'report_date',
            );

        $trend = [];
        $date = $dateFrom->copy()->startOfDay();
        $lastDate = $dateTo->copy()->startOfDay();

        while ($date->lte($lastDate)) {
            $dateKey = $date->toDateString();

            $collected = (float) (
                $payments[$dateKey]
                ?? 0
            );

            $expense = (float) (
                $expenses[$dateKey]
                ?? 0
            );

            $trend[] = [
                'date' => $dateKey,

                'collected' =>
                    $this->formatMoney(
                        $collected,
                    ),

                'expenses' =>
                    $this->formatMoney(
                        $expense,
                    ),

                'net' =>
                    $this->formatMoney(
                        $collected -
                        $expense,
                    ),
            ];

            $date->addDay();
        }

        return $trend;
    }

    private function formatMoney(
        mixed $amount,
    ): string {
        return number_format(
            (float) $amount,
            2,
            '.',
            '',
        );
    }

    private function formatQuantity(
        mixed $quantity,
    ): string {
        return number_format(
            (float) $quantity,
            3,
            '.',
            '',
        );
    }

    private function label(
        string $value,
    ): string {
        return str($value)
            ->replace('_', ' ')
            ->title()
            ->toString();
    }
}