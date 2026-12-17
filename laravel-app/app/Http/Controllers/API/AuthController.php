<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\SigninRequest;
use App\Http\Requests\Auth\UpdateAvatarRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function signin(SigninRequest $request)
    {
        $user = User::where('username', $request->input('username'))->first();

        // Same message for unknown username and wrong password (no account enumeration)
        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'username' => 'The username or password is incorrect.',
            ]);
        }

        if (!$user->isEnabled()) {
            throw ValidationException::withMessages([
                'username' => 'Your account has been disabled. Please contact an administrator.',
            ]);
        }

        if ($user->isMissingBranch()) {
            throw ValidationException::withMessages([
                'username' => 'Your account is not assigned to a branch. Please contact the Director.',
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        AuditLogger::log('signin', $user, "{$user->username} signed in", null, null, $user->id);

        return response([
            'message' => 'Signed in successfully.',
            'user' => new UserResource($user),
            'token' => $token,
        ], 200);
    }

    public function signout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        AuditLogger::log('signout', $request->user(), "{$request->user()->username} signed out");

        return response([
            'message' => 'Signed out successfully.',
        ], 200);
    }

    /**
     * Validate the current token and return the authenticated user.
     */
    public function verify(Request $request)
    {
        return response([
            'message' => 'Token is valid.',
            'user' => new UserResource($request->user()),
        ], 200);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $user->update($request->validated());

        return response([
            'message' => 'Profile updated successfully.',
            'user' => new UserResource($user),
        ], 200);
    }

    /**
     * Set the signed-in user's profile photo (a small base64 data URL, resized by the browser).
     */
    public function updateAvatar(UpdateAvatarRequest $request)
    {
        $user = $request->user();
        $user->update(['avatar' => $request->input('avatar')]);

        return response([
            'message' => 'Profile photo updated.',
            'user' => new UserResource($user),
        ], 200);
    }

    public function deleteAvatar(Request $request)
    {
        $user = $request->user();
        $user->update(['avatar' => null]);

        return response([
            'message' => 'Profile photo removed.',
            'user' => new UserResource($user),
        ], 200);
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        $user = $request->user();

        if (!Hash::check($request->input('current_password'), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        $user->password = $request->input('new_password');
        $user->save();

        // Sign out every other session; keep the current token alive
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response([
            'message' => 'Password changed successfully.',
        ], 200);
    }
}
