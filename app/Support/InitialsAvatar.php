<?php

declare(strict_types=1);

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * صورة بديلة بالحرف الأول، تُبنى محلياً حتى لا تُرسل أسماء المخدومين والخدام
 * لأي خدمة خارجية.
 */
class InitialsAvatar implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        return self::dataUri(Filament::getNameForDefaultAvatar($record));
    }

    public static function dataUri(?string $name): string
    {
        $initial = htmlspecialchars(mb_substr(trim((string) $name), 0, 1) ?: '?', ENT_QUOTES | ENT_XML1);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" fill="#2A9393"/>'
            . '<text x="32" y="43" font-size="30" text-anchor="middle" fill="#fff" font-family="sans-serif">' . $initial . '</text>'
            . '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
