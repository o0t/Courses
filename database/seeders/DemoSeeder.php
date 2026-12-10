<?php

namespace Database\Seeders;

use App\Models\AboutCourse;
use App\Models\Archive;
use App\Models\Articles;
use App\Models\Certificate;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Coupon;
use App\Models\Courses;
use App\Models\LearningPath;
use App\Models\LessonCompletion;
use App\Models\Likes;
use App\Models\Likes_comments;
use App\Models\Note;
use App\Models\Order;
use App\Models\Projects;
use App\Models\ProjectSubmission;
use App\Models\QuizAttempt;
use App\Models\Report;
use App\Models\Subscribers;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\user_activities;
use App\Services\LearningProgress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Realistic showcase data for the demo site: named teachers, real course outlines,
 * students with subscriptions, and comments, projects, articles and reports.
 */
class DemoSeeder extends Seeder
{
    /**
     * The main programming language taught in each course, used by the catalog filter.
     *
     * @var array<string, string>
     */
    private const LANGUAGES = [
        'HTML Basics' => 'HTML', 'CSS Fundamentals' => 'CSS', 'JavaScript Essentials' => 'JavaScript',
        'Laravel From Zero' => 'PHP', 'React.js Crash Course' => 'JavaScript', 'Flutter Mobile Apps' => 'Dart',
        'Android with Kotlin' => 'Kotlin', 'SwiftUI for iOS' => 'Swift', 'Ethical Hacking Basics' => 'Bash',
        'Network Security' => 'Bash', 'Python for Data Science' => 'Python', 'Machine Learning Introduction' => 'Python',
        'Linux Command Line' => 'Bash', 'Docker and CI-CD' => 'YAML', 'Python Programming' => 'Python',
        'Advanced Flutter Animations' => 'Dart', 'Vue.js 3 Essentials' => 'JavaScript',
    ];

    private static function languageOf(string $title): ?string
    {
        return self::LANGUAGES[$title] ?? ExtraCourses::languages()[$title] ?? null;
    }

    /** A 5-second sample video for every video lesson and intro. */
    private const SEED_VIDEO = 'demo-lesson-5s.mp4';

    /** A two-page sample handout for every file lesson. */
    private const SEED_PDF = 'demo-lesson-handout.pdf';

    public function run(): void
    {
        fake()->seed(2026);

        $admin = $this->user('Rayan', 'Admin', 'admin', 'admin@admin.com', 'admin', 'Platform administrator.');

        $teachers = collect([
            $this->user('Omar', 'Haddad', 'test', 'test@test.com', 'teacher', 'Full-stack developer with 10 years of experience building web apps with Laravel and Vue.'),
            $this->user('Lina', 'Saleh', 'lina', 'lina@raqeeb.test', 'teacher', 'Mobile engineer and Flutter trainer. I love turning ideas into apps.'),
            $this->user('Khalid', 'Nasser', 'khalid', 'khalid@raqeeb.test', 'teacher', 'Security analyst and CTF player. I teach how attackers think so you can defend.'),
            $this->user('Maya', 'Fares', 'maya', 'maya@raqeeb.test', 'teacher', 'Data scientist working on machine learning products in healthcare.'),
            ...array_map(fn (array $teacher) => $this->user($teacher[0], $teacher[1], $teacher[2], $teacher[3], 'teacher', $teacher[4]), ExtraCourses::TEACHERS),
        ]);

        $demoStudent = $this->user('Sara', 'Ahmed', 'student', 'student@student.com', 'student', 'Computer science student learning web development.');
        $students = User::factory(120)->create()->each(fn (User $user) => $user->assignRole('student'))->prepend($demoStudent);

        $courses = collect($this->catalog())->map(fn (array $data, int $index) => $this->course($data, $teachers[$data['teacher']], $index));

        $this->interactiveLessons($courses);
        $this->subscribe($students, $courses, $demoStudent);
        $this->completions($students, $courses, $demoStudent);
        $this->comments($courses);
        $this->studentWork($students, $courses);
        $this->payments($courses);
        $this->reports($students);
        $this->workflowExamples($teachers, $courses);
        $this->learningPaths($courses);
        $this->testimonials($students, $courses);
        $this->reviewsAndCertificates($students, $courses, $demoStudent);
        $this->demoAccountStory($students, $courses, $demoStudent);

        $admin->touch();
    }

