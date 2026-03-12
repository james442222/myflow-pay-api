<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenue sur MyFlowPay</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #F8FAFC;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .header {
            background-color: #ffffff;
            padding: 40px 40px 20px;
            text-align: center;
        }
        .logo {
            width: 48px;
            height: 48px;
            margin-bottom: 16px;
        }
        .brand-name {
            font-size: 24px;
            font-weight: 900;
            color: #0F172A;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .content {
            padding: 20px 40px 40px;
            color: #334155;
            line-height: 1.6;
            font-size: 16px;
            font-weight: 500;
        }
        h1 {
            color: #0F172A;
            font-size: 22px;
            font-weight: 800;
            margin-top: 0;
            margin-bottom: 24px;
            letter-spacing: -0.5px;
        }
        .panel {
            background-color: #f1f5f9;
            border-radius: 16px;
            padding: 24px;
            margin: 24px 0;
            border: 1px solid #e2e8f0;
        }
        .panel h3 {
            margin-top: 0;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            font-weight: 800;
        }
        .panel p {
            margin: 8px 0;
            font-size: 15px;
            color: #0F172A;
            font-weight: 600;
        }
        .button-container {
            text-align: center;
            margin: 40px 0;
        }
        .button {
            display: inline-block;
            background-color: #2563EB;
            color: #ffffff !important;
            text-decoration: none;
            padding: 16px 32px;
            border-radius: 999px;
            font-weight: 800;
            font-size: 14px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.2);
        }
        .footer {
            background-color: #F8FAFC;
            padding: 32px 40px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            font-weight: 600;
            border-top: 1px solid #e2e8f0;
        }
        .footer a {
            color: #64748b;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <!-- Ensure dynamic frontend URL or fallback -->
            <img src="{{ env('FRONTEND_URL', 'http://localhost:3000') }}/logo.svg" alt="MyFlowPay Logo" class="logo">
            <h2 class="brand-name">MyFlowPay</h2>
        </div>
        
        <div class="content">
            <h1>Bienvenue, {{ $client->nom }} !</h1>
            
            <p>Votre compte partenaire / développeur B2B a été créé avec succès. Vous êtes désormais prêt à accepter des paiements Mobile Money et par carte en toute sécurité sur le continent africain.</p>
            
            <div class="panel">
                <h3>Détails du compte sécurisé</h3>
                <p><strong>Email :</strong> {{ $client->email }}</p>
                <p><strong>Entreprise :</strong> {{ $client->entreprise ?: 'Non renseigné' }}</p>
            </div>
            
            <p>Pour activer complètement votre API Live et commencer à utiliser nos services, veuillez vérifier votre adresse e-mail en cliquant sur le bouton ci-dessous :</p>
            
            <div class="button-container">
                <a href="{{ url('/api/verify-email') }}?token={{ base64_encode($client->email) }}" class="button">Vérifier mon compte</a>
            </div>
            
            <p style="font-size: 14px; color: #64748b; margin-top: 32px;">Si vous n'avez pas créé de compte chez nous, aucune action n'est requise. Ce lien est sécurisé et ne doit pas être partagé.</p>
        </div>
        
        <div class="footer">
            <p>&copy; {{ date('Y') }} MyFlowPay Platform. L'infrastructure de paiement unifiée.</p>
            <p>Protégé par AES-256 • Support développeur 24/7</p>
        </div>
    </div>
</body>
</html>
