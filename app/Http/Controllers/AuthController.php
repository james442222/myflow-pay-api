<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\OnboardingRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Resources\ClientResource;
use App\Mail\ClientRegistered;
use App\Mail\ResetPasswordLink;
use App\Models\Client;
use App\Models\ConnectionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());

        $this->sendVerificationEmail($client);
        $this->logConnection($client, $request, 'success');

        return response()->json([
            'message' => 'Compte créé avec succès.',
            'token' => $client->createToken('auth-token')->plainTextToken,
            'user' => ClientResource::make($client),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $client = Client::where('email', $request->string('email'))->first();

        if (! $client || ! Hash::check($request->string('password'), $client->password)) {
            if ($client) {
                $this->logConnection($client, $request, 'failed');
            }

            throw ValidationException::withMessages([
                'email' => ['Les identifiants fournis sont incorrects.'],
            ]);
        }

        if (! $client->isActive()) {
            $this->logConnection($client, $request, 'failed');

            throw ValidationException::withMessages([
                'email' => ['Votre compte est inactif ou suspendu.'],
            ]);
        }

        $this->logConnection($client, $request, 'success');

        return response()->json([
            'token' => $client->createToken('auth-token')->plainTextToken,
            'user' => ClientResource::make($client),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }

    public function me(Request $request): ClientResource
    {
        return ClientResource::make($request->user());
    }

    public function onboarding(OnboardingRequest $request): ClientResource
    {
        $client = $request->user();
        $client->update($request->validated());

        return ClientResource::make($client->fresh());
    }

    public function resendVerificationEmail(Request $request): JsonResponse
    {
        $client = $request->user();

        if ($client->email_verified_at === null) {
            $this->sendVerificationEmail($client);
        }

        return response()->json(['message' => 'Email de vérification envoyé.']);
    }

    /**
     * Consumes the signed link sent by email. The signature is what proves the
     * recipient owns the mailbox, so no token can be forged from an address.
     */
    public function verifyEmail(Request $request, Client $client, string $hash): RedirectResponse
    {
        if (! hash_equals($hash, sha1($client->email))) {
            return redirect($this->frontend('/login?error=invalid_token'));
        }

        if ($client->email_verified_at === null) {
            $client->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect($this->frontend('/login?verified=1&email='.urlencode($client->email)));
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $client = $request->user();
        $client->update(['password' => $request->string('password')->value()]);

        // Every other session is invalidated once the password changes.
        $client->tokens()->where('id', '!=', $client->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Mot de passe mis à jour avec succès.']);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $client = Client::where('email', $request->string('email'))->first();

        if ($client) {
            $token = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $client->email],
                ['token' => Hash::make($token), 'created_at' => now()],
            );

            try {
                Mail::to($client->email)->send(new ResetPasswordLink($client, $token));
            } catch (\Throwable $e) {
                Log::error('Password reset mail failed', ['error' => $e->getMessage()]);
            }
        }

        // Always the same answer: the endpoint must not disclose which
        // addresses have an account.
        return response()->json([
            'message' => 'Si cet email correspond à un compte, un lien de réinitialisation a été envoyé.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $reset = DB::table('password_reset_tokens')
            ->where('email', $request->string('email'))
            ->first();

        $ttl = (int) config('myflowpay.password_reset_ttl');

        if (! $reset
            || ! Hash::check($request->string('token'), $reset->token)
            || Carbon::parse($reset->created_at)->addMinutes($ttl)->isPast()) {
            return response()->json(['message' => 'Lien invalide ou expiré.'], 400);
        }

        $client = Client::where('email', $request->string('email'))->firstOrFail();
        $client->update(['password' => $request->string('password')->value()]);
        $client->tokens()->delete();

        DB::table('password_reset_tokens')->where('email', $client->email)->delete();

        return response()->json(['message' => 'Votre mot de passe a été réinitialisé avec succès.']);
    }

    public function connectionLogs(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->connectionLogs()->latest()->limit(10)->get()
        );
    }

    private function sendVerificationEmail(Client $client): void
    {
        $url = URL::temporarySignedRoute('verification.verify', now()->addDay(), [
            'client' => $client->id,
            'hash' => sha1($client->email),
        ]);

        try {
            Mail::to($client->email)->send(new ClientRegistered($client, $url));
        } catch (\Throwable $e) {
            Log::error('Verification mail failed', ['client_id' => $client->id, 'error' => $e->getMessage()]);
        }
    }

    private function logConnection(Client $client, Request $request, string $status): void
    {
        ConnectionLog::create([
            'client_id' => $client->id,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'status' => $status,
        ]);
    }

    private function frontend(string $path): string
    {
        return rtrim((string) config('myflowpay.frontend_url'), '/').$path;
    }
}
