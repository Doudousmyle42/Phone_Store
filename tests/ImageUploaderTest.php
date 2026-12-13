<?php
declare(strict_types=1);

use App\Services\ImageUploader;
use App\Services\UploadException;

function tmp_dir(): string
{
    $d = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ps_up_' . bin2hex(random_bytes(4));
    mkdir($d, 0777, true);
    return $d;
}

function rm_dir(string $d): void
{
    foreach (glob($d . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
        is_dir($f) ? rm_dir($f) : @unlink($f);
    }
    @rmdir($d);
}

function file_entry(string $path, int $error = UPLOAD_ERR_OK): array
{
    return ['name' => basename($path), 'tmp_name' => $path, 'error' => $error, 'size' => (int) @filesize($path)];
}

function up(): void
{
    require_class(ImageUploader::class);
    if (!function_exists('imagecreatetruecolor')) {
        skip('GD absent');
    }
}

test('PNG 2000x1500 => webp ≤ 1200 px, nom aléatoire', function () {
    up();
    $src = tmp_dir();
    $dst = tmp_dir();
    $png = $src . '/photo.png';
    $im = imagecreatetruecolor(2000, 1500);
    imagepng($im, $png);
    $name = (new ImageUploader($dst, false))->store(file_entry($png));
    assert_true(preg_match('/^[a-z0-9]+\.webp$/', $name) === 1, "nom: $name");
    $info = getimagesize($dst . '/' . $name);
    assert_true($info !== false && $info[0] <= 1200 && $info[1] <= 1200, 'dimensions');
    assert_same('image/webp', $info['mime']);
    rm_dir($src);
    rm_dir($dst);
});

test('petite image conservée (non agrandie)', function () {
    up();
    $src = tmp_dir();
    $dst = tmp_dir();
    $png = $src . '/p.png';
    imagepng(imagecreatetruecolor(300, 200), $png);
    $name = (new ImageUploader($dst, false))->store(file_entry($png));
    $info = getimagesize($dst . '/' . $name);
    assert_same(300, $info[0]);
    rm_dir($src);
    rm_dir($dst);
});

test('texte renommé .png => UploadException', function () {
    up();
    $src = tmp_dir();
    $dst = tmp_dir();
    file_put_contents($src . '/faux.png', "<?php echo 'pwn'; ?>");
    assert_throws(UploadException::class, fn () => (new ImageUploader($dst, false))->store(file_entry($src . '/faux.png')));
    assert_same([], glob($dst . '/*'));
    rm_dir($src);
    rm_dir($dst);
});

test('fichier trop gros (> 5 Mo) => UploadException', function () {
    up();
    $src = tmp_dir();
    $dst = tmp_dir();
    $f = $src . '/gros.png';
    imagepng(imagecreatetruecolor(10, 10), $f);
    file_put_contents($f, str_repeat("\0", 5 * 1024 * 1024 + 10), FILE_APPEND);
    assert_throws(UploadException::class, fn () => (new ImageUploader($dst, false))->store(file_entry($f)));
    rm_dir($src);
    rm_dir($dst);
});

test('erreur d\'upload et fichier absent => UploadException', function () {
    up();
    $dst = tmp_dir();
    $u = new ImageUploader($dst, false);
    assert_throws(UploadException::class, fn () => $u->store(['error' => UPLOAD_ERR_INI_SIZE, 'tmp_name' => '']));
    assert_throws(UploadException::class, fn () => $u->store(['error' => UPLOAD_ERR_NO_FILE]));
    assert_throws(UploadException::class, fn () => $u->store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $dst . '/nexiste-pas.png']));
    rm_dir($dst);
});

test('is_uploaded_file actif refuse un fichier local', function () {
    up();
    $src = tmp_dir();
    $dst = tmp_dir();
    imagepng(imagecreatetruecolor(10, 10), $src . '/a.png');
    assert_throws(UploadException::class, fn () => (new ImageUploader($dst, true))->store(file_entry($src . '/a.png')));
    rm_dir($src);
    rm_dir($dst);
});

test('delete supprime un nom valide, refuse « ../x »', function () {
    up();
    $base = tmp_dir();
    $dst = $base . '/up';
    mkdir($dst);
    file_put_contents($base . '/x', 'garde');
    file_put_contents($base . '/x.png', 'garde');
    file_put_contents($dst . '/ok123.webp', 'a');
    $u = new ImageUploader($dst, false);
    try { $u->delete('../x'); } catch (\Throwable) {}
    try { $u->delete('../x.png'); } catch (\Throwable) {}
    assert_true(is_file($base . '/x') && is_file($base . '/x.png'), 'fichier hors dossier supprimé');
    $u->delete('ok123.webp');
    assert_true(!is_file($dst . '/ok123.webp'));
    rm_dir($base);
});

test('dimensions excessives (en-tête PNG 10000x5000) => UploadException avant GD', function () {
    up();
    $src = tmp_dir();
    $dst = tmp_dir();
    // PNG 1x1 valide dont l'en-tête IHDR est réécrit à 10000x5000 (50 M pixels) : getimagesize lit l'en-tête seul.
    $f = $src . '/enorme.png';
    imagepng(imagecreatetruecolor(1, 1), $f);
    $bin = (string) file_get_contents($f);
    $bin = substr($bin, 0, 16) . pack('N', 10000) . pack('N', 5000) . substr($bin, 24);
    file_put_contents($f, $bin);
    $e = null;
    try {
        (new ImageUploader($dst, false))->store(file_entry($f));
    } catch (UploadException $ex) {
        $e = $ex;
    }
    assert_true($e !== null, 'exception attendue');
    assert_same('Image trop grande (dimensions).', $e->getMessage());
    assert_same([], glob($dst . '/*'));
    rm_dir($src);
    rm_dir($dst);
});
