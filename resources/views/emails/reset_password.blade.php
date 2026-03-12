<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #1e293b; margin: 0; padding: 0; background-color: #f8fafc; }
        .container { max-width: 600px; margin: 40px auto; padding: 40px; background: #ffffff; border-radius: 24px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0; }
        .logo { margin-bottom: 32px; text-align: center; }
        .logo div { width: 48px; height: 48px; background: #2563eb; border-radius: 12px; display: inline-block; }
        h1 { font-size: 24px; font-weight: 800; color: #0f172a; margin-bottom: 24px; text-align: center; letter-spacing: -0.025em; }
        p { margin-bottom: 16px; font-size: 16px; }
        .button { display: block; width: fit-content; margin: 40px auto; padding: 16px 32px; background-color: #0f172a; color: #ffffff !important; text-decoration: none; border-radius: 16px; font-weight: 700; text-transform: uppercase; font-size: 14px; letter-spacing: 0.1em; transition: all 0.2s; }
        .footer { margin-top: 48px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #f1f5f9; padding-top: 32px; }
        .warning { font-size: 12px; color: #94a3b8; margin-top: 32px; font-style: italic; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
             <div style="background: #2563eb; width: 48px; height: 48px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; color: white; font-weight: 900; font-size: 24px;">F</div>
        </div>
        <h1>Réinitialisez votre accès</h1>
        <p>Bonjour {{ $client->nom }},</p>
        <p>Vous avez demandé la réinitialisation de votre mot de passe pour votre espace partenaire MyFlowPay. Cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe sécurisé :</p>
        
        <a href="{{ env('FRONTEND_URL', 'http://localhost:3000') }}/reset-password?token={{ $token }}&email={{ urlencode($client->email) }}" class="button">Réinitialiser mon mot de passe</a>
        
        <p class="warning">Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet email en toute sécurité. Ce lien expirera dans 60 minutes.</p>
        
        <div class="footer">
            <p>&copy; {{ date('Y') }} MyFlowPay B2B Infrastructure. Tous droits réservés.</p>
            <p>Propulsé par la plateforme de paiement AES-256 MyFlow.</p>
        </div>
    </div>
</body>
</html>
