<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The CSP uses a nonce, so the browser blocks inline event handlers and any
 * inline script without it. Hostinger's temporary domain hid this.
 */
class ViewsRespectCspTest extends TestCase
{
    public function test_views_have_no_inline_handlers_or_unsigned_scripts(): void
    {
        $offenders = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            // Developer previews and PDF templates are not served to users' browsers.
            if (preg_match('#(ui-preview|reports[\\\\/].*-pdf)#', $file->getRelativePathname())) {
                continue;
            }

            $source = preg_replace('/\{\{--.*?--\}\}/s', '', $file->getContents());

            if (preg_match('/\son(click|change|input|load|error|submit|keyup|keydown)\s*=/i', $source)
                || preg_match('/<script(?![^>]*(nonce|src=))[^>]*>/i', $source)) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offenders);
    }
}
