<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\CashRegisterSession;
use App\Models\Invoice;
use App\Models\InventoryItem;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\ResponseService;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'dashboard.view',
        );

        $business = $user->business()
            ->select([
                'id',
                'name',
                'slug',
                'email',
                'phone',
                'address',
                'currency',
                'status',
            ])
            ->firstOrFail();

        $businessId = (int) $business->id;

        $activeSubscription = $business
            ->subscriptions()
            ->where('status', 'active')
            ->where(function ($query): void {
                $query
                    ->whereNull('starts_at')
                    ->orWhere(
                        'starts_at',
                        '<=',
                        now(),
                    );
            })
            ->where(function ($query): void {
                $query
                    ->whereNull('ends_at')
                    ->orWhere(
                        'ends_at',
                        '>=',
                        now(),
                    );
            })
            ->latest('starts_at')
            ->latest('id')
            ->first();

        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $todayPayments = DB::table('invoice_payments')
            ->where(
                'business_id',
                $businessId,
            )
            ->whereBetween(
                'paid_at',
                [
                    $todayStart,
                    $todayEnd,
                ],
            )
            ->sum('amount');

        $todayExpenses = DB::table('expenses')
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
                now()->toDateString(),
            )
            ->sum('amount');

        $monthPayments = DB::table('invoice_payments')
            ->where(
                'business_id',
                $businessId,
            )
            ->whereBetween(
                'paid_at',
                [
                    $monthStart,
                    $monthEnd,
                ],
            )
            ->sum('amount');

        $monthExpenses = DB::table('expenses')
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
                $monthStart->toDateString(),
            )
            ->whereDate(
                'expense_date',
                '<=',
                $monthEnd->toDateString(),
            )
            ->sum('amount');

        $openRegister = CashRegisterSession::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->where(
                'status',
                CashRegisterSession::STATUS_OPEN,
            )
            ->with([
                'opener:id,name,email',
            ])
            ->first();

        $recentRepairJobs = RepairJob::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->with([
                'customer:id,name,phone,email',

                'device:id,customer_id,device_type,brand,model,serial_number,imei',

                'assignedStaff:id,name,email',
            ])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(
                fn (RepairJob $repairJob): array => [
                    'id' => $repairJob->id,

                    'job_number' =>
                        $repairJob->job_number,

                    'status' =>
                        $repairJob->status,

                    'status_label' =>
                        $repairJob->status_label,

                    'priority' =>
                        $repairJob->priority,

                    'priority_label' =>
                        $repairJob->priority_label,

                    'reported_issue' =>
                        $repairJob->reported_issue,

                    'customer' =>
                        $repairJob->customer
                            ? [
                                'id' =>
                                    $repairJob
                                        ->customer
                                        ->id,

                                'name' =>
                                    $repairJob
                                        ->customer
                                        ->name,

                                'phone' =>
                                    $repairJob
                                        ->customer
                                        ->phone,

                                'email' =>
                                    $repairJob
                                        ->customer
                                        ->email,
                            ]
                            : null,

                    'device' =>
                        $repairJob->device
                            ? [
                                'id' =>
                                    $repairJob
                                        ->device
                                        ->id,

                                'display_name' =>
                                    $repairJob
                                        ->device
                                        ->display_name,

                                'serial_number' =>
                                    $repairJob
                                        ->device
                                        ->serial_number,

                                'imei' =>
                                    $repairJob
                                        ->device
                                        ->imei,
                            ]
                            : null,

                    'assigned_staff' =>
                        $repairJob->assignedStaff
                            ? [
                                'id' =>
                                    $repairJob
                                        ->assignedStaff
                                        ->id,

                                'name' =>
                                    $repairJob
                                        ->assignedStaff
                                        ->name,
                            ]
                            : null,

                    'expected_completion_at' =>
                        $repairJob
                            ->expected_completion_at
                            ?->format(
                                'd M Y, h:i A',
                            ),

                    'created_at' =>
                        $repairJob
                            ->created_at
                            ?->format(
                                'd M Y, h:i A',
                            ),
                ],
            )
            ->values()
            ->all();

        $recentInvoices = Invoice::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->latest('id')
            ->limit(5)
            ->get([
                'id',
                'invoice_number',
                'status',
                'total',
                'created_at',
            ])
            ->map(
                fn (Invoice $invoice): array => [
                    'id' => $invoice->id,

                    'invoice_number' =>
                        $invoice->invoice_number,

                    'status' =>
                        $invoice->status,

                    'status_label' =>
                        $this->label(
                            $invoice->status,
                        ),

                    'total' =>
                        $this->formatMoney(
                            $invoice->total,
                        ),

                    'created_at' =>
                        $invoice
                            ->created_at
                            ?->format(
                                'd M Y, h:i A',
                            ),
                ],
            )
            ->values()
            ->all();

        return $this->responseService->render(
            'Business/Dashboard',
            [
                'business' => [
                    'id' => $business->id,
                    'name' => $business->name,
                    'slug' => $business->slug,
                    'email' => $business->email,
                    'phone' => $business->phone,
                    'address' => $business->address,

                    'currency' =>
                        $this->enumValue(
                            $business->currency,
                        ),

                    'status' =>
                        $this->enumValue(
                            $business->status,
                        ),
                ],

                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,

                    'user_type' =>
                        $user->user_type,

                    'is_owner' =>
                        $user->isOwner(),
                ],

                'subscription' =>
                    $this->subscriptionData(
                        $activeSubscription,
                        $business,
                    ),

                'usage' => [
                    'staff' => [
                        'used' =>
                            $business
                                ->staff()
                                ->count(),

                        'limit' =>
                            $activeSubscription
                                ?->max_staff,
                    ],
                ],

                'overview' => [
                    'customers_count' =>
                        DB::table('customers')
                            ->where(
                                'business_id',
                                $businessId,
                            )
                            ->count(),

                    'active_repair_jobs_count' =>
                        RepairJob::query()
                            ->where(
                                'business_id',
                                $businessId,
                            )
                            ->whereNotIn(
                                'status',
                                [
                                    'completed',
                                    'delivered',
                                    'cancelled',
                                ],
                            )
                            ->count(),

                    'outstanding_invoices_count' =>
                        Invoice::query()
                            ->where(
                                'business_id',
                                $businessId,
                            )
                            ->whereIn(
                                'status',
                                [
                                    'issued',
                                    'partially_paid',
                                ],
                            )
                            ->count(),

                    'low_stock_items_count' =>
                        InventoryItem::query()
                            ->where(
                                'business_id',
                                $businessId,
                            )
                            ->where(
                                'status',
                                'active',
                            )
                            ->whereColumn(
                                'quantity',
                                '<=',
                                'reorder_level',
                            )
                            ->count(),
                ],

                'todayFinancials' => [
                    'payments' =>
                        $this->formatMoney(
                            $todayPayments,
                        ),

                    'expenses' =>
                        $this->formatMoney(
                            $todayExpenses,
                        ),

                    'net' =>
                        $this->formatMoney(
                            (float) $todayPayments -
                            (float) $todayExpenses,
                        ),
                ],

                'monthFinancials' => [
                    'payments' =>
                        $this->formatMoney(
                            $monthPayments,
                        ),

                    'expenses' =>
                        $this->formatMoney(
                            $monthExpenses,
                        ),

                    'net' =>
                        $this->formatMoney(
                            (float) $monthPayments -
                            (float) $monthExpenses,
                        ),
                ],

                'repairJobStatuses' =>
                    $this->repairJobStatuses(
                        $businessId,
                    ),

                'monthlyFinancialTrend' =>
                    $this->monthlyFinancialTrend(
                        $businessId,
                    ),

                'openRegister' =>
                    $openRegister
                        ? [
                            'id' =>
                                $openRegister->id,

                            'session_number' =>
                                $openRegister
                                    ->session_number,

                            'currency' =>
                                $openRegister
                                    ->currency,

                            'opening_balance' =>
                                $openRegister
                                    ->opening_balance,

                            'cash_in_total' =>
                                $openRegister
                                    ->cash_in_total,

                            'cash_out_total' =>
                                $openRegister
                                    ->cash_out_total,

                            'expected_closing_balance' =>
                                $openRegister
                                    ->expected_closing_balance,

                            'opened_at' =>
                                $openRegister
                                    ->opened_at
                                    ?->format(
                                        'd M Y, h:i A',
                                    ),

                            'opener' =>
                                $openRegister->opener
                                    ? [
                                        'id' =>
                                            $openRegister
                                                ->opener
                                                ->id,

                                        'name' =>
                                            $openRegister
                                                ->opener
                                                ->name,
                                    ]
                                    : null,
                        ]
                        : null,

                'recentRepairJobs' =>
                    $recentRepairJobs,

                'recentInvoices' =>
                    $recentInvoices,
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

    private function subscriptionData(
        ?BusinessSubscription $subscription,
        Business $business,
    ): ?array {
        if ($subscription === null) {
            return null;
        }

        return [
            'id' => $subscription->id,

            'plan_name' =>
                $subscription->plan_name,

            'price' =>
                $business->formatAmount(
                    $subscription->price,
                ),

            'status' =>
                $subscription->status,

            'starts_at' =>
                $subscription
                    ->starts_at
                    ?->format(
                        'd M Y, h:i A',
                    ),

            'ends_at' =>
                $subscription
                    ->ends_at
                    ?->format(
                        'd M Y, h:i A',
                    ),

            'days_remaining' =>
                $subscription->ends_at
                    ? max(
                        0,
                        now()
                            ->startOfDay()
                            ->diffInDays(
                                $subscription
                                    ->ends_at
                                    ->copy()
                                    ->startOfDay(),
                                false,
                            ),
                    )
                    : null,

            'limits' => [
                'branches' =>
                    $subscription
                        ->max_branches,

                'staff' =>
                    $subscription
                        ->max_staff,

                'monthly_repairs' =>
                    $subscription
                        ->max_monthly_repairs,

                'inventory_items' =>
                    $subscription
                        ->max_inventory_items,
            ],

            'features' =>
                $subscription->features
                ?? [],
        ];
    }

    /**
     * @return array<int, array{
     *     status: string,
     *     label: string,
     *     count: int
     * }>
     */
    private function repairJobStatuses(
        int $businessId,
    ): array {
        $counts = RepairJob::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->select([
                'status',
            ])
            ->selectRaw(
                'COUNT(*) as status_count',
            )
            ->groupBy('status')
            ->pluck(
                'status_count',
                'status',
            );

        return collect(
            RepairJob::STATUSES,
        )
            ->map(
                fn (string $status): array => [
                    'status' => $status,

                    'label' =>
                        $this->label(
                            $status,
                        ),

                    'count' =>
                        (int) (
                            $counts[$status]
                            ?? 0
                        ),
                ],
            )
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{
     *     month: string,
     *     label: string,
     *     payments: string,
     *     expenses: string,
     *     net: string
     * }>
     */
    private function monthlyFinancialTrend(
        int $businessId,
    ): array {
        $trend = [];

        $currentMonth = now()
            ->startOfMonth();

        for (
            $monthsAgo = 5;
            $monthsAgo >= 0;
            $monthsAgo--
        ) {
            $month = $currentMonth
                ->copy()
                ->subMonthsNoOverflow(
                    $monthsAgo,
                );

            $start = $month
                ->copy()
                ->startOfMonth();

            $end = $month
                ->copy()
                ->endOfMonth();

            $payments = DB::table(
                'invoice_payments',
            )
                ->where(
                    'business_id',
                    $businessId,
                )
                ->whereBetween(
                    'paid_at',
                    [
                        $start,
                        $end,
                    ],
                )
                ->sum('amount');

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
                    $start->toDateString(),
                )
                ->whereDate(
                    'expense_date',
                    '<=',
                    $end->toDateString(),
                )
                ->sum('amount');

            $trend[] = [
                'month' =>
                    $month->format('Y-m'),

                'label' =>
                    $month->format('M Y'),

                'payments' =>
                    $this->formatMoney(
                        $payments,
                    ),

                'expenses' =>
                    $this->formatMoney(
                        $expenses,
                    ),

                'net' =>
                    $this->formatMoney(
                        (float) $payments -
                        (float) $expenses,
                    ),
            ];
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

    private function label(
        string $value,
    ): string {
        return str($value)
            ->replace('_', ' ')
            ->title()
            ->toString();
    }

    private function enumValue(
        mixed $value,
    ): mixed {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        return $value;
    }
}