<?php

namespace Tests\Feature;

use App\Models\Articles;
use App\Models\Content;
use App\Models\Courses;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['first_name' => 'Omar', 'last_name' => 'Saleh']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function course(string $title, array $attributes = []): Courses
    {
        return Courses::factory()->create(['user_id' => $this->teacher->id, 'title' => $title, 'url' => str($title)->slug()->toString(), 'language' => null] + $attributes);
    }

    /**
     * @return list<string>
     */
    private function suggestedTitles(string $search): array
    {
        return $this->getJson(route('search.suggestions', ['q' => $search]))->assertOk()->collect()->pluck('items')->flatten(1)->pluck('title')->all();
    }

    public function test_the_results_page_groups_every_type(): void
    {
        $course = $this->course('Laravel Basics');
        Content::create(['courses_id' => $course->id, 'title' => 'Laravel routes', 'type' => 'txt']);
        Articles::create(['user_id' => $this->teacher->id, 'courses_id' => $course->id, 'name' => 'n', 'title' => 'Why Laravel', 'article' => 'x', 'token' => 'abc', 'url' => 'u', 'image' => 'articles.png']);

        $this->get(route('search', ['q' => 'laravel']))
            ->assertOk()
            ->assertSee('3 results for')
            ->assertSee('Laravel Basics')->assertSee('Laravel routes')->assertSee('Why Laravel');

        $this->get(route('search', ['q' => 'laravel', 'type' => 'articles']))->assertSee('Why Laravel')->assertDontSee('Laravel routes');
    }

    public function test_words_match_in_any_order_across_title_teacher_and_category(): void
    {
        $this->course('Laravel Basics')->attachTag('Web development');
        $this->course('Cooking');

        $this->assertSame(['Laravel Basics'], $this->suggestedTitles('omar LARAVEL'));
        $this->assertSame(['Laravel Basics'], $this->suggestedTitles('web'));
        $this->assertSame([], $this->suggestedTitles('laravel cooking'));
    }

    public function test_it_finds_arabic_titles_and_puts_names_that_start_with_the_search_first(): void
    {
        $this->course('Intro to Python', ['subscribers' => 900]);
        $this->course('Python Pro', ['subscribers' => 1])->setTranslation('ar', 'title', 'بايثون للمحترفين')->save();

        $this->assertSame(['Python Pro', 'Intro to Python'], $this->suggestedTitles('python'));
        $this->assertSame(['Python Pro'], $this->suggestedTitles('بايثون'));
    }

    public function test_drafts_and_their_lessons_stay_hidden(): void
    {
        $draft = $this->course('Secret plan', ['status' => Courses::STATUS_DRAFT]);
        Content::create(['courses_id' => $draft->id, 'title' => 'Secret lesson', 'type' => 'txt']);

        $this->assertSame([], $this->suggestedTitles('secret'));
    }

    public function test_wildcards_are_searched_as_plain_text(): void
    {
        $this->course('Laravel Basics');
        $this->course('Grow 100% faster');

        $this->assertSame(['Grow 100% faster'], $this->suggestedTitles('0%'));
        $this->assertSame([], $this->suggestedTitles('__'));
    }

    public function test_odd_input_does_not_break_the_page(): void
    {
        $this->course('Laravel Basics');

        $this->get(route('search'))->assertOk()->assertSee('Laravel Basics');
        $this->get(route('search', ['q' => 'zzzz']))->assertOk()->assertSee('No results found');
        $this->get('/search?q[]=x&type[]=y')->assertOk();
        $this->get(route('search', ['q' => '<script>alert(1)</script>']))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->assertSame([], $this->suggestedTitles('l'));
    }
}
