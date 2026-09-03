<x-mail-layout>
    <p>Bonjour {{ $client->nom }},</p>
    <p>Votre compte MyFlowPay a bien été créé. Confirmez votre adresse email pour l'activer&nbsp;:</p>
    <p style="margin:24px 0;">
        <a href="{{ $verificationUrl }}" style="background:#111827;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none;">
            Vérifier mon adresse email
        </a>
    </p>
    <p style="font-size:12px;color:#6b7280;">Ce lien expire dans 24 heures.</p>
</x-mail-layout>
