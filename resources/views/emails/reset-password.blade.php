<x-mail-layout>
    <p>Bonjour {{ $client->nom }},</p>
    <p>Vous avez demandé la réinitialisation de votre mot de passe MyFlowPay.</p>
    <p style="margin:24px 0;">
        <a href="{{ $resetUrl }}" style="background:#111827;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none;">
            Choisir un nouveau mot de passe
        </a>
    </p>
    <p style="font-size:12px;color:#6b7280;">
        Ce lien expire dans {{ $ttl }} minutes. Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.
    </p>
</x-mail-layout>
