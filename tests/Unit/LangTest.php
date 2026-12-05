<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for __() in app/framework/lang.php.
 *
 * __() caches each language's dictionary in a static variable. The translation
 * tests change $GLOBALS['lang'], so each runs in its own process to keep that
 * change from leaking into other tests.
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

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testUnsupportedLanguageFallsBackToEnglish(): void
    {
        $GLOBALS['lang'] = '../../config/auth';

        $this->assertSame('hello!', __('hello!'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testReturnsKeywordMissingFromDictionary(): void
    {
        $GLOBALS['lang'] = 'ja';

        $this->assertSame('Not in the dictionary', __('Not in the dictionary'));
    }
}
