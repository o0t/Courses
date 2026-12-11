<?php

namespace Tests\Unit;

use App\Models\Content;
use Tests\TestCase;

class HasTranslationsTest extends TestCase
{
    private function lesson(): Content
    {
        $lesson = new Content(['title' => 'Loops', 'description' => '<p>Repeat code</p>']);
        $lesson->setTranslation('ar', 'title', 'الحلقات');

        return $lesson;
    }

    public function test_it_reads_the_text_of_the_current_language(): void
    {
        $lesson = $this->lesson();

        app()->setLocale('ar');
        $this->assertSame('الحلقات', $lesson->title);

        app()->setLocale('en');
        $this->assertSame('Loops', $lesson->title);
    }

    public function test_a_missing_translation_falls_back_to_the_original(): void
    {
        app()->setLocale('ar');

        $this->assertSame('<p>Repeat code</p>', $this->lesson()->description);
    }

    public function test_original_always_returns_the_column_value(): void
    {
        app()->setLocale('ar');

        $this->assertSame('Loops', $this->lesson()->original('title'));
    }

    public function test_the_base_language_has_no_translation(): void
    {
        $this->assertNull($this->lesson()->translation('title', 'en'));
        $this->assertSame('الحلقات', $this->lesson()->translation('title', 'ar'));
    }

    public function test_forgetting_the_last_translation_empties_the_column(): void
    {
        $lesson = $this->lesson()->forgetTranslation('ar', 'title');

        $this->assertNull($lesson->translation('title', 'ar'));
        $this->assertNull($lesson->original('translations'));
    }

    public function test_forgetting_one_field_keeps_the_others(): void
    {
        $lesson = $this->lesson()->setTranslation('ar', 'description', '<p>كرّر الكود</p>')->forgetTranslation('ar', 'title');

        $this->assertSame(['ar' => ['description' => '<p>كرّر الكود</p>']], $lesson->original('translations'));
    }

    public function test_set_translations_skips_empty_values(): void
    {
        $lesson = (new Content(['title' => 'Loops']))->setTranslations('ar', ['title' => 'الحلقات', 'description' => '', 'content' => null]);

        $this->assertSame(['ar' => ['title' => 'الحلقات']], $lesson->original('translations'));
    }

    public function test_only_listed_columns_are_translated(): void
    {
        $lesson = new Content(['type' => 'txt']);
        $lesson->setTranslation('ar', 'type', 'نص');

        app()->setLocale('ar');
        $this->assertSame('txt', $lesson->type);
        $this->assertSame(['title', 'content', 'description'], $lesson->translatableAttributes());
    }
}
