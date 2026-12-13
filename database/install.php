<?php
/**
 * Installation Phone Store (CLI uniquement).
 *
 * Usage : php database/install.php [--demo] [--reset] [--force] [--user=NOM] [--password-stdin]
 *   --demo            charge les produits fictifs et écrit les identifiants dans storage/admin-identifiants-demo.txt
 *   --reset           SQLite : supprime le fichier ; MySQL : supprime les tables (confirmation « oui » sauf --force)
 *   --force           pas de confirmation
 *   --user=NOM        nom du compte admin (défaut : gerante)
 *   --password-stdin  lit le mot de passe sur l'entrée standard (sinon : mot de passe aléatoire affiché une fois)
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';
require_once __DIR__ . '/seed.php';

use App\Core\Config;
use App\Core\Db;

/** Affiche une erreur en français et quitte avec un code non nul. */
function install_fail(string $message, int $code = 1): never
{
    fwrite(STDERR, "ERREUR : " . $message . "\n");
    exit($code);
}

/** Génère un mot de passe aléatoire fort (alphabet sans caractères ambigus). */
function install_generate_password(int $length = 16): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $max = strlen($alphabet) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

/** Découpe un fichier SQL en instructions (« ; » en fin de ligne, commentaires ignorés). */
function install_split_sql(string $sql): array
{
    $statements = [];
    $current = '';
    foreach (preg_split('/\R/', $sql) ?: [] as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $current .= $line . "\n";
        if (str_ends_with($trimmed, ';')) {
            $statements[] = trim($current);
            $current = '';
        }
    }
    if (trim($current) !== '') {
        $statements[] = trim($current);
    }
    return $statements;
}

// --- Options -----------------------------------------------------------------
$opts = ['demo' => false, 'reset' => false, 'force' => false, 'stdin' => false, 'user' => 'gerante'];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--demo') {
        $opts['demo'] = true;
    } elseif ($arg === '--reset') {
        $opts['reset'] = true;
    } elseif ($arg === '--force') {
        $opts['force'] = true;
    } elseif ($arg === '--password-stdin') {
        $opts['stdin'] = true;
    } elseif (str_starts_with($arg, '--user=')) {
        $opts['user'] = mb_strtolower(trim(substr($arg, 7)));
    } else {
        install_fail("Option inconnue : $arg\nOptions : --demo --reset --force --user=NOM --password-stdin");
    }
}
if ($opts['user'] === '' || strlen($opts['user']) > 60) {
    install_fail("Le nom d'utilisateur doit faire entre 1 et 60 caractères.");
}
if (!preg_match('/^[a-z0-9._-]+$/', $opts['user'])) {
    install_fail("Le nom d'utilisateur ne peut contenir que des lettres minuscules, chiffres, « . », « _ » et « - ».");
}

// --- Mot de passe ------------------------------------------------------------
$generated = false;
if ($opts['stdin']) {
    $line = fgets(STDIN);
    $password = $line === false ? '' : rtrim($line, "\r\n");
} else {
    $password = install_generate_password(16);
    $generated = true;
}
if (strlen($password) < 10) {
    install_fail('Le mot de passe doit faire au moins 10 caractères.');
}

// --- Dossiers ----------------------------------------------------------------
foreach ([STORAGE_PATH, STORAGE_PATH . '/logs', STORAGE_PATH . '/sessions', UPLOAD_PATH] as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        install_fail("Impossible de créer le dossier : $dir");
    }
}

$driver = (string) Config::get('db.driver', 'sqlite');
if (!in_array($driver, ['sqlite', 'mysql'], true)) {
    install_fail("Driver de base inconnu : $driver");
}

// --- Réinitialisation (avant ouverture de la connexion pour SQLite) ----------
$confirm = static function (string $question) use ($opts): void {
    if ($opts['force']) {
        return;
    }
    echo $question . " Tape « oui » pour confirmer : ";
    $answer = fgets(STDIN);
    if ($answer === false || mb_strtolower(trim($answer)) !== 'oui') {
        install_fail('Opération annulée.', 2);
    }
};

try {
    if ($opts['reset'] && $driver === 'sqlite') {
        $path = (string) Config::get('db.sqlite_path', STORAGE_PATH . '/database.sqlite');
        if (is_file($path)) {
            $confirm("Le fichier $path va être supprimé.");
            foreach ([$path, $path . '-wal', $path . '-shm'] as $f) {
                if (is_file($f) && !unlink($f)) {
                    install_fail("Impossible de supprimer : $f");
                }
            }
            echo "Base SQLite supprimée.\n";
        }
    }

    $pdo = Db::pdo();

    if ($opts['reset'] && $driver === 'mysql') {
        $confirm('Toutes les tables Phone Store vont être supprimées.');
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['rate_limits', 'login_attempts', 'admin_users', 'settings', 'order_items', 'orders', 'product_images', 'products'] as $table) {
            $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        echo "Tables supprimées.\n";
    }

    // --- Schéma --------------------------------------------------------------
    $schemaFile = __DIR__ . '/schema.' . $driver . '.sql';
    $sql = is_file($schemaFile) ? file_get_contents($schemaFile) : false;
    if ($sql === false) {
        install_fail("Schéma introuvable : $schemaFile");
    }
    $statements = install_split_sql($sql);
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
    echo "Schéma créé (" . count($statements) . " instructions, base $driver).\n";

    // --- Compte admin --------------------------------------------------------
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $now = date('Y-m-d H:i:s');
    $pdo->beginTransaction();
    $del = $pdo->prepare('DELETE FROM admin_users WHERE username = :u');
    $del->execute([':u' => $opts['user']]);
    $ins = $pdo->prepare('INSERT INTO admin_users (username, password_hash, created_at) VALUES (:u, :h, :c)');
    $ins->execute([':u' => $opts['user'], ':h' => $hash, ':c' => $now]);
    $pdo->commit();
    echo "Compte admin « {$opts['user']} » créé.\n";

    // --- Démo ----------------------------------------------------------------
    if ($opts['demo']) {
        $count = seed_demo_products($pdo);
        echo "$count produits fictifs de démonstration ajoutés.\n";
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    install_fail('Échec de l\'installation : ' . $e->getMessage());
}

// --- Identifiants ------------------------------------------------------------
if ($opts['demo']) {
    $file = STORAGE_PATH . '/admin-identifiants-demo.txt';
    $content = "ATTENTION : fichier local de démo, à supprimer en production.\n"
        . "Identifiant : {$opts['user']}\n"
        . "Mot de passe : $password\n"
        . "Connexion : /admin\n";
    if (file_put_contents($file, $content) === false) {
        install_fail("Impossible d'écrire $file");
    }
    @chmod($file, 0600);
    echo "Identifiants écrits dans storage/admin-identifiants-demo.txt (fichier local de démo, à supprimer en production).\n";
} elseif ($generated) {
    echo "\nIdentifiant   : {$opts['user']}\n";
    echo "Mot de passe  : $password\n";
    echo "Note-le maintenant : il ne sera plus affiché.\n";
} else {
    echo "Identifiant : {$opts['user']} (mot de passe lu sur l'entrée standard).\n";
}

echo "Installation terminée.\n";
exit(0);