    private function user(string $firstName, string $lastName, string $username, string $email, string $role, string $about): User
    {
        $user = User::create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'username' => $username,
            'email' => $email,
            'about' => $about,
            'password' => $email,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array{title: string, photo: string, tag: string, level: string, teacher: int, summary: string, learn: list<string>, sections: array<string, list<string>>}  $data
     */
    private function course(array $data, User $teacher, int $index): Courses
    {
        $course = Courses::create([
            'user_id' => $teacher->id,
            'title' => $data['title'],
            'url' => $data['title'],
            'photo' => 'images/Seeder/'.$data['photo'],
            'status' => 'general',
            'level' => $data['level'],
            'language' => self::languageOf($data['title']),
            'subscribers_status' => 'free',
            'introductory_video' => self::SEED_VIDEO,
            'rating' => fake()->randomFloat(1, 4.2, 5),
            'views' => fake()->numberBetween(300, 6000),
            'token' => Str::uuid()->toString(),
            'created_at' => now()->subDays(max(3, 200 - $index * 6)),
        ]);

        $course->attachTag($data['tag']);

        AboutCourse::create([
            'course_id' => $course->id,
            'course_information' => '<p>'.e($data['summary']).'</p>',
            'learn_course' => '<ul>'.collect($data['learn'])->map(fn (string $item) => '<li>'.e($item).'</li>')->implode('').'</ul>',
            'benefits_course' => '<ul><li>Short, focused lessons you can finish in one sitting</li><li>Downloadable notes and exercises</li><li>Ask questions under every lesson</li><li>Build a project you can add to your portfolio</li></ul>',
            'recommended_course' => '<p>Basic computer skills. No previous experience with '.e($data['title']).' is needed.</p>',
            'practical_projects' => $this->practicalProjects($data),
        ]);

        $videos = 0;
        $lessons = 0;
        $sectionNumber = 0;

        foreach ($data['sections'] as $sectionTitle => $lessonTitles) {
            $sectionNumber++;
            $course->content()->create(['courses_id' => $course->id, 'title' => $sectionTitle, 'is_section' => 'yes']);

            foreach ($lessonTitles as $position => $lessonTitle) {
                $type = match (true) {
                    $position === 0 => 'video',
                    $position === count($lessonTitles) - 1 && $sectionNumber === count($data['sections']) => 'file',
                    default => fake()->randomElement(['video', 'txt']),
                };

                $course->content()->create([
                    'courses_id' => $course->id,
                    'title' => $lessonTitle,
                    'type' => $type,
                    'file_name' => match ($type) {
                        'video' => self::SEED_VIDEO,
                        'file' => self::SEED_PDF,
                        default => null,
                    },
                    'extension' => match ($type) {
                        'video' => 'mp4',
                        'file' => 'pdf',
                        default => null,
                    },
                    'content' => $type === 'txt' ? $this->lessonText($lessonTitle, $data['title'], self::languageOf($data['title'])) : null,
                    'description' => '<p>In this lesson: '.e($lessonTitle).'. Take notes as you go and try the exercise at the end.</p>',
                    'views' => fake()->numberBetween(40, 900),
                ]);

                $lessons++;
                $videos += $type === 'video' ? 1 : 0;
            }
        }

        $course->update(['count_lessons' => $lessons, 'count_videos' => $videos]);

        return $course;
    }

    private function lessonText(string $lessonTitle, string $courseTitle, ?string $language = null): string
    {
        return '<h3>'.e($lessonTitle).'</h3>'
            .'<p>This lesson is part of <strong>'.e($courseTitle).'</strong>. Read it once from start to finish, then go back and try every example yourself.</p>'
            .'<h4>Key ideas</h4>'
            .'<ul><li>What the concept is and the problem it solves</li><li>When to use it, and when a simpler option is better</li><li>The mistakes beginners make most often</li></ul>'
            .'<h4>Example</h4>'
            .'<p>Read the example, run it, then change one thing at a time and predict the result before you run it again.</p>'
            .SampleCode::block($language)
            .'<blockquote>Tip: write a short summary in your notes. Explaining it in your own words is the fastest way to remember it.</blockquote>'
            .'<h4>Exercise</h4>'
            .'<p>Apply what you learned to a small example of your own and share it in the comments below.</p>';
    }

    /**
     * @param  Collection<int, User>  $students
     * @param  Collection<int, Courses>  $courses
     */
    private function subscribe(Collection $students, Collection $courses, User $demoStudent): void
    {
        foreach ($students as $student) {
            $picked = $student->is($demoStudent) ? $courses->take(4) : $courses->random(fake()->numberBetween(3, 7));

            foreach ($picked as $course) {
                Subscribers::create(['user_id' => $student->id, 'courses_id' => $course->id, 'created_at' => now()->subDays(fake()->numberBetween(0, 55))]);
                user_activities::create(['user_id' => $student->id, 'courses_id' => $course->id, 'serial' => fake()->numberBetween(1, 6)]);
            }
        }

        $courses->each(fn (Courses $course) => $course->update(['subscribers' => Subscribers::where('courses_id', $course->id)->count()]));
    }

    /**
     * Questions on every lesson, replies from the teacher and other students, and likes.
     *
     * @param  Collection<int, Courses>  $courses
     */
    private function comments(Collection $courses): void
    {
        $comments = self::COMMENT_TEXTS;
        $teacherReplies = self::TEACHER_REPLIES;
        $studentReplies = self::STUDENT_REPLIES;

        foreach ($courses as $course) {
            $subscriberIds = Subscribers::where('courses_id', $course->id)->pluck('user_id');

            if ($subscriberIds->isEmpty()) {
                continue;
            }

            Content::lessons()->where('courses_id', $course->id)->whereNotIn('type', ['quiz', 'exercise'])->orderBy('serial')->get()
                ->each(function (Content $lesson, int $position) use ($course, $subscriberIds, $comments, $teacherReplies, $studentReplies): void {
                    // Earlier lessons get more questions, like on a real course.
                    $count = fake()->numberBetween($position < 3 ? 2 : 1, $position < 3 ? 6 : 4);
                    $total = 0;

                    for ($i = 0; $i < $count; $i++) {
                        $askedAt = now()->subDays(fake()->numberBetween(1, 90))->subMinutes(fake()->numberBetween(0, 1200));
                        $question = Comments::create([
                            'user_id' => $subscriberIds->random(),
                            'content_id' => $lesson->id,
                            'comment' => '<p>'.fake()->randomElement($comments).'</p>',
                            'token' => Str::uuid()->toString(),
                            'created_at' => $askedAt,
                            'updated_at' => $askedAt,
                        ]);
                        $total++;

                        $roll = fake()->numberBetween(1, 100);
                        $replies = match (true) {
                            $roll <= 40 => [[$course->user_id, fake()->randomElement($teacherReplies)]],
                            $roll <= 60 => [[$subscriberIds->random(), fake()->randomElement($studentReplies)]],
                            $roll <= 70 => [[$course->user_id, fake()->randomElement($teacherReplies)], [$question->user_id, 'Thank you, glad it helped!']],
                            default => [],
                        };

                        foreach ($replies as $step => [$authorId, $text]) {
                            $repliedAt = $askedAt->copy()->addHours(($step + 1) * fake()->numberBetween(1, 20));
                            Comments::create([
                                'user_id' => $authorId,
                                'content_id' => $lesson->id,
                                'parent_id' => $question->id,
                                'comment' => $text,
                                'token' => Str::uuid()->toString(),
                                'created_at' => $repliedAt,
                                'updated_at' => $repliedAt,
                            ]);
                            $total++;
                        }

                        foreach ($subscriberIds->random(min(fake()->numberBetween(0, 4), $subscriberIds->count())) as $userId) {
                            Likes_comments::create(['user_id' => $userId, 'comment_id' => $question->id, 'content_id' => $lesson->id]);
                        }
                    }

                    foreach ($subscriberIds->random(min(fake()->numberBetween(2, 9), $subscriberIds->count())) as $userId) {
                        Likes::create(['user_id' => $userId, 'content_id' => $lesson->id]);
                    }

                    $lesson->update(['comments' => $total, 'likes' => Likes::where('content_id', $lesson->id)->count()]);
                });
        }
    }

    /** @var list<string> */
    public const COMMENT_TEXTS = [
        'Very clear explanation, thank you!',
        'This finally made sense to me after this lesson.',
        'Could you add more examples on this part?',
        'Great lesson. The exercise at the end was really helpful.',
        'I got an error when I tried the example, but I fixed it by re-reading the second step.',
        'Short and to the point, I like this style.',
        'Is there a way to do this without the extra library?',
        'Thanks! I used this in my graduation project.',
        'The pace is perfect for beginners.',
        'Please make a follow-up lesson on the advanced part.',
        'I watched it twice and took notes, excellent content.',
        'The real-world example helped a lot.',
        'Which editor are you using in the video?',
        'Does this work the same way on Windows and Mac?',
        'I did not understand the last step. Can you explain it again?',
        'Is this used a lot in real companies?',
        'How long did it take you to learn this?',
        'Can we get the slides for this lesson?',
        'What is the best way to practice this after the course?',
        'I tried it on my own project and it worked!',
        'Is this topic important for job interviews?',
        'The PDF summary is really useful, thank you.',
    ];

    /** @var list<string> */
    public const TEACHER_REPLIES = [
        'Good question! Check the second half of the video, I explain it with an example there.',
        'You are right — I will add another example to the lesson notes.',
        'Make sure you saved the file and refreshed the page. If it still fails, share your code here.',
        'Good question — I covered this in the next lesson, take a look.',
        'Yes, it is used a lot. Most job interviews ask about it, so practice the exercise twice.',
        'Build a small project with it this week. That is the fastest way to make it stick.',
        'It works the same on every system. Only the install step is a little different.',
    ];

    /** @var list<string> */
    public const STUDENT_REPLIES = [
        'I had the same problem. Restarting the server fixed it for me.',
        'Watch the part at the middle of the video again, it is explained there.',
        'Same question here!',
        'I use VS Code, it works well for this.',
    ];

    /**
     * @param  Collection<int, User>  $students
     * @param  Collection<int, Courses>  $courses
     */
    private function studentWork(Collection $students, Collection $courses): void
    {
        $projects = [
            ['Personal Portfolio Website', 'A responsive portfolio with a projects gallery, contact form and dark mode.', 'HTML, CSS, JavaScript'],
            ['Task Manager App', 'A to-do app with categories, due dates and drag-and-drop ordering.', 'Vue.js, Laravel API'],
            ['Online Bookstore', 'An e-commerce store with a cart, checkout and an admin dashboard.', 'Laravel, MySQL, Tailwind'],
            ['Weather Dashboard', 'Shows the forecast for any city with charts for temperature and rain.', 'React, OpenWeather API'],
            ['Expense Tracker', 'Track income and expenses with monthly reports and charts.', 'Flutter, SQLite'],
            ['Recipe Finder', 'Search recipes by the ingredients you already have at home.', 'JavaScript, REST API'],
            ['Chat Application', 'Real-time chat rooms with typing indicators and online status.', 'Node.js, Socket.io'],
            ['Network Scanner', 'A command-line tool that finds devices on a local network.', 'Python, Scapy'],
            ['Movie Recommender', 'Suggests movies based on what you rated before.', 'Python, scikit-learn'],
            ['Fitness Tracker', 'Log workouts and see your progress week by week.', 'Flutter, Firebase'],
            ['Blog Platform', 'Multi-author blog with tags, comments and search.', 'Laravel, Livewire'],
            ['Password Strength Checker', 'Rates passwords and explains how to make them stronger.', 'JavaScript'],
        ];

        foreach ($projects as $index => [$name, $description, $technologies]) {
            Projects::create([
                'courses_id' => $courses->random()->id,
                'user_id' => $students->random()->id,
                'name' => $name,
                'description' => '<p>'.e($description).'</p><p>Built while following the course. Feedback is welcome!</p>',
                'technologies' => $technologies,
                'image_out' => 'projects.png',
                'image1' => 'projects.png',
                'likes' => fake()->numberBetween(3, 120),
                'views' => fake()->numberBetween(30, 900),
                'token' => Str::random(10),
                'created_at' => now()->subDays($index * 4),
            ]);
        }

        $articles = [
            '10 CSS Tricks Every Beginner Should Know',
            'How I Built My First Laravel API',
            'Understanding JavaScript Promises in Plain English',
            'Flutter vs React Native: My Experience',
            'Why Every Developer Should Learn Git',
            'A Gentle Introduction to Machine Learning',
            'Protecting Your Web App from XSS',
            'Linux Commands I Use Every Day',
            'Docker for Absolute Beginners',
            'How to Stay Motivated While Learning to Code',
        ];

        foreach ($articles as $index => $title) {
            $author = $students->random();

            Articles::create([
                'courses_id' => $courses->random()->id,
                'user_id' => $author->id,
                'name' => $author->first_name.' '.$author->last_name,
                'title' => $title,
                'article' => '<p>'.e($title).' — in this article I share what I learned and the mistakes I made along the way.</p>'
                    .'<h3>The problem</h3><p>When I started, I could not find a simple explanation, so I wrote the one I wish I had.</p>'
                    .'<h3>What worked for me</h3><ul><li>Start with a small example</li><li>Change one thing at a time</li><li>Write down what you learn</li></ul>'
                    .'<h3>Conclusion</h3><p>Practice a little every day. Consistency beats intensity.</p>',
                'image' => 'articles.png',
                'url' => Str::slug($title),
                'likes' => fake()->numberBetween(2, 80),
                'views' => fake()->numberBetween(20, 700),
                'token' => Str::random(10),
                'created_at' => now()->subDays($index * 5 + 1),
            ]);
        }

        $demoStudent = $students->first();
        $firstLesson = Content::where('is_section', 'no')->whereIn('courses_id', Subscribers::where('user_id', $demoStudent->id)->pluck('courses_id'))->orderBy('serial')->first();

        if ($firstLesson) {
            Note::create([
                'user_id' => $demoStudent->id,
                'content_id' => $firstLesson->id,
                'note' => 'Review this lesson again before the project. Practice the example with my own data.',
                'token' => Str::random(20),
            ]);
        }
    }

    /**
     * @param  Collection<int, User>  $students
     */
    private function reports(Collection $students): void
    {
        $reports = [
            ['The video in the second lesson does not load on my phone', 'open'],
            ['Typo in the CSS Fundamentals course description', 'resolved'],
            ['Please add Arabic subtitles to the videos', 'open'],
        ];

        foreach ($reports as [$title, $status]) {
            Report::create([
                'user_id' => $students->random()->id,
                'title' => $title,
                'description' => $title.'. I tried refreshing the page and using another browser.',
                'status' => $status,
            ]);
        }
    }

    /**
     * Simulated sales: a few courses become paid, and their students get paid orders spread over six months.
     *
     * @param  Collection<int, Courses>  $courses
     */
    private function payments(Collection $courses): void
    {
        $welcome = Coupon::create(['code' => 'WELCOME20', 'percent_off' => 20]);
        Coupon::create(['code' => 'LARAVEL50', 'percent_off' => 50, 'course_id' => $courses->firstWhere('title', 'Laravel From Zero')?->id, 'max_uses' => 20]);
        Coupon::create(['code' => 'SUMMER2025', 'percent_off' => 30, 'expires_at' => now()->subMonth(), 'is_active' => false]);

        $prices = ['Laravel From Zero' => 199, 'React.js Crash Course' => 149, 'Network Security' => 249, 'Machine Learning Introduction' => 299] + ExtraCourses::prices();
        $methods = array_keys(Order::PAYMENT_METHODS);

        foreach ($prices as $title => $price) {
            $course = $courses->firstWhere('title', $title);

            if (! $course) {
                continue;
            }

            $course->update(['subscribers_status' => 'paid', 'price' => $price]);

            Subscribers::where('courses_id', $course->id)->get()->each(function (Subscribers $subscriber, int $index) use ($course, $welcome, $methods): void {
                $coupon = $index % 4 === 0 ? $welcome : null;
                $paidAt = $subscriber->created_at && $subscriber->created_at->gt(now()->subMonths(6)) ? $subscriber->created_at : now()->subDays(fake()->numberBetween(1, 180));

                Order::create(Order::quote($course, $coupon) + [
                    'number' => Order::newNumber(),
                    'user_id' => $subscriber->user_id,
                    'course_id' => $course->id,
                    'coupon_id' => $coupon?->id,
                    'payment_method' => $methods[$index % count($methods)],
                    'status' => $index === 5 ? Order::STATUS_REFUNDED : Order::STATUS_PAID,
                    'paid_at' => $paidAt,
                    'created_at' => $paidAt,
                ]);

                $coupon?->increment('used_count');
            });
        }
    }

    /**
     * Course outlines. "teacher" is the index in the teachers list.
     *
     * @return list<array{title: string, photo: string, tag: string, level: string, teacher: int, summary: string, learn: list<string>, sections: array<string, list<string>>}>
     */
    private function catalog(): array
    {
        return array_merge([
            [
                'title' => 'HTML Basics', 'photo' => 'html.png', 'tag' => 'Web development', 'level' => 'beginner', 'teacher' => 0,
                'summary' => 'Build your first web pages from scratch and understand how the web is structured.',
                'learn' => ['Write clean, semantic HTML', 'Add links, images, lists and tables', 'Build accessible forms', 'Publish a simple website'],
                'sections' => [
                    'Getting started' => ['How the web works', 'Your first HTML page', 'Headings, paragraphs and text'],
                    'Content and media' => ['Links and navigation', 'Images and video', 'Lists and tables'],
                    'Forms and semantics' => ['Building forms', 'Semantic layout elements', 'HTML cheat sheet'],
                ],
            ],
            [
                'title' => 'CSS Fundamentals', 'photo' => 'css.png', 'tag' => 'Web development', 'level' => 'beginner', 'teacher' => 0,
                'summary' => 'Style beautiful, responsive pages with modern CSS: selectors, the box model, Flexbox and Grid.',
                'learn' => ['Use selectors and the cascade', 'Master the box model', 'Build layouts with Flexbox and Grid', 'Make pages responsive'],
                'sections' => [
                    'CSS basics' => ['Adding CSS to a page', 'Selectors and specificity', 'Colors, fonts and units'],
                    'Layout' => ['The box model', 'Flexbox in practice', 'CSS Grid layouts'],
                    'Responsive design' => ['Media queries', 'Mobile-first design', 'CSS reference sheet'],
                ],
            ],
            [
                'title' => 'JavaScript Essentials', 'photo' => 'javascript-essentials.png', 'tag' => 'Web development', 'level' => 'beginner', 'teacher' => 0,
                'summary' => 'Learn the language of the web: variables, functions, the DOM and asynchronous code.',
                'learn' => ['Write variables, conditions and loops', 'Use functions and arrays', 'Change pages with the DOM', 'Fetch data from an API'],
                'sections' => [
                    'Language basics' => ['Variables and types', 'Conditions and loops', 'Functions'],
                    'Working with the page' => ['Selecting elements', 'Events', 'Building a to-do list'],
                    'Async JavaScript' => ['Promises', 'async and await', 'JavaScript summary notes'],
                ],
            ],
            [
                'title' => 'Laravel From Zero', 'photo' => 'laravel.png', 'tag' => 'Web development', 'level' => 'intermediate', 'teacher' => 0,
                'summary' => 'Build a complete web application with Laravel: routing, Blade, Eloquent, authentication and deployment.',
                'learn' => ['Structure a Laravel project', 'Work with Eloquent models and relations', 'Validate forms and protect routes', 'Deploy your app'],
                'sections' => [
                    'Foundations' => ['Installing Laravel', 'Routes and controllers', 'Blade templates'],
                    'Database' => ['Migrations', 'Eloquent models', 'Relationships'],
                    'Real app features' => ['Authentication', 'Validation', 'File uploads'],
                    'Going live' => ['Testing your app', 'Deployment checklist', 'Laravel cheat sheet'],
                ],
            ],
            [
                'title' => 'React.js Crash Course', 'photo' => 'react.png', 'tag' => 'Web development', 'level' => 'intermediate', 'teacher' => 0,
                'summary' => 'Build interactive user interfaces with React components, state and hooks.',
                'learn' => ['Think in components', 'Manage state with hooks', 'Fetch and display data', 'Build a complete mini app'],
                'sections' => [
                    'React basics' => ['Why React?', 'Components and JSX', 'Props'],
                    'State and effects' => ['useState', 'useEffect', 'Forms in React'],
                    'Project' => ['Planning the app', 'Building the app', 'React hooks reference'],
                ],
            ],
            [
                'title' => 'Flutter Mobile Apps', 'photo' => 'flutter.png', 'tag' => 'Mobile app development', 'level' => 'beginner', 'teacher' => 1,
                'summary' => 'Create beautiful Android and iOS apps from one codebase with Flutter and Dart.',
                'learn' => ['Write Dart code', 'Build layouts with widgets', 'Navigate between screens', 'Store data locally'],
                'sections' => [
                    'Dart and Flutter' => ['Setting up Flutter', 'Dart in one hour', 'Your first app'],
                    'Widgets and layout' => ['Rows, columns and stacks', 'Lists and grids', 'Navigation'],
                    'Data' => ['State management basics', 'Saving data with SQLite', 'Flutter widget catalog'],
                ],
            ],
            [
                'title' => 'Android with Kotlin', 'photo' => 'kotlin.png', 'tag' => 'Mobile app development', 'level' => 'intermediate', 'teacher' => 1,
                'summary' => 'Develop modern Android apps with Kotlin and Jetpack Compose.',
                'learn' => ['Write idiomatic Kotlin', 'Build UIs with Jetpack Compose', 'Use ViewModel and state', 'Call web APIs with Retrofit'],
                'sections' => [
                    'Kotlin' => ['Kotlin basics', 'Classes and null safety', 'Collections'],
                    'Jetpack Compose' => ['Composable functions', 'Layouts and modifiers', 'State in Compose'],
                    'Networking' => ['Retrofit setup', 'Showing API data', 'Android Studio shortcuts'],
                ],
            ],
            [
                'title' => 'SwiftUI for iOS', 'photo' => 'iOS_App_Development_SwiftUI.png', 'tag' => 'Mobile app development', 'level' => 'intermediate', 'teacher' => 1,
                'summary' => 'Design and build iPhone apps with Swift and SwiftUI.',
                'learn' => ['Write Swift', 'Compose SwiftUI views', 'Handle navigation and lists', 'Publish to the App Store'],
                'sections' => [
                    'Swift' => ['Swift basics', 'Optionals', 'Structs and classes'],
                    'SwiftUI' => ['Views and modifiers', 'Lists and navigation', 'Data flow'],
                    'Shipping' => ['Testing on a device', 'App Store submission', 'SwiftUI reference'],
                ],
            ],
            [
                'title' => 'Ethical Hacking Basics', 'photo' => 'ethical_hacking.png', 'tag' => 'Cybersecurity', 'level' => 'beginner', 'teacher' => 2,
                'summary' => 'Learn how attackers think and how to test systems safely and legally.',
                'learn' => ['Understand the phases of a penetration test', 'Use common scanning tools', 'Find web vulnerabilities', 'Write a clear security report'],
                'sections' => [
                    'Introduction' => ['What is ethical hacking?', 'Setting up a safe lab', 'Laws and ethics'],
                    'Reconnaissance' => ['Information gathering', 'Port scanning with Nmap', 'Finding services'],
                    'Web security' => ['OWASP Top 10', 'SQL injection and XSS', 'Report template'],
                ],
            ],
            [
                'title' => 'Network Security', 'photo' => 'network_security.png', 'tag' => 'Cybersecurity', 'level' => 'intermediate', 'teacher' => 2,
                'summary' => 'Protect networks with firewalls, VPNs, monitoring and incident response.',
                'learn' => ['Design secure networks', 'Configure firewalls and VPNs', 'Detect intrusions', 'Respond to incidents'],
                'sections' => [
                    'Fundamentals' => ['Threats and attacks', 'Firewalls', 'VPNs'],
                    'Monitoring' => ['Logs and SIEM', 'Intrusion detection', 'Wireshark basics'],
                    'Response' => ['Incident response plan', 'Case study', 'Security checklist'],
                ],
            ],
            [
                'title' => 'Python for Data Science', 'photo' => 'data_science.png', 'tag' => 'Data science', 'level' => 'beginner', 'teacher' => 3,
                'summary' => 'Analyze and visualize data with Python, pandas and Matplotlib.',
                'learn' => ['Write Python for data work', 'Clean data with pandas', 'Create clear charts', 'Tell a story with data'],
                'sections' => [
                    'Python' => ['Python setup with Jupyter', 'Python basics', 'Working with files'],
                    'pandas' => ['DataFrames', 'Cleaning data', 'Grouping and joining'],
                    'Visualization' => ['Charts with Matplotlib', 'Building a report', 'pandas cheat sheet'],
                ],
            ],
            [
                'title' => 'Machine Learning Introduction', 'photo' => 'machine-learning.png', 'tag' => 'Artificial Intelligence', 'level' => 'intermediate', 'teacher' => 3,
                'summary' => 'Understand how machines learn and train your first models with scikit-learn.',
                'learn' => ['Explain supervised and unsupervised learning', 'Train and evaluate models', 'Avoid overfitting', 'Build a small prediction app'],
                'sections' => [
                    'Concepts' => ['What is machine learning?', 'Types of learning', 'Preparing data'],
                    'Models' => ['Linear regression', 'Classification', 'Model evaluation'],
                    'Practice' => ['Project: price prediction', 'Next steps in AI', 'ML glossary'],
                ],
            ],
            [
                'title' => 'Linux Command Line', 'photo' => 'linux_command_line.png', 'tag' => 'Operating Systems', 'level' => 'beginner', 'teacher' => 2,
                'summary' => 'Become comfortable in the terminal and manage Linux systems with confidence.',
                'learn' => ['Navigate the file system', 'Manage users and permissions', 'Install software', 'Write shell scripts'],
                'sections' => [
                    'The terminal' => ['Why the command line?', 'Moving around', 'Working with files'],
                    'System administration' => ['Users and permissions', 'Packages', 'Processes'],
                    'Automation' => ['Shell scripting', 'Cron jobs', 'Command reference'],
                ],
            ],
            [
                'title' => 'Computer Networks Basics', 'photo' => 'network_intro.png', 'tag' => 'Computer network', 'level' => 'beginner', 'teacher' => 2,
                'summary' => 'Understand how data travels across networks and the internet.',
                'learn' => ['Explain the OSI and TCP/IP models', 'Work with IP addresses and subnets', 'Understand DNS and HTTP', 'Troubleshoot connections'],
                'sections' => [
                    'Network models' => ['What is a network?', 'OSI model', 'TCP/IP'],
                    'Addressing' => ['IP addresses', 'Subnetting', 'DNS'],
                    'Troubleshooting' => ['ping and traceroute', 'Common problems', 'Networking cheat sheet'],
                ],
            ],
            [
                'title' => 'Docker and CI-CD', 'photo' => 'docker.png', 'tag' => 'DevOps', 'level' => 'intermediate', 'teacher' => 0,
                'summary' => 'Package apps in containers and ship them automatically with CI/CD pipelines.',
                'learn' => ['Write Dockerfiles', 'Run multi-container apps', 'Build CI pipelines', 'Deploy automatically'],
                'sections' => [
                    'Containers' => ['Why containers?', 'Images and containers', 'Writing a Dockerfile'],
                    'Compose' => ['Docker Compose', 'Volumes and networks', 'A full stack with Compose'],
                    'CI/CD' => ['What is CI/CD?', 'A GitHub Actions pipeline', 'Docker cheat sheet'],
                ],
            ],
            [
                'title' => 'Python Programming', 'photo' => 'python.png', 'tag' => 'Programming languages', 'level' => 'all', 'teacher' => 3,
                'summary' => 'A friendly first programming course. Learn to think like a programmer with Python.',
                'learn' => ['Write clean Python code', 'Use lists, dictionaries and functions', 'Handle files and errors', 'Write object-oriented code'],
                'sections' => [
                    'First steps' => ['Installing Python', 'Variables and input', 'Conditions'],
                    'Core skills' => ['Loops', 'Functions', 'Lists and dictionaries'],
                    'Going further' => ['Files and errors', 'Classes and objects', 'Python summary'],
                ],
            ],
        ], ExtraCourses::catalog());
    }

    /**
     * A teaching assistant, a course waiting for review and a draft, so every part of the workflow has data.
     *
     * @param  Collection<int, User>  $teachers
     * @param  Collection<int, Courses>  $courses
     */
    private function workflowExamples(Collection $teachers, Collection $courses): void
    {
        $assistant = $this->user('Nora', 'Khalil', 'assistant', 'assistant@raqeeb.test', 'assistant', 'Teaching assistant for the web development courses.');
        $courses->where('user_id', $teachers[0]->id)->take(2)->each(fn (Courses $course) => $course->assistants()->attach($assistant->id));

        $inReview = $this->course([
            'title' => 'Advanced Flutter Animations', 'photo' => 'flutter.png', 'tag' => 'Mobile app development', 'level' => 'professional', 'teacher' => 1,
            'summary' => 'Bring your Flutter apps to life with implicit, explicit and custom animations.',
            'learn' => ['Use implicit animations', 'Control animations with AnimationController', 'Build custom painters'],
            'sections' => ['Animations' => ['Implicit animations', 'AnimationController', 'Custom painters']],
        ], $teachers[1], 20);
        $inReview->update(['status' => Courses::STATUS_IN_REVIEW, 'submitted_at' => now()->subHours(5)]);

        $draft = $this->course([
            'title' => 'Vue.js 3 Essentials', 'photo' => 'vue.png', 'tag' => 'Web development', 'level' => 'intermediate', 'teacher' => 0,
            'summary' => 'Build reactive interfaces with the Vue 3 Composition API.',
            'learn' => ['Use the Composition API', 'Create components', 'Manage state with Pinia'],
            'sections' => ['Getting started' => ['Why Vue?', 'Your first component']],
        ], $teachers[0], 21);
        $draft->update(['status' => Courses::STATUS_DRAFT, 'review_note' => 'Please add a section about Pinia before publishing.']);

        $this->interactiveLessons(collect([$inReview, $draft]));
    }

    /**
     * Two portfolio projects built from what the course teaches.
     *
     * @param  array{title: string, learn: list<string>}  $data
     * @return list<array{title: string, description: string}>
     */
    private function practicalProjects(array $data): array
    {
        return [
            ['title' => $data['title'].' mini project', 'description' => 'Apply what you learned: '.strtolower($data['learn'][0] ?? 'the basics').'.'],
            ['title' => 'Final portfolio project', 'description' => 'A complete project that uses every section of the course, reviewed by the teacher.'],
        ];
    }

    /**
     * Learning paths that chain the demo courses in a sensible order.
     *
     * @param  Collection<int, Courses>  $courses
     */
    private function learningPaths(Collection $courses): void
    {
        $paths = [
            ['Front-end developer', 'bx-code-alt', 'blue', 'beginner', 'Go from your first HTML page to interactive React apps.', 'Learn the three languages of the web, then build modern interfaces with React. Every course ends with a project for your portfolio.', ['HTML Basics', 'CSS Fundamentals', 'JavaScript Essentials', 'React.js Crash Course']],
            ['Back-end developer', 'bx-server', 'green', 'intermediate', 'Build and deploy web applications with PHP and Laravel.', 'Start with the command line, build full applications with Laravel, then ship them with Docker and CI-CD.', ['Linux Command Line', 'Laravel From Zero', 'Docker and CI-CD']],
            ['Mobile app developer', 'bx-mobile-alt', 'orange', 'beginner', 'Publish apps for Android and iOS.', 'Begin with cross-platform apps in Flutter, then learn the native tools for Android and iOS.', ['Flutter Mobile Apps', 'Android with Kotlin', 'SwiftUI for iOS']],
            ['Cybersecurity analyst', 'bx-shield-quarter', 'red', 'beginner', 'Understand networks and learn how attackers think.', 'Learn how networks work, get comfortable on Linux, then practice ethical hacking and network defence.', ['Computer Networks Basics', 'Linux Command Line', 'Ethical Hacking Basics', 'Network Security']],
            ['Data scientist', 'bx-line-chart', 'purple', 'beginner', 'Analyse data and build your first machine learning models.', 'Learn Python properly, use it to explore real data, then train and evaluate machine learning models.', ['Python Programming', 'Python for Data Science', 'Machine Learning Introduction']],
        ];

        foreach ($paths as $index => [$title, $icon, $color, $level, $summary, $description, $courseTitles]) {
            $path = LearningPath::create([
                'title' => $title, 'slug' => Str::slug($title), 'icon' => $icon, 'color' => $color, 'level' => $level,
                'summary' => $summary, 'description' => $description, 'sort' => $index,
            ]);

            foreach ($courseTitles as $position => $courseTitle) {
                $course = $courses->firstWhere('title', $courseTitle);

                if ($course) {
                    $path->courses()->attach($course->id, ['position' => $position]);
                }
            }
        }
    }

    /**
     * Featured feedback from students who joined the courses.
     *
     * @param  Collection<int, User>  $students
     * @param  Collection<int, Courses>  $courses
     */
    private function testimonials(Collection $students, Collection $courses): void
    {
        $quotes = [
            'The front-end path gave me a clear order to learn in. I finished four courses and built my first portfolio.',
            'Short lessons that I can finish on the bus. The teacher answered my questions the same day.',
            'I tried learning Laravel from videos before and got lost. Building a real project every section made it click.',
            'The ethical hacking course is practical from day one. The labs are the best part.',
            'I moved from Excel to Python thanks to the data science path. Clear explanations and good exercises.',
            'Great community. Teaching assistants review the projects and give honest feedback.',
            'I like that the site remembers where I stopped, so I always know what to do next.',
            'Flutter course was exactly what I needed to publish my first app.',
        ];

        foreach ($quotes as $index => $quote) {
            Testimonial::create([
                'user_id' => $students[$index]->id,
                'course_id' => $courses[$index * 2 % $courses->count()]->id,
                'rating' => $index % 4 === 3 ? 4 : 5,
                'body' => $quote,
                'is_featured' => $index < 6,
                'created_at' => now()->subDays($index * 3),
            ]);
        }
    }

    /**
     * A quiz in five courses and coding exercises in the JavaScript courses.
     *
     * @param  Collection<int, Courses>  $courses
     */
    private function interactiveLessons(Collection $courses): void
    {
        $quizzes = [
            // Every other course gets this short quiz, so no course is without one.
            'default' => [
                ['What is the best way to learn a new concept?', ['Read it once', 'Watch the video twice', 'Try the example yourself and change it', 'Skip to the final project'], 2],
                ['What should you do first when your code fails?', ['Start again from zero', 'Read the error message', 'Copy a full answer', 'Ignore it'], 1],
                ['Why do developers write small tests?', ['To make the code longer', 'To check results automatically', 'Because the editor needs them', 'To slow the app down'], 1],
            ],
            'HTML Basics' => [
                ['Which tag creates a link?', ['<link>', '<a>', '<href>', '<url>'], 1],
                ['Which element is best for the main navigation?', ['<div>', '<nav>', '<menu>', '<section>'], 1],
                ['Which attribute gives an image alternative text?', ['title', 'src', 'alt', 'desc'], 2],
            ],
            'CSS Fundamentals' => [
                ['Which property makes a flex container?', ['display: flex', 'position: flex', 'flex: 1', 'float: flex'], 0],
                ['What does the box model include?', ['Only width and height', 'Content, padding, border and margin', 'Margin and color', 'Font and line height'], 1],
                ['Which selector targets an element with id "menu"?', ['.menu', 'menu', '#menu', '*menu'], 2],
            ],
            'JavaScript Essentials' => [
                ['Which keyword declares a value that cannot be reassigned?', ['var', 'let', 'const', 'static'], 2],
                ['What does [1, 2, 3].map(n => n * 2) return?', ['[2, 4, 6]', '[1, 2, 3]', '6', 'undefined'], 0],
                ['What is the type of null in JavaScript?', ['"null"', '"undefined"', '"object"', '"number"'], 2],
                ['Which method adds an item to the end of an array?', ['shift()', 'push()', 'pop()', 'concat()'], 1],
            ],
            'Python Programming' => [
                ['How do you start a function in Python?', ['function f():', 'def f():', 'fn f():', 'func f():'], 1],
                ['What does len([1, 2, 3]) return?', ['2', '3', '4', 'An error'], 1],
                ['Which type is immutable?', ['list', 'dict', 'set', 'tuple'], 3],
            ],
            'Laravel From Zero' => [
                ['Which command creates a model?', ['php artisan make:model', 'php artisan new:model', 'composer model', 'php make model'], 0],
                ['Where are web routes defined?', ['app/routes.php', 'routes/web.php', 'config/routes.php', 'public/web.php'], 1],
                ['What is Eloquent?', ['A template engine', 'The ORM', 'A queue driver', 'A test runner'], 1],
            ],
        ];

        $exercises = [
            // Every other course gets this warm-up, so no course is without a code lab.
            'default' => [
                [
                    'title' => 'Exercise: count the words',
                    'instructions' => "Write a function countWords(text) that returns how many words are in the text.\nWords are separated by spaces. An empty text has 0 words.",
                    'starter' => "function countWords(text) {\n    // your code here\n}\n\nconsole.log(countWords('learn by doing'));\n",
                    'tests' => [['name' => 'Counts three words', 'code' => 'countWords("learn by doing") === 3'], ['name' => 'Empty text has no words', 'code' => 'countWords("") === 0'], ['name' => 'Ignores extra spaces', 'code' => 'countWords("  one   two ") === 2']],
                ],
            ],
            'JavaScript Essentials' => [
                [
                    'title' => 'Exercise: sum of two numbers',
                    'instructions' => "Write a function sum(a, b) that returns the sum of a and b.\nUse console.log to try it.",
                    'starter' => "function sum(a, b) {\n    // your code here\n}\n\nconsole.log(sum(2, 3));\n",
                    'tests' => [['name' => 'sum(2, 3) is 5', 'code' => 'sum(2, 3) === 5'], ['name' => 'Works with negatives', 'code' => 'sum(-4, 1) === -3'], ['name' => 'Works with zero', 'code' => 'sum(0, 0) === 0']],
                ],
                [
                    'title' => 'Exercise: filter even numbers',
                    'instructions' => 'Write a function evens(numbers) that returns a new array with only the even numbers.',
                    'starter' => "function evens(numbers) {\n    // your code here\n}\n",
                    'tests' => [['name' => 'Keeps even numbers', 'code' => 'JSON.stringify(evens([1, 2, 3, 4])) === "[2,4]"'], ['name' => 'Empty array stays empty', 'code' => 'evens([]).length === 0'], ['name' => 'Does not change the input', 'code' => '(() => { const list = [1, 2]; evens(list); return list.length === 2; })()']],
                ],
            ],
            'React.js Crash Course' => [
                [
                    'title' => 'Exercise: update state immutably',
                    'instructions' => "Write a function addTodo(todos, text) that returns a NEW array with { text, done: false } added at the end.\nDo not change the original array — React needs a new reference.",
                    'starter' => "function addTodo(todos, text) {\n    // your code here\n}\n",
                    'tests' => [['name' => 'Adds the todo', 'code' => 'addTodo([], "Learn").length === 1'], ['name' => 'New todo is not done', 'code' => 'addTodo([], "Learn")[0].done === false'], ['name' => 'Returns a new array', 'code' => '(() => { const list = []; return addTodo(list, "x") !== list && list.length === 0; })()']],
                ],
            ],
        ];

        foreach ($courses as $course) {
            $added = 0;

            foreach ($exercises[$course->title] ?? $exercises['default'] as $exercise) {
                Content::create([
                    'courses_id' => $course->id,
                    'title' => $exercise['title'],
                    'type' => 'exercise',
                    'content' => json_encode(['language' => 'javascript'] + $exercise, JSON_UNESCAPED_UNICODE),
                ]);
                $added++;
            }

            if ($quiz = $quizzes[$course->title] ?? $quizzes['default']) {
                Content::create([
                    'courses_id' => $course->id,
                    'title' => 'Final quiz',
                    'type' => 'quiz',
                    'content' => json_encode(['questions' => array_map(
                        fn (array $question) => ['question' => $question[0], 'options' => $question[1], 'answer' => $question[2]],
                        $quiz,
                    )], JSON_UNESCAPED_UNICODE),
                ]);
                $added++;
                $course->increment('count_tests');
            }

            if ($added > 0) {
                $course->increment('count_lessons', $added);
            }
        }
    }

    /**
     * Finished lessons, so progress bars and the demo student's streak have data.
     *
     * @param  Collection<int, User>  $students
     * @param  Collection<int, Courses>  $courses
     */
    private function completions(Collection $students, Collection $courses, User $demoStudent): void
    {
        $demoShare = ['HTML Basics' => 1.0, 'CSS Fundamentals' => 0.6, 'JavaScript Essentials' => 0.3, 'Laravel From Zero' => 0.1];
        $day = 0;

        foreach ($courses->whereIn('title', array_keys($demoShare)) as $course) {
            $lessons = Content::lessons()->where('courses_id', $course->id)->orderBy('serial')->get();
            $done = $lessons->take((int) round($lessons->count() * $demoShare[$course->title]));

            foreach ($done as $lesson) {
                LessonCompletion::create([
                    'user_id' => $demoStudent->id, 'content_id' => $lesson->id, 'course_id' => $course->id,
                    'created_at' => ($daysAgo = max(0, 6 - intdiv($day++, 3))) === 0 ? now()->subMinutes($day * 5) : now()->subDays($daysAgo)->setTime(18, 0),
                ]);
            }

            $next = $lessons->get($done->count()) ?? $lessons->last();
            user_activities::create(['user_id' => $demoStudent->id, 'courses_id' => $course->id, 'serial' => $next->serial]);
        }

        $javascript = $courses->firstWhere('title', 'JavaScript Essentials');
        $next = Content::lessons()->where('courses_id', $javascript->id)->whereNotIn('id', LessonCompletion::where('user_id', $demoStudent->id)->pluck('content_id'))->orderBy('serial')->first();
        user_activities::create(['user_id' => $demoStudent->id, 'courses_id' => $javascript->id, 'serial' => $next->serial]);

        foreach ($students->reject(fn (User $student) => $student->is($demoStudent)) as $student) {
            Subscribers::where('user_id', $student->id)->pluck('courses_id')->each(function (int $courseId) use ($student): void {
                Content::lessons()->where('courses_id', $courseId)->orderBy('serial')->limit(fake()->numberBetween(0, 8))->get()
                    ->each(fn (Content $lesson) => LessonCompletion::create([
                        'user_id' => $student->id, 'content_id' => $lesson->id, 'course_id' => $courseId,
                        'created_at' => now()->subDays(fake()->numberBetween(0, 40)),
                    ]));
            });
        }
    }

    /**
     * Project reviews in every state, staff replies to questions, and certificates for finished courses.
     *
     * @param  Collection<int, User>  $students
     * @param  Collection<int, Courses>  $courses
     */
    private function reviewsAndCertificates(Collection $students, Collection $courses, User $demoStudent): void
    {
        $html = $courses->firstWhere('title', 'HTML Basics');
        $css = $courses->firstWhere('title', 'CSS Fundamentals');
        $javascript = $courses->firstWhere('title', 'JavaScript Essentials');

        ProjectSubmission::create([
            'user_id' => $demoStudent->id, 'course_id' => $html->id, 'title' => 'Personal portfolio page',
            'repository_url' => 'https://github.com/sara-ahmed/portfolio', 'demo_url' => 'https://sara-ahmed.github.io/portfolio',
            'notes' => 'My first full page. I used semantic elements for every section.',
            'status' => ProjectSubmission::STATUS_APPROVED, 'grade' => 92, 'reviewer_id' => $html->user_id, 'reviewed_at' => now()->subDays(4),
            'feedback' => "Great structure and clean semantic HTML.\nNext time add alt text to the gallery images.",
            'created_at' => now()->subDays(6),
        ]);
        ProjectSubmission::create([
            'user_id' => $demoStudent->id, 'course_id' => $css->id, 'title' => 'Responsive landing page',
            'repository_url' => 'https://github.com/sara-ahmed/landing-page',
            'status' => ProjectSubmission::STATUS_CHANGES, 'reviewer_id' => $css->user_id, 'reviewed_at' => now()->subDay(),
            'feedback' => 'The layout breaks below 400px. Use flex-wrap on the feature cards and try again.',
            'created_at' => now()->subDays(2),
        ]);
        ProjectSubmission::create([
            'user_id' => $demoStudent->id, 'course_id' => $javascript->id, 'title' => 'To-do list app',
            'repository_url' => 'https://github.com/sara-ahmed/todo-app', 'demo_url' => 'https://sara-ahmed.github.io/todo-app',
            'notes' => 'Saves tasks in localStorage.', 'status' => ProjectSubmission::STATUS_PENDING, 'created_at' => now()->subHours(3),
        ]);

        foreach (Subscribers::where('user_id', '!=', $demoStudent->id)->inRandomOrder()->limit(14)->get() as $index => $subscription) {
            $course = $courses->firstWhere('id', $subscription->courses_id);
            if (! $course) {
                continue;
            }
            $reviewed = $index % 3 === 0;
            ProjectSubmission::create([
                'user_id' => $subscription->user_id, 'course_id' => $course->id,
                'title' => ($course->AboutCourse?->practical_projects[0]['title'] ?? $course->title.' project'),
                'repository_url' => 'https://github.com/student-'.$subscription->user_id.'/'.Str::slug($course->title),
                'status' => $reviewed ? ProjectSubmission::STATUS_APPROVED : ProjectSubmission::STATUS_PENDING,
                'grade' => $reviewed ? fake()->numberBetween(70, 98) : null,
                'feedback' => $reviewed ? 'Solid work. Clean code and a clear README.' : null,
                'reviewer_id' => $reviewed ? $course->user_id : null,
                'reviewed_at' => $reviewed ? now()->subDays(2) : null,
                'created_at' => now()->subDays(fake()->numberBetween(0, 10)),
            ]);
        }

        $answers = [
            'Good question! Check the second half of the video, I explain it with an example there.',
            'You are right — I will add another example to the lesson notes.',
            'Make sure you saved the file and refreshed the page. If it still fails, share your code here.',
        ];
        Comments::whereNull('parent_id')->with('content.course.assistants')->inRandomOrder()->limit(40)->get()
            ->each(function (Comments $question, int $index) use ($answers): void {
                $course = $question->content?->course;
                if (! $course || $index % 2 === 1) {
                    return;
                }
                $answerer = $course->assistants->first() && $index % 4 === 0 ? $course->assistants->first()->id : $course->user_id;
                Comments::create([
                    'user_id' => $answerer, 'content_id' => $question->content_id, 'parent_id' => $question->id,
                    'comment' => $answers[$index % count($answers)], 'token' => Str::uuid()->toString(),
                    'created_at' => $question->created_at->addHours(3),
                ]);
            });

        $progress = app(LearningProgress::class);
        Subscribers::with(['User'])->get()->each(function (Subscribers $subscription) use ($courses, $progress): void {
            $course = $courses->firstWhere('id', $subscription->courses_id);
            if ($course && $subscription->User && $progress->courseProgress($subscription->User, $course)['percent'] === 100) {
                Certificate::issueFor($subscription->User, $course)->update(['issued_at' => now()->subDays(3)]);
            }
        });
    }

    /**
     * Ties the demo accounts together so every page shows real, connected data:
     * Sara studies Omar's courses, Nora assists him, and the admin has work waiting.
     *
     * @param  Collection<int, User>  $students
     * @param  Collection<int, Courses>  $courses
     */
    private function demoAccountStory(Collection $students, Collection $courses, User $demoStudent): void
    {
        $teacher = User::where('email', 'test@test.com')->firstOrFail();
        $assistant = User::where('email', 'assistant@raqeeb.test')->firstOrFail();
        $html = $courses->firstWhere('title', 'HTML Basics');
        $css = $courses->firstWhere('title', 'CSS Fundamentals');
        $javascript = $courses->firstWhere('title', 'JavaScript Essentials');
        $laravel = $courses->firstWhere('title', 'Laravel From Zero');
        $lessonsOf = fn (Courses $course) => Content::lessons()->where('courses_id', $course->id)->orderBy('serial')->get();
        $others = $students->reject(fn (User $student) => $student->is($demoStudent))->values();

        // Sara: quiz results, notes, saved lessons.
        $htmlQuiz = $lessonsOf($html)->firstWhere('type', 'quiz');
        $cssQuiz = $lessonsOf($css)->firstWhere('type', 'quiz');
        QuizAttempt::create(['user_id' => $demoStudent->id, 'content_id' => $htmlQuiz->id, 'score' => 2, 'total' => 3, 'answers' => [1, 0, 2], 'created_at' => now()->subDays(5)]);
        QuizAttempt::create(['user_id' => $demoStudent->id, 'content_id' => $htmlQuiz->id, 'score' => 3, 'total' => 3, 'answers' => [1, 1, 2], 'created_at' => now()->subDays(4)]);
        QuizAttempt::create(['user_id' => $demoStudent->id, 'content_id' => $cssQuiz->id, 'score' => 1, 'total' => 3, 'answers' => [0, 0, 0], 'created_at' => now()->subDay()]);

        foreach ([[$css, 2, 'Flexbox: justify-content is the main axis, align-items is the cross axis.'], [$javascript, 1, 'const for values that never change, let for the rest. Avoid var.'], [$laravel, 1, 'Run php artisan serve, then open http://localhost:8000']] as [$course, $position, $text]) {
            Note::create(['user_id' => $demoStudent->id, 'content_id' => $lessonsOf($course)[$position]->id, 'note' => $text, 'token' => Str::random(20)]);
        }

        foreach ([$css, $javascript, $laravel] as $course) {
            Archive::create(['user_id' => $demoStudent->id, 'content_id' => $lessonsOf($course)[2]->id]);
        }

        // Sara's public work: a showcase project, an article and a support report.
        Projects::where('name', 'Personal Portfolio Website')->update(['user_id' => $demoStudent->id, 'courses_id' => $html->id]);
        Articles::where('title', 'Understanding JavaScript Promises in Plain English')
            ->update(['user_id' => $demoStudent->id, 'name' => $demoStudent->first_name.' '.$demoStudent->last_name, 'courses_id' => $javascript->id]);
        $ticket = Report::create(['user_id' => $demoStudent->id, 'title' => 'The quiz timer does not show on mobile', 'description' => 'On my phone the quiz page hides the submit button behind the keyboard.', 'status' => 'open']);
        $supportAdmin = User::where('email', 'admin@admin.com')->first();
        if ($supportAdmin) {
            $ticket->reply($supportAdmin, 'Thanks Sara. We moved the submit button above the keyboard. Could you try again and tell us if it works?');
            Report::where('status', 'resolved')->each(fn (Report $report) => $report->messages()->create(['user_id' => $supportAdmin->id, 'body' => 'Fixed, thank you for letting us know.']));
        }

        // Sara's questions: one answered by the teacher, one by the assistant, one still waiting.
        $ask = function (User $author, Content $lesson, string $text, int $hoursAgo): Comments {
            $lesson->increment('comments');

            return Comments::create(['user_id' => $author->id, 'content_id' => $lesson->id, 'comment' => $text, 'token' => Str::uuid()->toString(), 'created_at' => now()->subHours($hoursAgo)]);
        };
        $answer = fn (User $author, Comments $question, string $text) => Comments::create([
            'user_id' => $author->id, 'content_id' => $question->content_id, 'parent_id' => $question->id,
            'comment' => $text, 'token' => Str::uuid()->toString(), 'created_at' => $question->created_at->addHours(2),
        ]);

        $q1 = $ask($demoStudent, $lessonsOf($html)[4], 'Should I use <section> or <div> for the cards on my portfolio?', 120);
        $answer($teacher, $q1, 'Use <section> when the block has its own heading, otherwise <div> is fine. Your portfolio cards can be <article>.');
        $q2 = $ask($demoStudent, $lessonsOf($css)[3], 'Why does my flex container not wrap on small screens?', 30);
        $answer($assistant, $q2, 'Add flex-wrap: wrap to the container. By default flex items stay on one line.');
        $answer($demoStudent, $q2, 'That fixed it, thank you!');
        $ask($demoStudent, $lessonsOf($javascript)[3], 'What is the difference between == and === ? Which one should I use?', 2);

        // Questions from other students waiting for Omar and Nora.
        $ask($others[1], $lessonsOf($html)[2], 'Can I put a link inside a heading?', 6);
        $ask($others[2], $lessonsOf($css)[1], 'Is rem better than px for font sizes?', 9);
        $ask($others[3], $lessonsOf($laravel)[2], 'php artisan migrate says "could not find driver". What should I install?', 4);

        // Projects for the assistant's courses: one she already reviewed, two waiting.
        ProjectSubmission::create([
            'user_id' => $others[4]->id, 'course_id' => $html->id, 'title' => 'Restaurant menu page',
            'repository_url' => 'https://github.com/student-'.$others[4]->id.'/menu', 'status' => ProjectSubmission::STATUS_APPROVED, 'grade' => 85,
            'feedback' => 'Nice use of tables for the menu. Add a caption for screen readers.', 'reviewer_id' => $assistant->id, 'reviewed_at' => now()->subDays(2),
            'created_at' => now()->subDays(3),
        ]);
        foreach ([[$others[5], $html, 'Travel blog homepage'], [$others[6], $css, 'Pricing table with Flexbox']] as $index => [$student, $course, $title]) {
            Subscribers::firstOrCreate(['user_id' => $student->id, 'courses_id' => $course->id]);
            ProjectSubmission::create([
                'user_id' => $student->id, 'course_id' => $course->id, 'title' => $title,
                'repository_url' => 'https://github.com/student-'.$student->id.'/'.Str::slug($title),
                'notes' => 'Please check the mobile layout.', 'status' => ProjectSubmission::STATUS_PENDING, 'created_at' => now()->subHours(5 + $index * 7),
            ]);
        }

        // Older discussion is already handled: staff thanked every comment that is not a recent question.
        Comments::whereNull('parent_id')->where('created_at', '<', now()->subDays(3))->whereDoesntHave('replies')->with('content.course')->get()
            ->reject(fn (Comments $comment) => str_contains($comment->comment, '?') && $comment->created_at->gt(now()->subDays(20)))
            ->each(fn (Comments $comment) => Comments::create([
                'user_id' => $comment->content?->course?->user_id ?? $teacher->id, 'content_id' => $comment->content_id, 'parent_id' => $comment->id,
                'comment' => str_contains($comment->comment, '?') ? 'Good question — I covered this in the next lesson, take a look.' : 'Thank you, glad it helped!',
                'token' => Str::uuid()->toString(), 'created_at' => $comment->created_at->addHours(5),
            ]));

        // Something for the admin: a suspended account.
        $others->last()->update(['suspended_at' => now()->subDays(2)]);

        $courses->each(fn (Courses $course) => $course->update(['subscribers' => Subscribers::where('courses_id', $course->id)->count()]));
    }
}
