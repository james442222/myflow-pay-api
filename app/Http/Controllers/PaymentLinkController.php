<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Http\Requests\PaymentLink\StorePaymentLinkRequest;
use App\Http\Requests\PaymentLink\UpdatePaymentLinkRequest;
use App\Http\Resources\PaymentLinkResource;
use App\Http\Resources\PaymentResource;
use App\Models\PaymentLink;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentLinkController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $links = $request->user()->paymentLinks()
            ->withCount(['payments' => fn ($query) => $query->where('statut', PaymentStatus::Succeeded)])
            ->withSum(['payments' => fn ($query) => $query->where('statut', PaymentStatus::Succeeded)], 'montant')
            ->latest()
            ->get();

        return PaymentLinkResource::collection($links);
    }

    public function store(StorePaymentLinkRequest $request): JsonResponse
    {
        $client = $request->user();
        $slug = 'chk_'.Str::lower(Str::random(10));

        $link = $client->paymentLinks()->create([
            ...$request->safe()->except(['image', 'digital_file']),
            'currency' => $request->input('currency', $client->currency ?? 'CDF'),
            'slug' => $slug,
            'reference' => 'LNK-'.Str::upper(Str::random(8)),
            'url' => rtrim((string) config('myflowpay.frontend_url'), '/')."/l/{$slug}",
            'image_path' => $request->file('image')?->store('payment_links', Uploads::publicDisk()),
            'digital_file_path' => $request->file('digital_file')?->store('digital_products', Uploads::digitalDisk()),
        ]);

        return PaymentLinkResource::make($link)->response()->setStatusCode(201);
    }

    public function show(Request $request, PaymentLink $paymentLink): PaymentLinkResource
    {
        $this->authorize('view', $paymentLink);

        $paymentLink->loadCount(['payments' => fn ($query) => $query->where('statut', PaymentStatus::Succeeded)]);
        $paymentLink->loadSum(['payments' => fn ($query) => $query->where('statut', PaymentStatus::Succeeded)], 'montant');

        return PaymentLinkResource::make($paymentLink)->additional([
            'analytics' => [
                'by_country' => $paymentLink->visits()
                    ->select('country_code', 'country_name', DB::raw('count(*) as total'))
                    ->groupBy('country_code', 'country_name')
                    ->orderByDesc('total')
                    ->get(),
                'by_device' => $paymentLink->visits()
                    ->select('device_type', DB::raw('count(*) as total'))
                    ->groupBy('device_type')
                    ->orderByDesc('total')
                    ->get(),
            ],
        ]);
    }

    public function update(UpdatePaymentLinkRequest $request, PaymentLink $paymentLink): PaymentLinkResource
    {
        $this->authorize('update', $paymentLink);

        $attributes = $request->safe()->except(['image', 'digital_file']);

        if ($image = $request->file('image')) {
            Uploads::deleteIfExists(Uploads::publicDisk(), $paymentLink->image_path);
            $attributes['image_path'] = $image->store('payment_links', Uploads::publicDisk());
        }

        if ($file = $request->file('digital_file')) {
            Uploads::deleteIfExists(Uploads::digitalDisk(), $paymentLink->digital_file_path);
            $attributes['digital_file_path'] = $file->store('digital_products', Uploads::digitalDisk());
        }

        $paymentLink->update($attributes);

        return PaymentLinkResource::make($paymentLink->fresh());
    }

    public function destroy(PaymentLink $paymentLink): JsonResponse
    {
        $this->authorize('delete', $paymentLink);

        $paymentLink->delete();

        return response()->json(null, 204);
    }

    public function transactions(Request $request, PaymentLink $paymentLink): AnonymousResourceCollection
    {
        $this->authorize('view', $paymentLink);

        return PaymentResource::collection(
            $paymentLink->payments()
                ->where('statut', PaymentStatus::Succeeded)
                ->latest()
                ->paginate(15)
        );
    }
}
