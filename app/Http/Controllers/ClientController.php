<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    public function index()
    {
        return response()->json(Client::all());
    }

    public function updateAvatar(Request $request, Client $client)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($request->hasFile('avatar')) {
            // Determine disk (prefer r2 if configured, else public)
            $disk = config('filesystems.disks.r2.key') ? 'r2' : 'public';
            
            // Delete old avatar if exists
            if ($client->avatar_url) {
                $oldPath = str_replace(config("filesystems.disks.{$disk}.url") . '/', '', $client->avatar_url);
                Storage::disk($disk)->delete($oldPath);
            }

            $path = $request->file('avatar')->store('avatars', $disk);
            $url = Storage::disk($disk)->url($path);

            $client->update(['avatar_url' => $url]);

            return response()->json([
                'message' => 'Photo de profil mise à jour',
                'avatar_url' => $url
            ]);
        }

        return response()->json(['message' => 'Aucun fichier fourni'], 400);
    }

    public function index_old()
    {
        return response()->json(Client::all());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'email' => 'required|email|unique:clients',
            'telephone' => 'required|string|max:20',
            'entreprise' => 'nullable|string|max:255',
        ]);

        $validated['cle_api'] = (string) Str::uuid();
        $validated['statut'] = true;

        $client = Client::create($validated);
        return response()->json($client, 201);
    }

    public function show(Client $client)
    {
        return response()->json($client);
    }

    public function update(Request $request, Client $client)
    {
        $validated = $request->validate([
            'nom' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:clients,email,' . $client->id,
            'telephone' => 'sometimes|string|max:20',
            'entreprise' => 'nullable|string|max:255',
            'statut' => 'sometimes|boolean',
        ]);

        $client->update($validated);
        return response()->json($client);
    }

    public function destroy(Client $client)
    {
        $client->delete();
        return response()->json(null, 204);
    }

    public function regenerateApiKey(Client $client)
    {
        $client->cle_api = (string) Str::uuid();
        $client->save();
        
        return response()->json($client);
    }
}
