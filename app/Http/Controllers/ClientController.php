<?php

namespace App\Http\Controllers;

use App\Http\Requests\Client\UpdateProfileRequest;
use App\Http\Resources\ClientResource;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Merchants may only ever read or change their own profile.
 */
class ClientController extends Controller
{
    public function update(UpdateProfileRequest $request): ClientResource
    {
        $client = $request->user();
        $client->update($request->validated());

        return ClientResource::make($client->fresh());
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $client = $request->user();
        $disk = Uploads::publicDisk();

        Uploads::deleteIfExists($disk, $client->getRawOriginal('avatar_url'));

        $client->update([
            'avatar_url' => $request->file('avatar')->store('avatars', $disk),
        ]);

        return response()->json([
            'message' => 'Photo de profil mise à jour.',
            'avatar_url' => $client->fresh()->avatar_url,
        ]);
    }

    public function regenerateApiKey(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Clé API régénérée.',
            'cle_api' => $request->user()->regenerateApiKey(),
        ]);
    }
}
