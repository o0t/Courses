<?php

namespace Tests\Unit;

use Database\Seeders\SampleCode;
use PHPUnit\Framework\TestCase;

class SampleCodeTest extends TestCase
{
    public function test_every_course_language_has_its_own_example(): void
    {
        foreach (['HTML', 'CSS', 'JavaScript', 'PHP', 'Python', 'Dart', 'Kotlin', 'Swift', 'Bash', 'YAML', 'SQL', 'Java'] as $language) {
            $this->assertNotSame('', trim(SampleCode::for($language)), "{$language} has no example.");
        }

        $this->assertNotSame(SampleCode::for('Python'), SampleCode::for('Java'));
    }

    public function test_an_unknown_language_falls_back_to_javascript(): void
    {
        $this->assertSame(SampleCode::for('JavaScript'), SampleCode::for('Cobol'));
        $this->assertSame(SampleCode::for('JavaScript'), SampleCode::for(null));
    }

    public function test_the_block_escapes_the_code(): void
    {
        $block = SampleCode::block('HTML');

        $this->assertStringStartsWith('<pre><code', $block);
        $this->assertStringContainsString('&lt;', $block);
        $this->assertStringNotContainsString('<html', strip_tags($block, '<pre><code>'));
    }
}
