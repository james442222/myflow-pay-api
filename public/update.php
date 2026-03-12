<?php
/**
 * MyFlowPay - Remote Database Updater
 * Use this to run migrations when terminal access is not available.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// SECURITY: Change this PIN or delete the file after use!
$securityPin = "1234"; 

$projectName = "MyFlowPay Update Tool";
$phpCmd = 'php';

// PHP Binary Detection (Same as install.php)
$altPaths = [
    'php8.2', 'php82', 'php8.3', 'php83',
    '/usr/local/bin/php8.2', '/usr/local/bin/php82',
    '/usr/bin/php8.2', '/usr/bin/php82',
    '/opt/alt/php82/usr/bin/php', '/opt/alt/php83/usr/bin/php',
    'C:\php\php.exe' 
];

$cliVersion = shell_exec("$phpCmd -v");
$isOldCli = (strpos($cliVersion, '7.4') !== false || strpos($cliVersion, '8.0') !== false || !$cliVersion);

if ($isOldCli) {
    foreach($altPaths as $alt) {
        $altCheck = @shell_exec("$alt -v");
        if ($altCheck && (strpos($altCheck, 'PHP 8.2') !== false || strpos($altCheck, 'PHP 8.3') !== false)) {
            $phpCmd = $alt;
            break;
        }
    }
}

$output = "";
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pin'])) {
    if ($_POST['pin'] !== $securityPin) {
        $error = "PIN Incorrect.";
    } else {
        chdir('../');
        
        $action = $_POST['action'] ?? 'migrate';
        
        switch ($action) {
            case 'migrate':
                $output = shell_exec("$phpCmd artisan migrate --force 2>&1");
                break;
            case 'optimize':
                $output = shell_exec("$phpCmd artisan optimize:clear 2>&1");
                break;
            case 'storage':
                $output = shell_exec("$phpCmd artisan storage:link 2>&1");
                break;
            default:
                $output = "Action non reconnue.";
        }
        $step = 3;
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update - <?php echo $projectName; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0F172A;
            --accent: #3B82F6;
            --bg: #F8FAFC;
            --success: #22C55E;
            --error: #EF4444;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--primary);
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .container {
            background: white;
            padding: 3rem;
            border-radius: 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.05);
            max-width: 600px;
            width: 100%;
            border: 1px solid #E2E8F0;
        }

        h1 {
            font-weight: 900;
            font-size: 1.5rem;
            margin: 0 0 0.5rem 0;
            text-transform: uppercase;
            letter-spacing: -0.025em;
        }

        p.subtitle {
            font-size: 0.8rem;
            font-weight: 700;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 2.5rem;
        }

        .requirement-grid {
            display: grid;
            gap: 1rem;
            margin-bottom: 2.5rem;
        }

        .item {
            display: flex;
            flex-direction: column;
            padding: 1rem;
            background: #F1F5F9;
            border-radius: 1rem;
            border: 1px solid transparent;
        }

        .item label {
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }

        .item input, .item select {
            padding: 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #CBD5E1;
            font-weight: 600;
        }

        .btn {
            width: 100%;
            padding: 1.25rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 1.25rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }

        .alert {
            padding: 1rem;
            border-radius: 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-transform: uppercase;
            line-height: 1.4;
        }

        .alert-error { background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }
        .alert-success { background: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }

        pre {
            background:#1e293b; 
            color:#cbd5e1; 
            font-family:monospace; 
            font-size:0.7rem; 
            padding:1.5rem; 
            border-radius: 1rem;
            overflow-x:auto; 
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Mise à jour Système</h1>
        <p class="subtitle">Artisan Remote Bridge</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <form method="POST" class="requirement-grid">
                <div class="item">
                    <label>Action Artisan</label>
                    <select name="action">
                        <option value="migrate">Exécuter les Migrations (migrate --force)</option>
                        <option value="optimize">Vider le Cache (optimize:clear)</option>
                        <option value="storage">Lien Symbolique (storage:link)</option>
                    </select>
                </div>
                <div class="item">
                    <label>PIN de Sécurité</label>
                    <input type="password" name="pin" placeholder="Entrez le PIN" required>
                </div>
                <button type="submit" class="btn">Lancer l'opération</button>
            </form>
            <p style="font-size: 0.6rem; color: #94A3B8; text-align: center;">Binaire PHP détecté : <strong><?php echo $phpCmd; ?></strong></p>
        <?php else: ?>
            <div class="alert alert-success">Opération terminée !</div>
            <pre><?php echo htmlspecialchars($output ?: "Aucune sortie console."); ?></pre>
            <button class="btn" style="margin-top: 2rem;" onclick="window.location.href='update.php'">Retour</button>
        <?php endif; ?>

        <p style="text-align: center; font-size: 0.6rem; margin-top: 1.5rem; color: #EF4444; font-weight: 700; text-transform: uppercase;">
            SÉCURITÉ : SUPPRIMEZ CE FICHIER APRÈS UTILISATION.
        </p>
    </div>
</body>
</html>
