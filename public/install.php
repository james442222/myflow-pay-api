<?php
/**
 * MyFlowPay - Web Installer & Requirement Checker
 * Optimized for Windows/Production deployment.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$projectName = "MyFlowPay";
$requiredPhpVersion = "8.2.0";

// Detect PHP CLI version early for step 1 check
$phpCmd = isset($_POST['PHP_CMD']) ? $_POST['PHP_CMD'] : 'php';
if (isset($_GET['php_cmd'])) $phpCmd = $_GET['php_cmd'];

$cliVersion = shell_exec("$phpCmd -v");
$isOldCli = (strpos($cliVersion, '7.4') !== false || strpos($cliVersion, '8.0') !== false || !$cliVersion);

if ($isOldCli && !isset($_POST['PHP_CMD']) && !isset($_GET['php_cmd'])) {
    $altPaths = [
        'php8.2', 'php82', 'php8.3', 'php83',
        '/usr/local/bin/php8.2', '/usr/local/bin/php82',
        '/usr/bin/php8.2', '/usr/bin/php82',
        '/opt/alt/php82/usr/bin/php', '/opt/alt/php83/usr/bin/php'
    ];
    foreach($altPaths as $alt) {
        $altCheck = shell_exec("$alt -v");
        if ($altCheck && (strpos($altCheck, 'PHP 8.2') !== false || strpos($altCheck, 'PHP 8.3') !== false)) {
            $phpCmd = $alt;
            $cliVersion = $altCheck;
            $isOldCli = false;
            break;
        }
    }
}
$requiredExtensions = [
    'openssl',
    'pdo',
    'mbstring',
    'tokenizer',
    'xml',
    'ctype',
    'json',
    'bcmath',
    'fileinfo',
    'curl'
];

$writablePaths = [
    '../storage',
    '../storage/framework',
    '../storage/logs',
    '../bootstrap/cache',
];

// Check Requirements
$results = [];
$allPassed = true;

// 1. PHP Version
$phpVersionPassed = version_compare(PHP_VERSION, $requiredPhpVersion, '>=');
$results['php'] = [
    'name' => "Version PHP (Min $requiredPhpVersion)",
    'current' => PHP_VERSION,
    'passed' => $phpVersionPassed
];
if (!$phpVersionPassed) $allPassed = false;

// 2. Extensions
foreach ($requiredExtensions as $ext) {
    $passed = extension_loaded($ext);
    $results['ext_' . $ext] = [
        'name' => "Extension : " . ucfirst($ext),
        'current' => $passed ? 'Installée' : 'Manquante',
        'passed' => $passed
    ];
    if (!$passed) $allPassed = false;
}

$results['php_cli'] = [
    'name' => "Version PHP (CLI)",
    'current' => $cliVersion ? trim(explode("\n", $cliVersion)[0]) : 'Inconnue (Précisez à l\'étape 2)',
    'passed' => !$isOldCli
];
// Note: We don't set $allPassed = false for CLI alone, 
// because we want to allow the user to provide the path in Step 2.

// 4. Shell Availability
$shellEnabled = function_exists('shell_exec') && !in_array('shell_exec', array_map('trim', explode(',', ini_get('disable_functions'))));
$results['shell'] = [
    'name' => "Execution de Commandes (shell_exec)",
    'current' => $shellEnabled ? 'Activé' : 'Désactivé (Requis pour Artisan)',
    'passed' => $shellEnabled
];
if (!$shellEnabled) $allPassed = false;

// Permissions check
foreach ($writablePaths as $path) {
    if (file_exists($path)) {
        $passed = is_writable($path);
        $results['perm_' . $path] = [
            'name' => "Permissions : " . $path,
            'current' => $passed ? 'OK' : 'Lecture seule',
            'passed' => $passed
        ];
        if (!$passed) $allPassed = false;
    } else {
        $results['perm_' . $path] = [
            'name' => "Dossier : " . $path,
            'current' => 'Introuvable',
            'passed' => false
        ];
        $allPassed = false;
    }
}

// Wizard State
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = null;
$output = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $db_host = $_POST['DB_HOST'] ?? '127.0.0.1';
    $db_port = $_POST['DB_PORT'] ?? '3306';
    $db_name = $_POST['DB_DATABASE'] ?? '';
    $db_user = $_POST['DB_USERNAME'] ?? '';
    $db_pass = $_POST['DB_PASSWORD'] ?? '';
    $app_url = $_POST['APP_URL'] ?? 'http://' . $_SERVER['HTTP_HOST'];
    $frontend_url = $_POST['FRONTEND_URL'] ?? 'http://' . $_SERVER['HTTP_HOST'];
    $phpCmd = $_POST['PHP_CMD'] ?? 'php';

    // Test connection
    try {
        $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
        $testConn = new PDO($dsn, $db_user, $db_pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        
        // Generate .env
        $envTemplate = file_get_contents('../.env.example');
        $replacements = [
            'APP_URL=' => "APP_URL=$app_url",
            'FRONTEND_URL=' => "FRONTEND_URL=$frontend_url",
            'APP_ENV=' => "APP_ENV=production",
            'APP_DEBUG=' => "APP_DEBUG=false",
            'DB_HOST=' => "DB_HOST=$db_host",
            'DB_PORT=' => "DB_PORT=$db_port",
            'DB_DATABASE=' => "DB_DATABASE=$db_name",
            'DB_USERNAME=' => "DB_USERNAME=$db_user",
            'DB_PASSWORD=' => "DB_PASSWORD=$db_pass",
        ];
        
        foreach ($replacements as $key => $val) {
            $envTemplate = preg_replace("/^$key.*$/m", $val, $envTemplate);
        }
        
        file_put_contents('../.env', $envTemplate);
        
        // Go to finish step
        header("Location: install.php?step=3&php_cmd=" . urlencode($phpCmd));
        exit;
    } catch (PDOException $e) {
        $error = "Connexion Échouée : " . $e->getMessage();
    }
}

if ($step === 3) {
    // Run Migrations & Seeding (Simulated since we're in public/)
    chdir('../');
    
    // 1. Key Generate
    $keyOutput = shell_exec("$phpCmd artisan key:generate 2>&1");
    
    // 2. Migrate
    $migrateOutput = shell_exec("$phpCmd artisan migrate --force 2>&1");
    
    // 3. Seed
    $seedOutput = shell_exec("$phpCmd artisan db:seed --force 2>&1");
    
    // 4. Storage Link
    $storageOutput = shell_exec("$phpCmd artisan storage:link 2>&1");
    
    $output = "--- RÉSUMÉ DES OPÉRATIONS (Via $phpCmd) ---\n\n";
    $output .= "[CLÉ D'APP] : " . $keyOutput . "\n";
    $output .= "[MIGRATIONS] : " . $migrateOutput . "\n";
    $output .= "[DONNÉES (SEED)] : " . $seedOutput . "\n";
    $output .= "[STOCKAGE] : " . $storageOutput . "\n";
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - <?php echo $projectName; ?></title>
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
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #F1F5F9;
            border-radius: 1rem;
            border: 1px solid transparent;
        }

        .item.passed { border-left: 4px solid var(--success); }
        .item.failed { border-left: 4px solid var(--error); background: #FEF2F2; }

        .name { font-size: 0.75rem; font-weight: 800; text-transform: uppercase; }
        .status { font-size: 0.7rem; font-weight: 900; padding: 0.25rem 0.75rem; rounded: 0.5rem; }

        .passed .status { color: var(--success); }
        .failed .status { color: var(--error); }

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

        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }

        .alert {
            padding: 1rem;
            border-radius: 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-transform: uppercase;
            line-height: 1.4;
        }

        .alert-success { background: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }
        .alert-error { background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Installation <?php echo ($step === 2) ? 'Base de Données' : (($step === 3) ? 'Finalisation' : 'Backend'); ?></h1>
        <p class="subtitle">MyFlowPay Setup Wizard - Étape <?php echo $step; ?> / 3</p>

        <?php if ($step === 1): ?>
            <?php if ($allPassed): ?>
                <div class="alert alert-success">
                    Environnement validé ! Prêt pour la configuration de la base de données.
                </div>
            <?php else: ?>
                <div class="alert alert-error">
                    Attention : Votre environnement nécessite des ajustements.
                </div>
            <?php endif; ?>

            <div class="requirement-grid">
                <?php foreach ($results as $res): ?>
                    <div class="item <?php echo $res['passed'] ? 'passed' : 'failed'; ?>">
                        <span class="name"><?php echo $res['name']; ?></span>
                        <span class="status"><?php echo $res['current']; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <button class="btn" <?php echo !$allPassed ? 'disabled' : ''; ?> onclick="window.location.href='install.php?step=2'">
                <?php echo $allPassed ? 'Continuer la Configuration' : 'Corriger les erreurs'; ?>
            </button>

        <?php elseif ($step === 2): ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" class="requirement-grid">
                <div class="item" style="display:block">
                    <label class="name" style="margin-bottom:0.5rem;display:block">Host MySQL</label>
                    <input type="text" name="DB_HOST" value="127.0.0.1" style="width:100%;padding:0.5rem;border-radius:0.5rem;border:1px solid #ddd" required>
                </div>
                <div class="item" style="display:block">
                    <label class="name" style="margin-bottom:0.5rem;display:block">Nom de la Base de données</label>
                    <input type="text" name="DB_DATABASE" placeholder="myflowpay_db" style="width:100%;padding:0.5rem;border-radius:0.5rem;border:1px solid #ddd" required>
                </div>
                <div class="item" style="display:block">
                    <label class="name" style="margin-bottom:0.5rem;display:block">Utilisateur SQL</label>
                    <input type="text" name="DB_USERNAME" placeholder="root" style="width:100%;padding:0.5rem;border-radius:0.5rem;border:1px solid #ddd" required>
                </div>
                <div class="item" style="display:block">
                    <label class="name" style="margin-bottom:0.5rem;display:block">Mot de passe SQL</label>
                    <input type="password" name="DB_PASSWORD" style="width:100%;padding:0.5rem;border-radius:0.5rem;border:1px solid #ddd">
                </div>
                <div class="item" style="display:block">
                    <label class="name" style="margin-bottom:0.5rem;display:block">URL de l'API (Production)</label>
                    <input type="text" name="APP_URL" value="<?php echo 'http://' . $_SERVER['HTTP_HOST']; ?>" style="width:100%;padding:0.5rem;border-radius:0.5rem;border:1px solid #ddd" required>
                    <p style="font-size:0.6rem; color:#64748B; margin-top:0.3rem">Ex: https://api.votre-domaine.com</p>
                </div>
                <div class="item" style="display:block">
                    <label class="name" style="margin-bottom:0.5rem;display:block">Chemin PHP CLI (Optionnel)</label>
                    <input type="text" name="PHP_CMD" value="<?php echo htmlspecialchars($phpCmd); ?>" style="width:100%;padding:0.5rem;border-radius:0.5rem;border:1px solid #ddd">
                    <p style="font-size:0.6rem; color:#64748B; margin-top:0.3rem">Ex: php8.2 ou /usr/local/bin/php8.2</p>
                </div>
                <button type="submit" class="btn" style="margin-top:1rem">Démarrer l'installation</button>
            </form>

        <?php elseif ($step === 3): ?>
            <div class="alert alert-success">Installation terminée avec succès !</div>
            
            <div class="item" style="display:block; background:#1e293b; color:#cbd5e1; font-family:monospace; font-size:0.6rem; padding:1.5rem; overflow-x:auto;">
                <p style="color:#22c55e; margin:0 0 1rem 0;">// Journal d'installation</p>
                <?php echo nl2br(htmlspecialchars($output)); ?>
            </div>

            <button class="btn" style="margin-top:2rem" onclick="window.location.href='index.php'">
                Aller au Tableau de Bord
            </button>
        <?php endif; ?>

        <p style="text-align: center; font-size: 0.6rem; margin-top: 1.5rem; color: #94A3B8; font-weight: 700; text-transform: uppercase;">
            SÉCURITÉ : SUPPRIMEZ CE FICHIER (INSTALL.PHP) APRÈS L'INSTALLATION.
        </p>
    </div>
</body>
</html>
