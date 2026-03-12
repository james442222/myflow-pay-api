<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class AdminConfigController extends Controller
{
    /**
     * Get system configuration and health status.
     */
    public function index(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Check DB Connection
        $dbStatus = 'offline';
        try {
            DB::connection()->getPdo();
            $dbStatus = 'online';
        } catch (\Exception $e) {
            $dbStatus = 'offline';
        }

        // Get safe environment variables
        $mailConfig = [
            'mailer' => env('MAIL_MAILER', 'log'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', '2525'),
            'username' => env('MAIL_USERNAME', ''),
            'encryption' => env('MAIL_ENCRYPTION', 'tls'),
            'from_address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
            'from_name' => env('MAIL_FROM_NAME', env('APP_NAME')),
            // Don't send password to frontend
        ];

        return response()->json([
            'system' => [
                'database' => $dbStatus,
                'environment' => env('APP_ENV', 'production'),
                'debug' => env('APP_DEBUG', false),
                'php_version' => phpversion(),
                'laravel_version' => app()->version(),
            ],
            'mail' => $mailConfig
        ]);
    }

    /**
     * Update SMTP Mail configuration in the .env file.
     */
    public function updateMail(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'mailer' => 'required|string',
            'host' => 'required|string',
            'port' => 'required|numeric',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'encryption' => 'nullable|string',
            'from_address' => 'required|email',
            'from_name' => 'required|string',
        ]);

        $envPath = base_path('.env');
        
        if (!File::exists($envPath)) {
            return response()->json(['message' => '.env file not found'], 500);
        }

        $envContent = File::get($envPath);

        // Define the replacements
        $replacements = [
            'MAIL_MAILER' => $request->mailer,
            'MAIL_HOST' => $request->host,
            'MAIL_PORT' => $request->port,
            'MAIL_USERNAME' => $request->username ?? 'null',
            'MAIL_ENCRYPTION' => $request->encryption ?? 'null',
            'MAIL_FROM_ADDRESS' => '"' . $request->from_address . '"',
            'MAIL_FROM_NAME' => '"' . $request->from_name . '"',
        ];

        // Only update password if provided
        if ($request->filled('password')) {
            // Escape any special characters in password if necessary, or just wrap in quotes if it has spaces
            $password = $request->password;
            if (str_contains($password, ' ')) {
                $password = '"' . $password . '"';
            }
            $replacements['MAIL_PASSWORD'] = $password;
        }

        // Loop through and update exact lines matching the keys
        foreach ($replacements as $key => $value) {
            // Pattern to match existing key
            $pattern = "/^{$key}=.*/m";
            
            if (preg_match($pattern, $envContent)) {
                // Replace existing
                $envContent = preg_replace($pattern, "{$key}={$value}", $envContent);
            } else {
                // Append if not exists
                $envContent .= "\n{$key}={$value}";
            }
        }

        // Defer saving to .env and clearing cache until AFTER the response is sent to the browser.
        // This prevents "Network Error" caused by `php artisan serve` restarting the server immediately.
        app()->terminating(function () use ($envPath, $envContent) {
            File::put($envPath, $envContent);

            try {
                Artisan::call('config:clear');
            } catch (\Exception $e) {
                // Ignore cache clear errors
            }
        });

        return response()->json([
            'message' => 'Configuration email mise à jour avec succès. Le système utilisera désormais ces identifiants pour envoyer les emails.'
        ]);
    }
}
