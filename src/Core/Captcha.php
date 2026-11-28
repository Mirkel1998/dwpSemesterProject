<?php

namespace App\Core;

// Image captcha for public forms. The code lives only in the session, is
// replaced every time the image is requested, and every check consumes it so
// a solved challenge cannot be replayed.
final class Captcha
{
    private const KEY = 'captcha_code';
    // No 0/O, 1/I/L or 5/S, which are easy to confuse in a distorted image.
    private const ALPHABET = 'ABCDEFGHJKMNPQRTUVWXYZ234679';
    private const LENGTH = 5;
    private const WIDTH = 180;
    private const HEIGHT = 60;

    public function __construct(private Session $session)
    {
    }

    // Form markup: the image, a "new image" button and the answer input.
    public function field(): string
    {
        $src = e(Url::page('captcha', ['t' => bin2hex(random_bytes(4))]));

        return '<div class="captcha">'
            . '<img class="captcha-img" src="' . $src . '" width="' . self::WIDTH . '" height="' . self::HEIGHT
            . '" alt="Captcha image with ' . self::LENGTH . ' letters and numbers">'
            . '<button class="btn small" type="button" '
            . 'onclick="var i=this.parentNode.querySelector(\'img\');i.src=\'captcha.php?t=\'+Date.now();">New image</button>'
            . '</div>'
            . '<label>Type the characters from the image '
            . '<input name="captcha" autocomplete="off" autocapitalize="characters" spellcheck="false" required maxlength="'
            . self::LENGTH . '"></label>';
    }

    // True only when the answer matches the pending code; always discards it.
    public function check(string $sent): bool
    {
        $pending = $this->session->pull(self::KEY);
        $sent = strtoupper(trim($sent));

        return is_string($pending) && $sent !== '' && hash_equals($pending, $sent);
    }

    // Create a new code, remember it, and send it to the browser as a PNG.
    public function image(): never
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        $this->session->set(self::KEY, $code);

        $img = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefilledrectangle($img, 0, 0, self::WIDTH, self::HEIGHT, imagecolorallocate($img, 238, 232, 250));
        $this->noiseLines($img, 4, 150, 215);
        $this->drawCode($img, $code);
        $this->noiseLines($img, 3, 40, 120);
        for ($i = 0; $i < 250; $i++) {
            $shade = random_int(60, 200);
            imagesetpixel(
                $img,
                random_int(0, self::WIDTH - 1),
                random_int(0, self::HEIGHT - 1),
                imagecolorallocate($img, $shade, $shade, $shade + 30 > 255 ? 255 : $shade + 30)
            );
        }

        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        imagepng($img);
        exit;
    }

    // Built-in GD fonts are tiny, so each character is drawn small, scaled up,
    // rotated a little and placed at a slightly random height.
    private function drawCode(\GdImage $img, string $code): void
    {
        $font = 5;
        $cellW = 9 * 3;
        $cellH = 15 * 3;
        $step = (int) ((self::WIDTH - 20) / self::LENGTH);

        foreach (str_split($code) as $i => $char) {
            $small = imagecreatetruecolor(9, 15);
            imagealphablending($small, false);
            imagesavealpha($small, true);
            imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
            imagechar($small, $font, 0, 0, $char, imagecolorallocate($small, random_int(10, 90), random_int(10, 90), random_int(60, 140)));

            $big = imagecreatetruecolor($cellW, $cellH);
            imagealphablending($big, false);
            imagesavealpha($big, true);
            imagefill($big, 0, 0, imagecolorallocatealpha($big, 0, 0, 0, 127));
            imagecopyresized($big, $small, 0, 0, 0, 0, $cellW, $cellH, 9, 15);

            $rotated = imagerotate($big, random_int(-25, 25), imagecolorallocatealpha($big, 0, 0, 0, 127));
            imagealphablending($rotated, true);
            imagealphablending($img, true);
            imagecopy(
                $img,
                $rotated,
                10 + $i * $step + random_int(0, 4),
                random_int(0, self::HEIGHT - imagesy($rotated)),
                0,
                0,
                imagesx($rotated),
                imagesy($rotated)
            );
        }
    }

    private function noiseLines(\GdImage $img, int $count, int $min, int $max): void
    {
        for ($i = 0; $i < $count; $i++) {
            $color = imagecolorallocate($img, random_int($min, $max), random_int($min, $max), random_int($min, $max));
            imagesetthickness($img, random_int(1, 2));
            imageline(
                $img,
                random_int(0, self::WIDTH),
                random_int(0, self::HEIGHT),
                random_int(0, self::WIDTH),
                random_int(0, self::HEIGHT),
                $color
            );
        }
        imagesetthickness($img, 1);
    }
}
