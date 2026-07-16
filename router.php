<?php
/**
 * Routeur pour le serveur intégré de PHP.
 *
 * Lancement recommandé (depuis le dossier agrimarket/) :
 *   php -S localhost:8000 router.php
 *
 * Il garantit que les fichiers statiques (CSS, JS, images) sont servis
 * avec le bon type MIME, ce qui règle le cas où le CSS ne s'applique pas.
 */

$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = __DIR__ . $uri;

// Fichier statique existant → on le sert directement avec le bon MIME.
if ($uri !== '/' && is_file($file)) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    // Les .php doivent être exécutés, pas servis en texte.
    if ($ext === 'php') {
        return false; // laisse le serveur intégré exécuter le script
    }

    $mimes = [
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'json' => 'application/json',
        'svg'  => 'image/svg+xml',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'ico'  => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
        'ttf'  => 'font/ttf',
        'map'  => 'application/json',
    ];

    if (isset($mimes[$ext])) {
        header('Content-Type: ' . $mimes[$ext]);
    }
    readfile($file);
    return true;
}

// Sinon, on laisse le routage PHP normal opérer (index.php, etc.).
return false;
