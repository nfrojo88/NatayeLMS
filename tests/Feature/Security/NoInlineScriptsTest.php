<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The Content-Security-Policy refuses inline JavaScript (Decision #78), so
 * a view with an inline handler or script would silently stop working.
 */
class NoInlineScriptsTest extends TestCase
{
    public function test_policy_refuses_inline_scripts(): void
    {
        $this->assertMatchesRegularExpression("/script-src 'self';/", SecurityHeaders::CONTENT_SECURITY_POLICY);
    }

    public function test_views_have_no_inline_scripts_or_event_handlers(): void
    {
        $found = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            // PDFs are rendered on the server, not in a browser.
            if (str_starts_with($file->getRelativePathname(), 'pdf/')) {
                continue;
            }

            foreach (explode("\n", $file->getContents()) as $number => $line) {
                if (preg_match('/\son[a-z]+\s*=\s*["\']/i', $line) || preg_match('/<script(?![^>]*\bsrc=)/i', $line)) {
                    $found[] = $file->getRelativePathname().':'.($number + 1);
                }
            }
        }

        $this->assertSame([], $found, 'Use a data attribute and resources/js/app.js instead');
    }
}
