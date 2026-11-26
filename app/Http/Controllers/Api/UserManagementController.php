<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateRoleCapabilitiesRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserManagementController extends Controller
{
    public function __construct(private readonly UserManagementService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->service->listUsers($request->only(['q', 'role', 'is_active', 'page', 'page_size']))
        );
    }

    public function show(string $user): JsonResponse
    {
        $model = $this->service->findUser($user)->load('role.capabilities');

        return response()->json($this->service->formatUser($model));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $created = $this->service->createUser($request->user(), $request->validated());

        return response()->json($this->service->formatUser($created), 201);
    }

    public function update(UpdateUserRequest $request, string $user): JsonResponse
    {
        $model = $this->service->findUser($user);
        $updated = $this->service->updateUser($request->user(), $model, $request->validated());

        return response()->json($this->service->formatUser($updated));
    }

    public function toggleActive(Request $request, string $user): JsonResponse
    {
        $model = $this->service->findUser($user);
        $updated = $this->service->toggleActive($request->user(), $model);

        return response()->json($this->service->formatUser($updated));
    }

    public function resetPassword(Request $request, string $user): JsonResponse
    {
        $model = $this->service->findUser($user);
        $updated = $this->service->resetPassword($request->user(), $model);

        return response()->json($this->service->formatUser($updated));
    }

    public function roles(): JsonResponse
    {
        return response()->json([
            'roles' => $this->service->listRoles(),
            'capability_groups' => UserManagementService::CAPABILITY_GROUPS,
        ]);
    }

    public function updateRoleCapabilities(UpdateRoleCapabilitiesRequest $request, string $role): JsonResponse
    {
        $model = $this->service->findRole($role);
        $updated = $this->service->updateRoleCapabilities(
            $request->user(),
            $model,
            $request->validated('capabilities')
        );

        return response()->json([
            'id' => $updated->id,
            'name' => $updated->name,
            'slug' => $updated->slug,
            'capabilities' => $updated->capabilities->pluck('capability')->values()->all(),
        ]);
    }
}
