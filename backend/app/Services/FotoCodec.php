<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/** Decodifica a imagem original e grava somente os pixels recodificados em WebP. */
class FotoCodec
{
    private const LADO_MAXIMO = 1920;
    private const QUALIDADE_WEBP = 82;
    private const BYTES_MAXIMOS = 10 * 1024 * 1024;

    public function salvar(UploadedFile $foto, string $diretorio): string
    {
        $arquivo = $foto->getTempName();
        $dimensoes = @getimagesize($arquivo);
        if (! $foto->isValid() || ! $dimensoes || $foto->getSize() <= 0 || $foto->getSize() > self::BYTES_MAXIMOS) {
            throw new RuntimeException('Foto inválida ou maior que 10 MB.');
        }
        [$largura, $altura] = $dimensoes;
        $escala = min(1, self::LADO_MAXIMO / max($largura, $altura));
        $novaLargura = max(1, (int) round($largura * $escala));
        $novaAltura = max(1, (int) round($altura * $escala));
        $memoriaNecessaria = $largura * $altura * 5 + $novaLargura * $novaAltura * 12 + 16 * 1024 * 1024;
        $limite = ini_parse_quantity(ini_get('memory_limit'));
        if ($largura * $altura > 40000000 || ($limite > 0 && $memoriaNecessaria + memory_get_usage(true) > $limite)) {
            throw new RuntimeException('A resolução da foto é muito alta. Envie uma versão menor.');
        }

        $mime = $dimensoes['mime'];
        $orientacao = 1;
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($arquivo);
            $orientacao = (int) ($exif['Orientation'] ?? 1);
        }
        $original = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($arquivo),
            'image/png' => @imagecreatefrompng($arquivo),
            'image/webp' => @imagecreatefromwebp($arquivo),
            default => false,
        };
        if (! $original) {
            throw new RuntimeException('Não foi possível decodificar a foto.');
        }

        $imagem = imagecreatetruecolor($novaLargura, $novaAltura);
        imagealphablending($imagem, false);
        imagesavealpha($imagem, true);
        imagefill($imagem, 0, 0, imagecolorallocatealpha($imagem, 0, 0, 0, 127));
        if (! imagecopyresampled($imagem, $original, 0, 0, 0, 0, $novaLargura, $novaAltura, $largura, $altura)) {
            throw new RuntimeException('Não foi possível redimensionar a foto.');
        }
        unset($original);

        if (in_array($orientacao, [2, 5, 7], true)) imageflip($imagem, IMG_FLIP_HORIZONTAL);
        if ($orientacao === 4) imageflip($imagem, IMG_FLIP_VERTICAL);
        $rotacao = match ($orientacao) { 3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0 };
        if ($rotacao !== 0) {
            $girada = imagerotate($imagem, $rotacao, 0);
            if (! $girada) throw new RuntimeException('Não foi possível orientar a foto.');
            $imagem = $girada;
            unset($girada);
        }

        $nome = bin2hex(random_bytes(16)) . '.webp';
        $caminho = rtrim($diretorio, '/\\') . DIRECTORY_SEPARATOR . $nome;
        try {
            if (! imagewebp($imagem, $caminho, self::QUALIDADE_WEBP)
                || ! is_file($caminho) || filesize($caminho) <= 0 || filesize($caminho) > self::BYTES_MAXIMOS) {
                throw new RuntimeException('Não foi possível codificar a foto.');
            }
            return $nome;
        } catch (\Throwable $erro) {
            if (is_file($caminho)) @unlink($caminho);
            throw $erro;
        }
    }
}
