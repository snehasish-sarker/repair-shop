<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\CashRegisterSession;
use App\Models\CashRegisterTransaction;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\ResponseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

class CashRegisterController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly CashRegisterService $cashRegisterService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'cash_register.view',
        );

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                Rule::in(
                    CashRegisterTransaction::STATUSES,
                ),
            ],

            'direction' => [
                'nullable',
                Rule::in(
                    CashRegisterTransaction::DIRECTIONS,
                ),
            ],

            'source' => [
                'nullable',
                Rule::in(
                    CashRegisterTransaction::SOURCES,
                ),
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

            'per_page' => [
                'nullable',
                'integer',
                Rule::in([
                    10,
                    25,
                    50,
                    100,
                ]),
            ],
        ]);

        $businessId = (int) $user->business_id;

        $search = $this->nullableTrimmed(
            $validated['search'] ?? null,
        );

        $status =
            $validated['status'] ?? null;

        $direction =
            $validated['direction'] ?? null;

        $source =
            $validated['source'] ?? null;

        $dateFrom =
            $validated['date_from'] ?? null;

        $dateTo =
            $validated['date_to'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $openSession = CashRegisterSession::query()
            ->forBusiness($businessId)
            ->open()
            ->with([
                'opener:id,name,email',
                'closer:id,name,email',
            ])
            ->first();

        if ($openSession !== null) {
            $openSession = $this->cashRegisterService
                ->refreshSession(
                    businessId: $businessId,
                    sessionId: $openSession->id,
                );

            $openSession->load([
                'opener:id,name,email',
                'closer:id,name,email',
            ]);
        }

        $transactionQuery =
            CashRegisterTransaction::query()
                ->forBusiness($businessId)
                ->when(
                    $openSession !== null,
                    fn (Builder $query): Builder =>
                        $query->forSession(
                            $openSession->id,
                        ),
                )
                ->when(
                    $openSession === null,
                    fn (Builder $query): Builder =>
                        $query->whereRaw(
                            '1 = 0',
                        ),
                )
                ->search($search)
                ->status($status)
                ->direction($direction)
                ->source($source)
                ->dateBetween(
                    $dateFrom,
                    $dateTo,
                );

        $transactionSummary = [
            'recorded_count' =>
                (clone $transactionQuery)
                    ->recorded()
                    ->count(),

            'cash_in_total' =>
                $this->formatMoney(
                    (clone $transactionQuery)
                        ->recorded()
                        ->where(
                            'direction',
                            CashRegisterTransaction::DIRECTION_CASH_IN,
                        )
                        ->sum('amount'),
                ),

            'cash_out_total' =>
                $this->formatMoney(
                    (clone $transactionQuery)
                        ->recorded()
                        ->where(
                            'direction',
                            CashRegisterTransaction::DIRECTION_CASH_OUT,
                        )
                        ->sum('amount'),
                ),

            'voided_count' =>
                (clone $transactionQuery)
                    ->voided()
                    ->count(),
        ];

        $transactions = $transactionQuery
            ->with([
                'creator:id,name,email',
                'voider:id,name,email',
                'invoicePayment:id,invoice_id,payment_number',
                'expense:id,expense_number',
            ])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(
                fn (
                    CashRegisterTransaction $transaction,
                ): array => $this->transactionData(
                    $transaction,
                ),
            );

        $recentSessions = CashRegisterSession::query()
            ->forBusiness($businessId)
            ->closed()
            ->with([
                'opener:id,name,email',
                'closer:id,name,email',
            ])
            ->withCount([
                'transactions',
            ])
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(
                fn (
                    CashRegisterSession $session,
                ): array => $this->sessionData(
                    $session,
                ),
            )
            ->all();

        return $this->responseService->render(
            'Business/CashRegister/Index',
            [
                'openSession' => $openSession !== null
                    ? $this->sessionData(
                        $openSession,
                    )
                    : null,

                'transactions' => $transactions,

                'transactionSummary' =>
                    $transactionSummary,

                'recentSessions' =>
                    $recentSessions,

                'transactionStatuses' =>
                    $this->transactionStatusOptions(),

                'directions' =>
                    $this->directionOptions(),

                'sources' =>
                    $this->sourceOptions(),

                'filters' => [
                    'search' => $search ?? '',
                    'status' => $status,
                    'direction' => $direction,
                    'source' => $source,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'per_page' => $perPage,
                ],

                'defaults' => [
                    'openSession' => [
                        'opening_balance' => '0.00',
                        'opened_at' =>
                            now()->format(
                                'Y-m-d\TH:i',
                            ),
                        'opening_notes' => '',
                    ],

                    'transaction' => [
                        'direction' =>
                            CashRegisterTransaction::DIRECTION_CASH_IN,
                        'amount' => '0.00',
                        'occurred_at' =>
                            now()->format(
                                'Y-m-d\TH:i',
                            ),
                        'description' => '',
                        'reference' => '',
                        'notes' => '',
                    ],

                    'closeSession' => [
                        'actual_closing_balance' =>
                            $openSession?->expected_closing_balance
                            ?? '0.00',

                        'closed_at' =>
                            now()->format(
                                'Y-m-d\TH:i',
                            ),

                        'closing_notes' => '',
                    ],
                ],
            ],
        );
    }

    private function businessUser(Request $request): User
    {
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
     * @return array<string, mixed>
     */
    private function sessionData(
        CashRegisterSession $session,
    ): array {
        return [
            'id' => $session->id,

            'session_number' =>
                $session->session_number,

            'status' =>
                $session->status,

            'status_label' =>
                $session->status_label,

            'currency' =>
                $session->currency,

            'opening_balance' =>
                $session->opening_balance,

            'cash_in_total' =>
                $session->cash_in_total,

            'cash_out_total' =>
                $session->cash_out_total,

            'expected_closing_balance' =>
                $session->expected_closing_balance,

            'actual_closing_balance' =>
                $session->actual_closing_balance,

            'closing_variance' =>
                $session->closing_variance,

            'opened_at' =>
                $session->opened_at?->format(
                    'Y-m-d H:i',
                ),

            'closed_at' =>
                $session->closed_at?->format(
                    'Y-m-d H:i',
                ),

            'opening_notes' =>
                $session->opening_notes,

            'closing_notes' =>
                $session->closing_notes,

            'is_open' =>
                $session->is_open,

            'is_closed' =>
                $session->is_closed,

            'can_receive_transactions' =>
                $session->can_receive_transactions,

            'can_close' =>
                $session->can_close,

            'transactions_count' =>
                isset($session->transactions_count)
                    ? (int) $session->transactions_count
                    : null,

            'opener' =>
                $session->opener
                    ? [
                        'id' =>
                            $session->opener->id,

                        'name' =>
                            $session->opener->name,

                        'email' =>
                            $session->opener->email,
                    ]
                    : null,

            'closer' =>
                $session->closer
                    ? [
                        'id' =>
                            $session->closer->id,

                        'name' =>
                            $session->closer->name,

                        'email' =>
                            $session->closer->email,
                    ]
                    : null,

            'created_at' =>
                $session->created_at?->format(
                    'Y-m-d H:i',
                ),

            'updated_at' =>
                $session->updated_at?->format(
                    'Y-m-d H:i',
                ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionData(
        CashRegisterTransaction $transaction,
    ): array {
        return [
            'id' =>
                $transaction->id,

            'cash_register_session_id' =>
                $transaction->cash_register_session_id,

            'invoice_payment_id' =>
                $transaction->invoice_payment_id,

            'expense_id' =>
                $transaction->expense_id,

            'transaction_number' =>
                $transaction->transaction_number,

            'status' =>
                $transaction->status,

            'status_label' =>
                $transaction->status_label,

            'direction' =>
                $transaction->direction,

            'direction_label' =>
                $transaction->direction_label,

            'source' =>
                $transaction->source,

            'source_label' =>
                $transaction->source_label,

            'currency' =>
                $transaction->currency,

            'amount' =>
                $transaction->amount,

            'occurred_at' =>
                $transaction->occurred_at?->format(
                    'Y-m-d H:i',
                ),

            'description' =>
                $transaction->description,

            'reference' =>
                $transaction->reference,

            'notes' =>
                $transaction->notes,

            'voided_at' =>
                $transaction->voided_at?->format(
                    'Y-m-d H:i',
                ),

            'void_reason' =>
                $transaction->void_reason,

            'is_recorded' =>
                $transaction->is_recorded,

            'is_voided' =>
                $transaction->is_voided,

            'is_manual' =>
                $transaction->is_manual,

            'is_cash_in' =>
                $transaction->is_cash_in,

            'is_cash_out' =>
                $transaction->is_cash_out,

            'is_voidable' =>
                $transaction->is_voidable,

            'creator' =>
                $transaction->creator
                    ? [
                        'id' =>
                            $transaction->creator->id,

                        'name' =>
                            $transaction->creator->name,

                        'email' =>
                            $transaction->creator->email,
                    ]
                    : null,

            'voider' =>
                $transaction->voider
                    ? [
                        'id' =>
                            $transaction->voider->id,

                        'name' =>
                            $transaction->voider->name,

                        'email' =>
                            $transaction->voider->email,
                    ]
                    : null,

            'invoice_payment' =>
                $transaction->invoicePayment
                    ? [
                        'id' =>
                            $transaction->invoicePayment->id,

                        'invoice_id' =>
                            $transaction->invoicePayment->invoice_id,

                        'payment_number' =>
                            $transaction->invoicePayment->payment_number,
                    ]
                    : null,

            'expense' =>
                $transaction->expense
                    ? [
                        'id' =>
                            $transaction->expense->id,

                        'expense_number' =>
                            $transaction->expense->expense_number,
                    ]
                    : null,

            'created_at' =>
                $transaction->created_at?->format(
                    'Y-m-d H:i',
                ),

            'updated_at' =>
                $transaction->updated_at?->format(
                    'Y-m-d H:i',
                ),
        ];
    }

    /**
     * @return array<int, array{
     *     value: string,
     *     label: string
     * }>
     */
    private function transactionStatusOptions(): array
    {
        return [
            [
                'value' =>
                    CashRegisterTransaction::STATUS_RECORDED,

                'label' =>
                    'Recorded',
            ],

            [
                'value' =>
                    CashRegisterTransaction::STATUS_VOIDED,

                'label' =>
                    'Voided',
            ],
        ];
    }

    /**
     * @return array<int, array{
     *     value: string,
     *     label: string
     * }>
     */
    private function directionOptions(): array
    {
        return [
            [
                'value' =>
                    CashRegisterTransaction::DIRECTION_CASH_IN,

                'label' =>
                    'Cash In',
            ],

            [
                'value' =>
                    CashRegisterTransaction::DIRECTION_CASH_OUT,

                'label' =>
                    'Cash Out',
            ],
        ];
    }

    /**
     * @return array<int, array{
     *     value: string,
     *     label: string
     * }>
     */
    private function sourceOptions(): array
    {
        return [
            [
                'value' =>
                    CashRegisterTransaction::SOURCE_MANUAL,

                'label' =>
                    'Manual',
            ],

            [
                'value' =>
                    CashRegisterTransaction::SOURCE_INVOICE_PAYMENT,

                'label' =>
                    'Invoice Payment',
            ],

            [
                'value' =>
                    CashRegisterTransaction::SOURCE_EXPENSE,

                'label' =>
                    'Expense',
            ],
        ];
    }

    private function nullableTrimmed(
        mixed $value,
    ): ?string {
        if (!filled($value)) {
            return null;
        }

        return trim(
            (string) $value,
        );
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
}