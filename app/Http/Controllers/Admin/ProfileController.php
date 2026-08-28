<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Throwable;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function edit(Request $request): Response
    {
        $admin = $this->adminUser($request);

        return $this->responseService->render(
            'Admin/Profile/Index',
            [
                'profile' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'phone' => $admin->phone,
                ],
            ],
        );
    }

    public function update(Request $request): RedirectResponse
    {
        $admin = $this->adminUser($request);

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
                Rule::unique('admins', 'email')->ignore($admin->id),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],
        ]);

        try {
            DB::transaction(function () use ($admin, $validated): void {
                Admin::query()
                    ->whereKey($admin->id)
                    ->lockForUpdate()
                    ->firstOrFail()
                    ->update($validated);
            }, 3);

            return $this->responseService->success(
                'Profile updated successfully.',
                'admin.profile.edit',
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
        $admin = $this->adminUser($request);

        $validated = $request->validate([
            'current_password' => [
                'required',
                'current_password:admin',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        try {
            DB::transaction(function () use ($admin, $validated): void {
                Admin::query()
                    ->whereKey($admin->id)
                    ->lockForUpdate()
                    ->firstOrFail()
                    ->update([
                        'password' => $validated['password'],
                    ]);
            }, 3);

            return $this->responseService->success(
                'Password updated successfully.',
                'admin.profile.edit',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update your password.',
            );
        }
    }

    private function adminUser(Request $request): Admin
    {
        /** @var Admin|null $admin */
        $admin = $request->user('admin');

        abort_if($admin === null, 403);

        return $admin;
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
