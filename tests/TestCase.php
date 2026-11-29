<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        \Illuminate\Testing\TestResponse::macro('assertDontSeeOutsideDiscover', function (string $text) {
            $html = (string) preg_replace('#<section[^>]*discover-heading.*?</section>#s', '', $this->getContent());
            \PHPUnit\Framework\Assert::assertStringNotContainsString($text, $html);

            return $this;
        });
    }

    //
}
