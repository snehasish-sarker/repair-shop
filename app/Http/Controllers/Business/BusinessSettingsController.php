<?php

namespace App\Http\Controllers\Business;

use App\Enums\BusinessCurrency;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class BusinessSettingsController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'business_settings.view');

        $business = $this->tenantBusiness($user);

        return $this->responseService->render(
            'Business/Settings/Index',
            [
                'business' => [
                    'id' => $business->id,
                    'name' => $business->name,
                    'slug' => $business->slug,
                    'email' => $business->email,
                    'phone' => $business->phone,
                    'address' => $business->address,
                    'currency' => $business->currency->value,
                    'logo' => $business->logo,

                    'logo_url' => $business->logo
                        ? Storage::disk('public')->url(
                            $business->logo,
                        )
                        : null,
                ],

                'currencyOptions' =>
                    BusinessCurrency::options(),
            ],
        );
    }

    public function update(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'business_settings.update');

        $businessId = (int) $user->business_id;

        $this->normalizeInput($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',

                Rule::unique(
                    'businesses',
                    'email',
                )->ignore($businessId),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',

                Rule::unique(
                    'businesses',
                    'phone',
                )->ignore($businessId),
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'currency' => [
                'required',
                Rule::enum(
                    BusinessCurrency::class,
                ),
            ],

            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        $newLogo = null;
        $oldLogo = null;

        try {
            if ($request->hasFile('logo')) {
                $newLogo = $request
                    ->file('logo')
                    ->store(
                        'businesses/logos',
                        'public',
                    );
            }

            DB::transaction(
                function () use (
                    $businessId,
                    $validated,
                    $newLogo,
                    &$oldLogo,
                ): void {
                    $business = Business::query()
                        ->whereKey($businessId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $oldLogo = $business->logo;

                    $updateData = [
                        'name' =>
                            $validated['name'],

                        'email' =>
                            $validated['email']
                            ?? null,

                        'phone' =>
                            $validated['phone']
                            ?? null,

                        'address' =>
                            $validated['address']
                            ?? null,

                        'currency' =>
                            $validated['currency'],
                    ];

                    if ($newLogo !== null) {
                        $updateData['logo'] =
                            $newLogo;
                    }

                    $business->update(
                        $updateData,
                    );
                },
                3,
            );

            if (
                $newLogo !== null &&
                $oldLogo !== null &&
                $oldLogo !== $newLogo
            ) {
                Storage::disk('public')->delete(
                    $oldLogo,
                );
            }

            return $this->responseService->success(
                'Business settings updated successfully.',
                'business.settings.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            if ($newLogo !== null) {
                Storage::disk('public')->delete(
                    $newLogo,
                );
            }

            return $this->responseService->fail(
                'Unable to update the business settings.',
            );
        }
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

    private function tenantBusiness(
        User $user,
    ): Business {
        return Business::query()
            ->whereKey(
                $user->business_id,
            )
            ->firstOrFail();
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'name' => trim(
                (string) $request->input(
                    'name',
                ),
            ),

            'email' =>
                $this->nullableTrimmed(
                    $request->input(
                        'email',
                    ),
                ),

            'phone' =>
                $this->nullableTrimmed(
                    $request->input(
                        'phone',
                    ),
                ),

            'address' =>
                $this->nullableTrimmed(
                    $request->input(
                        'address',
                    ),
                ),

            'currency' => trim(
                (string) $request->input(
                    'currency',
                ),
            ),
        ]);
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
}