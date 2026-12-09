<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class CaptchaController extends Controller
{
    /**
     * Membuat gambar captcha 3 karakter (PNG).
     * Kode disimpan di session dengan key "captcha_code".
     */
    public function image(): Response
    {
        // Tanpa karakter yang mirip (0/O, 1/I/L)
        $chars = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $code  = '';

        for ($i = 0; $i < 3; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }

        session(['captcha_code' => $code]);

        $w = 200;
        $h = 60;

        $img = imagecreatetruecolor($w, $h);
        imageantialias($img, true);

        // Background
        $bg = imagecolorallocate($img, 248, 250, 252);
        imagefilledrectangle($img, 0, 0, $w, $h, $bg);

        // Titik-titik gangguan
        for ($i = 0; $i < 180; $i++) {
            $c = imagecolorallocate(
                $img,
                random_int(150, 220),
                random_int(150, 220),
                random_int(150, 220)
            );
            imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $c);
        }

        // Garis gangguan di belakang huruf
        for ($i = 0; $i < 4; $i++) {
            $c = imagecolorallocate(
                $img,
                random_int(140, 210),
                random_int(140, 210),
                random_int(190, 240)
            );
            imageline(
                $img,
                random_int(0, 40),
                random_int(5, 55),
                random_int(160, 200),
                random_int(5, 55),
                $c
            );
        }

        // Warna huruf (gelap)
        $palette = [
            [15, 118, 110],
            [109, 40, 217],
            [30, 58, 138],
            [190, 18, 60],
            [180, 83, 9],
            [4, 120, 87],
        ];

        $font = $this->findFont();

        foreach (str_split($code) as $i => $char) {
            [$r, $g, $b] = $palette[array_rand($palette)];
            $color = imagecolorallocate($img, $r, $g, $b);
            $x = 28 + ($i * 52) + random_int(-4, 4);

            if ($font && function_exists('imagettftext')) {
                imagettftext(
                    $img,
                    random_int(28, 34),
                    random_int(-22, 22),
                    $x,
                    random_int(40, 48),
                    $color,
                    $font,
                    $char
                );
            } else {
                // Fallback tanpa font TTF / FreeType: font bawaan GD, diperbesar
                $this->bigChar($img, $char, $x, 14, $color);
            }
        }

        // Garis gangguan di depan huruf
        for ($i = 0; $i < 3; $i++) {
            $c = imagecolorallocate(
                $img,
                random_int(60, 160),
                random_int(60, 160),
                random_int(120, 220)
            );
            imagesetthickness($img, 1);
            imageline(
                $img,
                random_int(0, 60),
                random_int(5, 55),
                random_int(140, 200),
                random_int(5, 55),
                $c
            );
        }

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return response($png, 200, [
            'Content-Type'  => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'        => 'no-cache',
        ]);
    }

    /**
     * Cari font TTF yang tersedia (Windows / Linux),
     * atau font yang kamu taruh sendiri di storage/app/fonts/captcha.ttf
     */
    private function findFont(): ?string
    {
        $candidates = [
            storage_path('app/fonts/captcha.ttf'),
            'C:\\Windows\\Fonts\\arialbd.ttf',
            'C:\\Windows\\Fonts\\arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Menggambar 1 karakter dengan font bawaan GD lalu diperbesar.
     */
    private function bigChar(\GdImage $img, string $char, int $x, int $y, int $color): void
    {
        $tmp = imagecreatetruecolor(10, 16);
        imagesavealpha($tmp, true);
        imagefill($tmp, 0, 0, imagecolorallocatealpha($tmp, 0, 0, 0, 127));
        imagestring($tmp, 5, 1, 0, $char, $color);
        imagecopyresampled($img, $tmp, $x - 12, $y, 0, 0, 30, 36, 10, 16);
        imagedestroy($tmp);
    }
}