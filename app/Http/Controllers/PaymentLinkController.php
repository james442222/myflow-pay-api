<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class PaymentLinkController extends Controller
{
    private function getDisk($type = 'public')
    {
        if (config('filesystems.disks.r2.key')) {
            return 'r2';
        }
        return $type === 'digital' ? 'local' : 'public';
    }

    public function index(Request $request)
    {
        $clientId = $request->query('client_id');
        $query = PaymentLink::withCount(['payments' => function ($query) {
                $query->where('statut', 'succes');
            }])
            ->withSum(['payments' => function ($query) {
                $query->where('statut', 'succes');
            }], 'montant');

        if ($clientId) {
            $query->where('client_id', $clientId);
        }

        $links = $query->orderByDesc('created_at')->get();

        return response()->json($links);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:3',
            'product_type' => 'required|string',
            'reference' => 'nullable|string',
            'support_contact' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'digital_file' => 'nullable|file|max:10240', // 10MB max
        ]);

        $client = \App\Models\Client::find($validated['client_id']);
        $validated['currency'] = $validated['currency'] ?? ($client->currency ?? 'CDF');

        $randomString = Str::random(8);
        $slug = "chk_{$randomString}";
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:3000');
        $validated['url'] = "{$frontendUrl}/l/{$slug}";
        $validated['slug'] = $slug;
        
        if (empty($validated['reference'])) {
            $validated['reference'] = "LNK-".strtoupper($randomString);
        }

        if ($request->hasFile('image')) {
            $disk = $this->getDisk('public');
            $path = $request->file('image')->store('payment_links', $disk);
            $validated['image_path'] = $path;
        }

        if ($request->hasFile('digital_file')) {
            $disk = $this->getDisk('digital');
            $path = $request->file('digital_file')->store('digital_products', $disk);
            $validated['digital_file_path'] = $path;
        }

        $link = PaymentLink::create($validated);

        return response()->json($link, 201);
    }

    public function show($id)
    {
        $link = PaymentLink::with('client:id,nom,entreprise')
            ->withCount(['payments' => function ($query) {
                $query->where('statut', 'succes');
            }])
            ->withSum(['payments' => function ($query) {
                $query->where('statut', 'succes');
            }], 'montant')
            ->findOrFail($id);

        $link->visits_by_country = \App\Models\PaymentLinkVisit::where('payment_link_id', $id)
            ->select('country_code', 'country_name', DB::raw('count(*) as total'))
            ->groupBy('country_code', 'country_name')
            ->orderByDesc('total')
            ->get();

        $link->visits_by_device = \App\Models\PaymentLinkVisit::where('payment_link_id', $id)
            ->select('device_type', DB::raw('count(*) as total'))
            ->groupBy('device_type')
            ->orderByDesc('total')
            ->get();
        
        // Simulating a click view when the link is fetched publicly
        if (request()->has('view')) {
            $link->increment('clicks');
        }

        return response()->json($link);
    }

    public function update(Request $request, $id)
    {
        $link = PaymentLink::findOrFail($id);
        
        $validated = $request->validate([
            'title' => 'string|max:255',
            'description' => 'nullable|string',
            'amount' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:3',
            'product_type' => 'string',
            'support_contact' => 'nullable|string',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'digital_file' => 'nullable|file|max:10240',
        ]);

        if ($request->hasFile('image')) {
            $disk = $this->getDisk('public');
            // Delete old image if exists
            if ($link->image_path) {
                Storage::disk($disk)->delete($link->image_path);
            }
            $path = $request->file('image')->store('payment_links', $disk);
            $validated['image_path'] = $path;
        }

        if ($request->hasFile('digital_file')) {
            $disk = $this->getDisk('digital');
            // Delete old file if exists
            if ($link->digital_file_path) {
                Storage::disk($disk)->delete($link->digital_file_path);
            }
            $path = $request->file('digital_file')->store('digital_products', $disk);
            $validated['digital_file_path'] = $path;
        }

        $link->update($validated);
        return response()->json($link);
    }

    public function download(Request $request, $slug)
    {
        $paymentId = $request->query('payment_id');
        $link = PaymentLink::where('slug', $slug)->firstOrFail();
        
        if (!$link->digital_file_path) {
            return response()->json(['message' => 'Ce lien ne contient pas de fichier numérique.'], 404);
        }

        // Verify payment
        $payment = \App\Models\Payment::where('id', $paymentId)
            ->where('payment_link_id', $link->id)
            ->where('statut', 'succes')
            ->first();

        if (!$payment) {
            return response()->json(['message' => 'Paiement non vérifié.'], 403);
        }

        return Storage::disk($this->getDisk('digital'))->download($link->digital_file_path);
    }

    public function destroy($id)
    {
        PaymentLink::destroy($id);
        return response()->json(null, 204);
    }

    public function transactions($id)
    {
        $link = PaymentLink::findOrFail($id);
        $transactions = \App\Models\Payment::where('payment_link_id', $link->id)
            ->where('statut', 'succes')
            ->orderByDesc('created_at')
            ->paginate(10);
            
        return response()->json($transactions);
    }

    public function resolve($slug)
    {
        // Search by exact slug
        $link = PaymentLink::where('slug', $slug)
            ->orWhere('url', 'LIKE', '%/l/' . $slug)
            ->firstOrFail();
        
        if (!$link->is_active) {
            return response()->json(['message' => 'Ce lien de paiement est actuellement suspendu.'], 403);
        }

        $link->increment('clicks');

        // Capture Visit Data
        try {
            $ip = request()->ip();
            $ua = request()->header('User-Agent');
            
            // Detect Device
            $deviceType = 'Desktop';
            if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $ua)) {
                $deviceType = 'Tablet';
            } else if (preg_match('/(Mobile|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini)/i', $ua)) {
                $deviceType = 'Mobile';
            }

            // Detect Country (Using ip-api.com free API)
            $countryCode = 'XX';
            $countryName = 'Inconnu';

            try {
                // Get real IP even if behind proxy
                $ip = request()->getClientIp();
                $checkIp = $ip;

                // For local development (127.0.0.1 or ::1), use a test IP for demonstration
                // 197.242.128.0 is a DRC address (Orange RDC)
                if ($ip === '127.0.0.1' || $ip === '::1' || $ip === 'localhost') {
                    $checkIp = '197.242.128.1'; 
                }

                $geoResponse = Http::timeout(4)->get("http://ip-api.com/json/{$checkIp}?fields=status,message,country,countryCode")->json();
                
                if ($geoResponse && isset($geoResponse['status']) && $geoResponse['status'] === 'success') {
                    $countryCode = $geoResponse['countryCode'] ?? 'XX';
                    $countryName = $geoResponse['country'] ?? 'Inconnu';
                }
            } catch (\Exception $e) {
                Log::warning("Geolocation lookup failed: " . $e->getMessage());
            }

            \App\Models\PaymentLinkVisit::create([
                'payment_link_id' => $link->id,
                'ip_address' => $ip,
                'country_code' => $countryCode,
                'country_name' => $countryName,
                'device_type' => $deviceType,
                'browser' => 'Unknown', // Could be refined
                'os' => 'Unknown'
            ]);
        } catch (\Exception $e) {
            Log::error("Error tracking visit: " . $e->getMessage());
        }

        // Can also load the client name and avatar if needed for display
        $link->load('client:id,nom,entreprise,avatar_url');

        return response()->json($link);
    }
}
