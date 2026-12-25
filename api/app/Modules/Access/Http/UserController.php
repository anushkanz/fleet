<?php

namespace App\Modules\Access\Http;

use App\Models\User;
use App\Modules\Access\Actions\CreateUser;
use App\Modules\Access\Actions\DeactivateUser;
use App\Modules\Access\Actions\ReactivateUser;
use App\Modules\Access\Actions\ResendInvitation;
use App\Modules\Access\Actions\ResetTwoFactor;
use App\Modules\Access\Actions\UpdateUser;
use App\Modules\Access\Enums\StaffRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()->with('roles')->orderBy('name')->orderBy('email')->get();

        return response()->json([
            'users' => $users->map(fn (User $user): array => $this->payload($user))->values(),
        ]);
    }

    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return response()->json(['user' => $this->payload($user)]);
    }

    public function store(Request $request, CreateUser $action): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::enum(StaffRole::class)],
        ]);

        $role = StaffRole::from($validated['role']);
        Gate::authorize('create', [User::class, $role]);

        $user = $action->handle($validated['name'], $validated['email'], $role);

        return response()->json(['user' => $this->payload($user)], 201);
    }

    public function update(Request $request, User $user, UpdateUser $action): JsonResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::enum(StaffRole::class)],
        ]);

        $role = StaffRole::from($validated['role']);
        Gate::authorize('create', [User::class, $role]);

        return response()->json(['user' => $this->payload($action->handle($user, $validated['name'], $validated['email'], $role))]);
    }

    public function deactivate(Request $request, User $user, DeactivateUser $action): JsonResponse
    {
        Gate::authorize('deactivate', $user);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(['user' => $this->payload($action->handle($user, $validated['reason'] ?? null))]);
    }

    public function reactivate(User $user, ReactivateUser $action): JsonResponse
    {
        Gate::authorize('reactivate', $user);

        return response()->json(['user' => $this->payload($action->handle($user))]);
    }

    public function resendInvitation(User $user, ResendInvitation $action): JsonResponse
    {
        Gate::authorize('resendInvitation', $user);

        return response()->json(['user' => $this->payload($action->handle($user))]);
    }

    public function resetTwoFactor(User $user, ResetTwoFactor $action): JsonResponse
    {
        Gate::authorize('resetTwoFactor', $user);

        return response()->json(['user' => $this->payload($action->handle($user))]);
    }

    /** @return array<string, mixed> */
    private function payload(User $user): array
    {
        $user->load('roles');

        return [
            'id' => $user->ulid,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->getRoleNames()->first(),
            'deactivated' => $user->isDeactivated(),
            'two_factor_enabled' => $user->hasTwoFactorEnabled(),
            'invitation_pending' => $user->password === null,
        ];
    }
}
