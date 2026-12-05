<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for __() in app/framework/lang.php.
 *
 * __() loads the dictionary with include_once into a function-local variable,
 * so it can only be called once per process. Each test therefore runs in its
 * own process and calls __() exactly once.
 */
final class LangTest extends TestCase
{
    public function testDefaultLanguageIsEnglishOnCli(): void
    {
        $this->assertSame('en', $GLOBALS['lang']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTranslatesToEnglish(): void
    {
        $GLOBALS['lang'] = 'en';

        $this->assertSame(
            'You must be logged in to view this page.',
            __('You must be logged in to view this page')
        );
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTranslatesToJapanese(): void
    {
        $GLOBALS['lang'] = 'ja';

        $this->assertSame('こんにちは！', __('hello!'));
    }
}
