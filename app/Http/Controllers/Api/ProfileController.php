<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TenantUserResource;
use App\Services\UserService;
use Illuminate\Http\Request;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Requests\Api\DeleteAccountRequest;
use App\Jobs\AnonymizeAndSoftDeleteUser;

class ProfileController extends Controller
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function getProfile(Request $request)
    {
        // Use the service to get user data, then transform with resource
        $user = $this->userService->get_full_profile_data($request->user()->id);

        return response()->json([
            'data' => new TenantUserResource($user)
        ], 200);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $updatedUser = $this->userService->updateProfile($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'data' => $updatedUser,
            'message' => 'Profile updated successfully'
        ], 200);
    }

    public function requestAccountDeletion(DeleteAccountRequest $request)
    {
        $user = $request->user();

        // Dispatch a job to handle the heavy lifting
        AnonymizeAndSoftDeleteUser::dispatch($user->id);

        // Immediately revoke tokens to log the user out
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Your account deletion request is being processed. You have been logged out.'
        ], 202); // 202 Accepted
    }
}