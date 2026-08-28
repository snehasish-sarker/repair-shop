<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function edit(Request $request): Response
    {
        $user = $this->businessUser($request);

        return $this->responseService->render(
            'Business/Profile/Index',
            [
                'profile' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'user_type' => $user->user_type,
                ],
            ],
        );
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->normalizeInput($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
        ]);

        try {
            DB::transaction(function () use ($user, $validated): void {
                User::query()
                    ->whereKey($user->id)
                    ->lockForUpdate()
                    ->firstOrFail()
                    ->update($validated);
            }, 3);

            return $this->responseService->success(
                'Profile updated successfully.',
                'business.profile.edit',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update your profile.',
            );
        }
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->businessUser($request);

        $validated = $request->validate([
            'current_password' => [
                'required',
                'current_password:web',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        try {
            DB::transaction(function () use ($user, $validated): void {
                User::query()
                    ->whereKey($user->id)
                    ->lockForUpdate()
                    ->firstOrFail()
                    ->update([
                        'password' => $validated['password'],
                    ]);
            }, 3);

            return $this->responseService->success(
                'Password updated successfully.',
                'business.profile.edit',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update your password.',
            );
        }
    }

    private function businessUser(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if(
            $user === null || $user->business_id === null,
            403,
        );

        app(PermissionRegistrar::class)->setPermissionsTeamId(
            $user->business_id,
        );

        return $user;
    }

    private function normalizeInput(Request $request): void
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => trim((string) $request->input('email')),
            'phone' => $this->nullableTrimmed($request->input('phone')),
        ]);
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        if (!filled($value)) {
            return null;
        }

        return trim((string) $value);
    }
}
