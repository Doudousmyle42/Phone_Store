<?php
declare(strict_types=1);

namespace App\Services;

/** Enregistre les photos produit : contrôles stricts, réduction à 1200 px et conversion WebP si GD le permet. */
final class ImageUploader
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_SIDE = 1200;
    private const MAX_PIXELS = 40_000_000;
    private const MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private string $dir = UPLOAD_PATH,
        private bool $checkUploaded = true,
    ) {
    }

    /**
     * @param array $file Entrée de $_FILES (un seul fichier)
     * @return string Nom de fichier final (sans dossier)
     * @throws UploadException
     */
    public function store(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new UploadException($this->messageForError($error));
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || ($this->checkUploaded && !is_uploaded_file($tmp)) || !is_file($tmp)) {
            throw new UploadException('Le fichier envoyé est invalide.');
        }
        $size = (int) filesize($tmp);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new UploadException('La photo est trop lourde (5 Mo maximum).');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        if (!isset(self::MIMES[$mime])) {
            throw new UploadException('Format non accepté. Envoie une photo JPG, PNG ou WebP.');
        }
        $info = @getimagesize($tmp);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || ($info['mime'] ?? '') !== $mime) {
            throw new UploadException('Ce fichier n\'est pas une photo valide.');
        }

        // Garde-fou mémoire : refus avant tout décodage GD (bombe de décompression).
        if ((int) $info[0] * (int) $info[1] > self::MAX_PIXELS) {
            throw new UploadException('Image trop grande (dimensions).');
        }

        if (!is_dir($this->dir) && !@mkdir($this->dir, 0755, true) && !is_dir($this->dir)) {
            throw new UploadException('Impossible d\'enregistrer la photo sur le serveur.');
        }

        $base = bin2hex(random_bytes(12));

        if (function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
            $name = $this->convertToWebp($tmp, $base, (int) $info[0], (int) $info[1]);
            if ($name !== null) {
                return $name;
            }
        }

        // Repli : déplacement tel quel avec l'extension issue du type MIME.
        $name = $base . '.' . self::MIMES[$mime];
        $target = $this->dir . DIRECTORY_SEPARATOR . $name;
        $moved = $this->checkUploaded ? @move_uploaded_file($tmp, $target) : @copy($tmp, $target);
        if (!$moved) {
            throw new UploadException('Impossible d\'enregistrer la photo sur le serveur.');
        }
        @chmod($target, 0644);
        return $name;
    }

    /** Supprime un fichier photo (nom strictement validé, aucun chemin accepté). */
    public function delete(string $filename): void
    {
        if (!preg_match('/^[a-z0-9\-]+\.(webp|jpg|jpeg|png)$/', $filename)) {
            return;
        }
        $path = $this->dir . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /** Retourne le nom du fichier WebP créé, ou null si la conversion échoue. */
    private function convertToWebp(string $tmp, string $base, int $width, int $height): ?string
    {
        $data = @file_get_contents($tmp);
        $src = $data === false ? false : @imagecreatefromstring($data);
        if ($src === false) {
            return null;
        }

        $scale = min(1.0, self::MAX_SIDE / max($width, $height));
        $newW = max(1, (int) round($width * $scale));
        $newH = max(1, (int) round($height * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, (int) imagecolorallocatealpha($dst, 255, 255, 255, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        $name = $base . '.webp';
        $ok = @imagewebp($dst, $this->dir . DIRECTORY_SEPARATOR . $name, 82);
        unset($src, $dst);
        if (!$ok) {
            @unlink($this->dir . DIRECTORY_SEPARATOR . $name);
            return null;
        }
        @chmod($this->dir . DIRECTORY_SEPARATOR . $name, 0644);
        return $name;
    }

    private function messageForError(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La photo est trop lourde (5 Mo maximum).',
            UPLOAD_ERR_PARTIAL => 'L\'envoi de la photo a été interrompu. Réessaie.',
            UPLOAD_ERR_NO_FILE => 'Aucune photo reçue.',
            default => 'L\'envoi de la photo a échoué. Réessaie.',
        };
    }
}
