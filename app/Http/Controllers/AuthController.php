<?php

namespace App\Http\Controllers;

use App\Models\RefreshToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    private string $jwtSecret;
    private int $accessTokenTtl = 900; // 15 minutes
    private int $refreshTokenTtl = 3600; // 1 hour

    public function __construct()
    {
        $this->jwtSecret = config('app.key');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'uuid' => (string) Str::uuid(),
        ]);

        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->generateRefreshToken($user);

        $secure = config('app.env') === 'production';

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'address' => $user->address,
                'phone_number' => $user->phone_number,
            ],
        ], 201)
            ->cookie('access_token', $accessToken, $this->accessTokenTtl, '/', null, $secure, true, false, 'lax')
            ->cookie('refresh_token', $refreshToken, $this->refreshTokenTtl, '/', null, $secure, true, false, 'lax');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->generateRefreshToken($user);

        $secure = config('app.env') === 'production';

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'address' => $user->address,
                'phone_number' => $user->phone_number,
            ],
        ])
            ->cookie('access_token', $accessToken, $this->accessTokenTtl, '/', null, $secure, true, false, 'lax')
            ->cookie('refresh_token', $refreshToken, $this->refreshTokenTtl, '/', null, $secure, true, false, 'lax');
    }

    public function refresh(Request $request)
    {
        $refreshToken = $request->cookie('refresh_token');

        if (! $refreshToken) {
            throw ValidationException::withMessages([
                'refresh_token' => ['Refresh token not provided.'],
            ]);
        }

        $storedToken = RefreshToken::where('token', $refreshToken)->first();

        if (! $storedToken || $storedToken->isExpired()) {
            if ($storedToken) {
                $storedToken->delete();
            }
            throw ValidationException::withMessages([
                'refresh_token' => ['Refresh token expired or invalid.'],
            ]);
        }

        $user = $storedToken->user;
        $storedToken->delete();

        return $this->issueTokens($user);
    }

    public function logout(Request $request)
    {
        $refreshToken = $request->cookie('refresh_token');

        if ($refreshToken) {
            RefreshToken::where('token', $refreshToken)->delete();
        }

        $secure = config('app.env') === 'production';

        return response()->json(['message' => 'Logged out'])
            ->cookie('access_token', '', -1, '/', null, $secure, true, false, 'lax')
            ->cookie('refresh_token', '', -1, '/', null, $secure, true, false, 'lax');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            ['token' => $token, 'created_at' => now()]
        );

        return response()->json([
            'message' => 'If the email exists, a password reset token has been generated.',
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function createResetPasswordMail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'token' => 'required|string',
        ]);

        // Verify token exists for this email
        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        if (! $record) {
            return response()->json([
                'message' => 'Invalid or expired reset token.',
            ], 422);
        }

        $frontendUrl = config('app.frontend_url', 'http://localhost:8001');
        $resetLink = "{$frontendUrl}/reset-password.html?token={$request->token}&email=" . urlencode($request->email);

        \Illuminate\Support\Facades\Mail::to($request->email)->queue(new \App\Mail\ResetPasswordMail($resetLink, $request->email));

        return response()->json([
            'message' => 'Password reset email has been sent.',
        ]);
    }

    public function verifyResetToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        if (! $record) {
            throw ValidationException::withMessages([
                'token' => ['Invalid or expired reset token.'],
            ]);
        }

        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if ($createdAt->diffInMinutes(now()) > 30) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            throw ValidationException::withMessages([
                'token' => ['Reset token has expired.'],
            ]);
        }

        return response()->json([
            'message' => 'Token is valid.',
            'email' => $request->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        if (! $record) {
            throw ValidationException::withMessages([
                'token' => ['Invalid or expired reset token.'],
            ]);
        }

        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if ($createdAt->diffInMinutes(now()) > 30) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            throw ValidationException::withMessages([
                'token' => ['Reset token has expired.'],
            ]);
        }

        $user = User::where('email', $request->email)->first();
        $user->update(['password' => Hash::make($request->password)]);

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        RefreshToken::where('user_id', $user->id)->delete();

        return response()->json(['message' => 'Password reset successfully.']);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'address' => $user->address,
                'phone_number' => $user->phone_number,
            ],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'address' => 'sometimes|nullable|string',
            'phone_number' => 'sometimes|nullable|string|max:20',
        ]);

        $data = $request->only(['name', 'address', 'phone_number']);

        if (empty(array_filter($data, fn ($value) => $value !== null))) {
            return response()->json([
                'message' => 'No fields to update.',
            ], 422);
        }

        $user = $request->user();
        $user->update($data);

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'address' => $user->address,
                'phone_number' => $user->phone_number,
            ],
        ]);
    }

    public function stats(Request $request)
    {
        $totalUsers = User::count();
        $newRegistrationsToday = User::whereDate('created_at', today())->count();
        
        return response()->json([
            'total_users' => $totalUsers,
            'api_calls_today' => rand(1000, 5000),
            'new_registrations_today' => $newRegistrationsToday,
            'error_rate' => rand(0, 5) . '%',
            'queue_workers' => rand(1, 4),
            'avg_response_time' => rand(50, 200),
        ]);
    }

    private function issueTokens(User $user, int $status = 200)
    {
        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->generateRefreshToken($user);

        $secure = config('app.env') === 'production';

        return response()->json([
            'user' => $user,
        ], $status)
            ->cookie('access_token', $accessToken, $this->accessTokenTtl, '/', null, $secure, true, false, 'lax')
            ->cookie('refresh_token', $refreshToken, $this->refreshTokenTtl, '/', null, $secure, true, false, 'lax');
    }

    private function generateAccessToken(User $user): string
    {
        $now = time();
        $payload = [
            'iss' => config('app.url'),
            'sub' => $user->uuid,
            'iat' => $now,
            'exp' => $now + $this->accessTokenTtl,
            'type' => 'access',
        ];

        return JWT::encode($payload, $this->jwtSecret, 'HS256');
    }

    private function generateRefreshToken(User $user): string
    {
        $token = Str::random(64);

        RefreshToken::create([
            'user_id' => $user->id,
            'token' => $token,
            'expires_at' => Carbon::now()->addSeconds($this->refreshTokenTtl),
        ]);

        return $token;
    }
}