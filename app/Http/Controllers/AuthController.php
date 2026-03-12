<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ConnectionLog;
use App\Mail\ClientRegistered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use App\Mail\ResetPasswordLink;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AuthController extends Controller
{
    private function logConnection($clientId, $status, Request $request)
    {
        try {
            ConnectionLog::create([
                'client_id' => $clientId,
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'status' => $status
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to log connection: ' . $e->getMessage());
        }
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'email' => 'required|email|unique:clients',
            'password' => 'required|string|min:6',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['cle_api'] = (string) Str::uuid();
        $validated['statut'] = true;
        $validated['role'] = 'merchant';

        $client = Client::create($validated);

        try {
            Mail::to($client->email)->send(new ClientRegistered($client));
        } catch (\Exception $e) {
            \Log::error('Mail sending failed: ' . $e->getMessage());
        }

        $token = $client->createToken('auth-token')->plainTextToken;
        $this->logConnection($client->id, 'success', $request);

        return response()->json([
            'message' => 'Compte créé avec succès',
            'client_id' => $client->id,
            'token' => $token,
            'role' => $client->role ?? 'merchant',
            'is_email_verified' => false,
            'user' => [
                'id' => $client->id,
                'name' => $client->nom,
                'email' => $client->email,
                'cle_api' => $client->cle_api,
            ]
        ], 201);
    }

    public function onboarding(Request $request)
    {
        $validated = $request->validate([
            'telephone' => 'required|string|max:20',
            'entreprise' => 'nullable|string|max:255',
            'country' => 'required|string|max:10',
            'currency' => 'required|string|max:3',
            'discovery_source' => 'nullable|string|max:255',
        ]);

        $client = $request->user();
        if (!$client) {
            return response()->json(['message' => 'Non authentifié'], 401);
        }

        $client->update($validated);

        return response()->json([
            'message' => 'Configuration terminée avec succès',
            'user' => [
                'id' => $client->id,
                'name' => $client->nom,
                'entreprise' => $client->entreprise,
                'email' => $client->email,
                'telephone' => $client->telephone,
                'cle_api' => $client->cle_api,
                'country' => $client->country,
                'currency' => $client->currency,
                'discovery_source' => $client->discovery_source,
            ]
        ]);
    }

    public function resendEmail(Request $request)
    {
        $request->validate(['user_id' => 'required|integer']);
        $client = Client::find($request->user_id);
        
        if ($client) {
            try {
                Mail::to($client->email)->send(new ClientRegistered($client));
            } catch (\Exception $e) {
                \Log::error('Resend mail failed: ' . $e->getMessage());
            }
        }
        
        return response()->json(['message' => 'Email sent']);
    }

    public function verifyEmail(Request $request)
    {
        $token = $request->get('token') ?: $request->get('email');
        
        if (!$token) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Token manquant'], 400);
            }
            return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/login?error=missing_token');
        }

        $email = $token;
        if (!str_contains($token, '@')) {
            try {
                $decoded = base64_decode($token);
                if (str_contains($decoded, '@')) {
                    $email = $decoded;
                }
            } catch (\Exception $e) {}
        }

        $client = Client::where('email', $email)->first();

        if (!$client) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Client non trouvé'], 404);
            }
            return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/login?error=invalid_token');
        }

        if (!$client->email_verified_at) {
            $client->email_verified_at = now();
            $client->save();
        }

        if ($request->isMethod('post') || $request->wantsJson()) {
            return response()->json(['message' => 'Email vérifié avec succès']);
        }

        return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/login?verified=1&email=' . urlencode($client->email));
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $client = Client::where('email', $request->email)->first();

        if (!$client || !Hash::check($request->password, $client->password)) {
            if (!$client || $client->password !== $request->password) {
                if ($client) {
                    $this->logConnection($client->id, 'failed', $request);
                }
                throw ValidationException::withMessages([
                    'email' => ['Les identifiants fournis sont incorrects.'],
                ]);
            }
        }

        if ($client->statut !== 'actif' && $client->statut != 1) {
            $this->logConnection($client->id, 'failed', $request);
            throw ValidationException::withMessages([
                'email' => ['Votre compte est inactif ou suspendu.'],
            ]);
        }

        $this->logConnection($client->id, 'success', $request);
        $token = $client->createToken('auth-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'role' => $client->role ?? 'merchant',
            'is_email_verified' => !is_null($client->email_verified_at),
            'user' => [
                'id' => $client->id,
                'name' => $client->nom,
                'entreprise' => $client->entreprise,
                'email' => $client->email,
                'telephone' => $client->telephone,
                'cle_api' => $client->cle_api,
                'country' => $client->country,
                'currency' => $client->currency,
            ]
        ]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'client_id' => 'required|integer',
            'current_password' => 'required',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $client = Client::findOrFail($request->client_id);

        if (!Hash::check($request->current_password, $client->password)) {
            if ($client->password !== $request->current_password) {
                throw ValidationException::withMessages([
                    'current_password' => ['Le mot de passe actuel est incorrect.'],
                ]);
            }
        }

        $client->password = Hash::make($request->new_password);
        $client->save();

        return response()->json(['message' => 'Mot de passe mis à jour avec succès.']);
    }

    public function getConnectionLogs($clientId)
    {
        $logs = ConnectionLog::where('client_id', $clientId)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json($logs);
    }
    
    public function verifyPassword(Request $request)
    {
        $request->validate([
            'client_id' => 'required|integer',
            'password' => 'required|string',
        ]);

        $client = Client::findOrFail($request->client_id);

        if (Hash::check($request->password, $client->password) || $client->password === $request->password) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Mot de passe incorrect.'], 401);
    }

    public function user(Request $request)
    {
        return response()->json(['message' => 'Not implemented yet in MVP mock'], 501);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $client = Client::where('email', $request->email)->first();

        if (!$client) {
            return response()->json(['message' => 'Si cet email correspond à un compte, un lien de réinitialisation sera envoyé.'], 200);
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => $token,
                'created_at' => Carbon::now()
            ]
        );

        try {
            Mail::to($client->email)->send(new ResetPasswordLink($client, $token));
        } catch (\Exception $e) {
            \Log::error('Password reset mail failed: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de l\'envoi de l\'email.'], 500);
        }

        return response()->json(['message' => 'Lien de réinitialisation envoyé avec succès.']);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $reset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        if (!$reset || Carbon::parse($reset->created_at)->addMinutes(60)->isPast()) {
            return response()->json(['message' => 'Lien invalide ou expiré.'], 400);
        }

        $client = Client::where('email', $request->email)->first();
        if (!$client) {
            return response()->json(['message' => 'Utilisateur non trouvé.'], 404);
        }

        $client->password = Hash::make($request->password);
        $client->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json(['message' => 'Votre mot de passe a été réinitialisé avec succès.']);
    }
}
