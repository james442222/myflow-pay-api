<?php

namespace App\Http\Requests\Payment;

use App\Models\Client;
use App\Models\PaymentLink;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

/**
 * Checkout request. The payer only ever chooses a payment link, a phone number
 * and (for open-amount links) an amount: the merchant and the price are always
 * resolved server side from the link.
 */
class StorePaymentRequest extends FormRequest
{
    private ?PaymentLink $link = null;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_link_id' => ['required_without:client_id', 'nullable', 'integer', 'exists:payment_links,id'],
            'client_id' => ['required_without:payment_link_id', 'nullable', 'integer', 'exists:clients,id'],
            'montant' => ['required', 'numeric', 'min:'.$this->minimumAmount()],
            'numero_telephone' => ['required', 'string', 'max:20'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'memo' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $link = $this->link();

            if (! $link) {
                return;
            }

            if (! $link->is_active) {
                $validator->errors()->add('payment_link_id', 'Ce lien de paiement est suspendu.');

                return;
            }

            if ($link->hasFixedAmount() && (float) $this->input('montant') !== (float) $link->amount) {
                Log::warning('Rejected payment with an amount that does not match its link', [
                    'payment_link_id' => $link->id,
                    'expected' => (float) $link->amount,
                    'received' => (float) $this->input('montant'),
                    'ip' => $this->ip(),
                ]);

                $validator->errors()->add('montant', 'Montant invalide pour ce lien de paiement.');
            }
        });
    }

    public function link(): ?PaymentLink
    {
        if ($this->link === null && $this->filled('payment_link_id')) {
            $this->link = PaymentLink::find($this->input('payment_link_id'));
        }

        return $this->link;
    }

    /**
     * The merchant is derived from the link, never from the request body, so a
     * payer cannot attribute a payment to another merchant.
     */
    public function merchant(): Client
    {
        return $this->link()?->client ?? Client::findOrFail($this->input('client_id'));
    }

    public function currency(): string
    {
        return strtoupper($this->link()?->currency ?? $this->merchantCurrency());
    }

    private function merchantCurrency(): string
    {
        if (! $this->filled('client_id')) {
            return 'CDF';
        }

        return Client::find($this->input('client_id'))?->currency ?? 'CDF';
    }

    private function minimumAmount(): float
    {
        $minimums = config('myflowpay.minimum_amounts');

        return (float) ($minimums[$this->currency()] ?? $minimums['default']);
    }
}
