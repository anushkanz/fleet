<?php

namespace App\Modules\Files\Support;

class DetectFileType
{
    public const MAX_BYTES = 20 * 1024 * 1024;

    /** @var array<string, string> */
    public const TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/heic' => 'heic',
    ];

    public static function mimeFromContents(string $contents): ?string
    {
        if (str_starts_with($contents, '%PDF')) {
            return 'application/pdf';
        }

        if (str_starts_with($contents, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }

        if (str_starts_with($contents, "\x89PNG\r\n\x1A\n")) {
            return 'image/png';
        }

        if (strlen($contents) >= 12 && substr($contents, 4, 4) === 'ftyp') {
            $brand = substr($contents, 8, 4);
            if (in_array($brand, ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'], true)) {
                return 'image/heic';
            }
        }

        return null;
    }
}
