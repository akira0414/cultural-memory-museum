<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Support\LoginHelper;
use Illuminate\Support\Facades\Validator;

class SessionController
{
    /**
     * 登入並取得存取權杖。
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        $data = Validator::make($request->isJson() ? $request->json()->all() : $request->post(), LoginHelper::rules() + [
            'device_name' => ['nullable', 'string', 'max:80'],
        ])->validate();

        $user = LoginHelper::authenticate($data, $request->ip(), useSession: false);
        $expires = now()->addDays(30);
        $token = $user->createToken($data['device_name'] ?? 'App', ['read'], $expires);
        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_at' => $expires->toISOString(),
            'user' => $this->profile($user),
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * 取得登入使用者的資料。
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->profile($request->user())])
            ->header('Cache-Control', 'private, no-store');
    }

    /**
     * 登出並撤銷存取權杖。
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

    /**
     * 取得使用者的必要資料。
     * @param \App\Models\User $user
     * @return array
     */
    private function profile(User $user): array
    {
        return $user->only(['id', 'name', 'email']) + ['email_verified' => $user->hasVerifiedEmail()];
    }
}
