<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;

class CaptchaService
{
    private const SESSION_KEY = 'booking_captcha';

    public function generatePng(string $scope = 'booking'): string
    {
        $code = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);

        session([
            $this->sessionKey($scope) => [
                'hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(10)->timestamp,
            ],
        ]);

        return $this->renderDigitsPng($code);
    }

    public function verify(?string $input, string $scope = 'booking'): bool
    {
        if ($input === null || trim($input) === '') {
            return false;
        }

        $key = $this->sessionKey($scope);

        /** @var array{hash?: string, expires_at?: int}|null $stored */
        $stored = session($key);
        if (! is_array($stored) || empty($stored['hash'])) {
            return false;
        }

        if ((int) ($stored['expires_at'] ?? 0) < now()->timestamp) {
            session()->forget($key);

            return false;
        }

        return Hash::check(trim($input), $stored['hash']);
    }

    public function clear(string $scope = 'booking'): void
    {
        session()->forget($this->sessionKey($scope));
    }

    private function sessionKey(string $scope): string
    {
        return $scope === 'admin_login' ? 'admin_login_captcha' : self::SESSION_KEY;
    }

    private function renderDigitsPng(string $code): string
    {
        $width = 170;
        $height = 46;

        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            return '';
        }

        $bg = imagecolorallocate($image, 232, 238, 247);
        $border = imagecolorallocate($image, 18, 48, 90);
        $noiseColor = imagecolorallocate($image, 150, 170, 198);
        $dotColor = imagecolorallocate($image, 110, 135, 170);

        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, (int) $bg);

        // Background interference lines
        for ($i = 0; $i < 6; $i++) {
            imageline(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                (int) $noiseColor,
            );
        }

        // Subtle noise dots
        for ($i = 0; $i < 80; $i++) {
            imagesetpixel($image, random_int(1, $width - 2), random_int(1, $height - 2), (int) $dotColor);
        }

        $digits = str_split($code);
        $slotWidth = (int) (($width - 20) / max(1, count($digits)));

        foreach ($digits as $index => $digit) {
            $glyph = imagecreatetruecolor(16, 22);
            if ($glyph === false) {
                continue;
            }

            $gBg = imagecolorallocate($glyph, 232, 238, 247);
            $gFg = imagecolorallocate($glyph, 18, 48, random_int(75, 115));
            imagefilledrectangle($glyph, 0, 0, 15, 21, (int) $gBg);
            imagestring($glyph, 5, 3, 3, $digit, (int) $gFg);

            $angle = (float) random_int(-14, 14);
            $rotated = imagerotate($glyph, $angle, (int) $gBg);
            imagedestroy($glyph);

            if ($rotated === false) {
                continue;
            }

            $rotW = imagesx($rotated);
            $rotH = imagesy($rotated);
            $destX = 10 + ($index * $slotWidth) + random_int(-2, 3);
            $destY = random_int(4, 9);

            imagecopyresampled(
                $image,
                $rotated,
                $destX,
                $destY,
                0,
                0,
                26,
                34,
                $rotW,
                $rotH,
            );
            imagedestroy($rotated);
        }

        imagerectangle($image, 0, 0, $width - 1, $height - 1, (int) $border);

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }
}
