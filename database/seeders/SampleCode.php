<?php

namespace Database\Seeders;

/**
 * Short, runnable code examples for the demo lessons, one per programming language.
 */
class SampleCode
{
    /** @var array<string, string> */
    private const EXAMPLES = [
        'HTML' => "<!-- A card with a heading, text and a link -->\n<article class=\"card\">\n  <h2>Learn HTML</h2>\n  <p>Structure comes first, style comes later.</p>\n  <a href=\"/courses\">Browse courses</a>\n</article>",
        'CSS' => "/* Center a card and give it some breathing room */\n.card {\n  display: flex;\n  flex-direction: column;\n  gap: 1rem;\n  max-width: 32rem;\n  margin: 2rem auto;\n  padding: 1.5rem;\n  border-radius: 12px;\n}",
        'JavaScript' => "// Keep only the finished lessons and count them\nconst lessons = [\n  { title: 'Variables', done: true },\n  { title: 'Loops', done: false },\n  { title: 'Functions', done: true },\n];\n\nconst finished = lessons.filter((lesson) => lesson.done);\nconsole.log(`\${finished.length} of \${lessons.length} done`); // 2 of 3 done",
        'PHP' => "<?php\n\n// routes/web.php: a route that returns the published courses as JSON\nuse App\\Models\\Course;\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('/api/courses', function () {\n    return Course::where('status', 'published')->latest()->get();\n});",
        'Python' => "# Average score of a list, ignoring missing values\nscores = [90, 75, None, 88]\n\nvalid = [s for s in scores if s is not None]\naverage = sum(valid) / len(valid)\nprint(f\"Average: {average:.1f}\")  # Average: 84.3",
        'Dart' => "// A Flutter widget that shows a greeting\nimport 'package:flutter/material.dart';\n\nclass Greeting extends StatelessWidget {\n  const Greeting({super.key, required this.name});\n  final String name;\n\n  @override\n  Widget build(BuildContext context) => Text('Hello, \$name!');\n}",
        'Kotlin' => "// A data class and a simple filter\ndata class Lesson(val title: String, val minutes: Int)\n\nfun main() {\n    val lessons = listOf(Lesson(\"Intro\", 5), Lesson(\"Layouts\", 18))\n    val short = lessons.filter { it.minutes < 10 }\n    println(short) // [Lesson(title=Intro, minutes=5)]\n}",
        'Swift' => "// A SwiftUI view with a counter\nimport SwiftUI\n\nstruct CounterView: View {\n    @State private var count = 0\n\n    var body: some View {\n        Button(\"Tapped \\(count) times\") { count += 1 }\n            .padding()\n    }\n}",
        'Bash' => "# Find the 5 biggest files in the current folder\nfind . -type f -printf '%s %p\\n' \\\n  | sort -rn \\\n  | head -5\n\n# Check which ports are listening\nss -tuln",
        'SQL' => "-- The 5 courses with the most students\nSELECT c.title, COUNT(s.id) AS students\nFROM courses c\nLEFT JOIN subscribers s ON s.courses_id = c.id\nGROUP BY c.id, c.title\nORDER BY students DESC\nLIMIT 5;",
        'Java' => "// A class with a constructor and a method\npublic class Lesson {\n    private final String title;\n    private final int minutes;\n\n    public Lesson(String title, int minutes) {\n        this.title = title;\n        this.minutes = minutes;\n    }\n\n    public boolean isShort() {\n        return minutes < 10;\n    }\n}",
        'YAML' => "# .github/workflows/tests.yml: run the tests on every push\nname: tests\non: [push]\njobs:\n  test:\n    runs-on: ubuntu-latest\n    steps:\n      - uses: actions/checkout@v4\n      - run: docker compose run --rm app php artisan test",
    ];

    public static function for(?string $language): string
    {
        return self::EXAMPLES[$language ?? ''] ?? self::EXAMPLES['JavaScript'];
    }

    /**
     * The example as an HTML code block, ready for a lesson body.
     */
    public static function block(?string $language): string
    {
        return '<pre><code>'.e(self::for($language)).'</code></pre>';
    }
}
