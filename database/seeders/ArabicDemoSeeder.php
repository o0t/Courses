<?php

namespace Database\Seeders;

use App\Models\Articles;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Courses;
use App\Models\LearningPath;
use App\Models\Note;
use App\Models\Projects;
use App\Models\ProjectSubmission;
use App\Models\Report;
use App\Models\ReportMessage;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Tags\Tag;

/**
 * Arabic versions of every demo text, so the demo reads naturally in both languages.
 * Runs after DemoSeeder and only adds translations; the English data stays as it is.
 */
class ArabicDemoSeeder extends Seeder
{
    private const LOCALE = 'ar';

    public function run(): void
    {
        app()->setLocale('en');

        $this->users();
        $this->tags();
        $this->courses();
        $this->lessons();
        $this->paths();
        $this->testimonials();
        $this->comments();
        $this->studentWork();
        $this->submissions();
    }

    /**
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const DEMO_USERS = [
        'admin@admin.com' => ['ريان', 'المدير', 'مدير المنصة.'],
        'test@test.com' => ['عمر', 'حداد', 'مطوّر ويب متكامل بخبرة عشر سنوات في بناء التطبيقات باستخدام Laravel وVue.'],
        'lina@raqeeb.test' => ['لينا', 'صالح', 'مهندسة تطبيقات جوال ومدرّبة Flutter. أحب تحويل الأفكار إلى تطبيقات.'],
        'khalid@raqeeb.test' => ['خالد', 'ناصر', 'محلل أمن معلومات ولاعب CTF. أعلّمك كيف يفكر المهاجم لتعرف كيف تدافع.'],
        'maya@raqeeb.test' => ['مايا', 'فارس', 'عالمة بيانات أعمل على منتجات تعلّم الآلة في القطاع الصحي.'],
        'student@student.com' => ['سارة', 'أحمد', 'طالبة علوم حاسب أتعلم تطوير الويب.'],
        'assistant@raqeeb.test' => ['نورة', 'خليل', 'مساعدة تدريس في دورات تطوير الويب.'],
    ];

    /** @var list<string> */
    private const FIRST_NAMES = [
        'محمد', 'فاطمة', 'عبدالله', 'ريم', 'يوسف', 'لمى', 'أحمد', 'هيا', 'فيصل', 'جود',
        'سلمان', 'دانة', 'تركي', 'شهد', 'مازن', 'غلا', 'بدر', 'رهف', 'سعود', 'لين',
        'نايف', 'وعد', 'زياد', 'ملاك', 'راكان', 'أروى', 'حمد', 'تالا', 'ماجد', 'بشرى',
        'هشام', 'رزان', 'إياد', 'سديم', 'وليد', 'جنى', 'طلال', 'ديما', 'عمرو', 'نوف',
    ];

    /** @var list<string> */
    private const LAST_NAMES = [
        'العتيبي', 'الحربي', 'الزهراني', 'القحطاني', 'الشمري', 'الغامدي', 'المطيري', 'الدوسري',
        'السبيعي', 'العنزي', 'الشهري', 'البقمي', 'الرشيدي', 'الجهني', 'الأحمدي', 'الخالدي',
    ];

    private function users(): void
    {
        $demoUsers = self::DEMO_USERS + collect(ExtraCourses::TEACHERS)->mapWithKeys(fn (array $teacher) => [$teacher[3] => [$teacher[5], $teacher[6], $teacher[7]]])->all();

        foreach ($demoUsers as $email => [$first, $last, $about]) {
            User::where('email', $email)->first()?->setTranslations(self::LOCALE, ['first_name' => $first, 'last_name' => $last, 'about' => $about])->save();
        }

        User::whereNotIn('email', array_keys($demoUsers))->orderBy('id')->get()->each(function (User $user, int $index): void {
            $user->setTranslations(self::LOCALE, [
                'first_name' => self::FIRST_NAMES[$index % count(self::FIRST_NAMES)],
                'last_name' => self::LAST_NAMES[$index % count(self::LAST_NAMES)],
                'about' => 'طالب في منصة رقيب.',
            ])->save();
        });
    }

    /** @var array<string, string> */
    private const TAGS = [
        'Web development' => 'تطوير الويب',
        'Mobile app development' => 'تطوير تطبيقات الجوال',
        'Cybersecurity' => 'الأمن السيبراني',
        'Data science' => 'علم البيانات',
        'Artificial Intelligence' => 'الذكاء الاصطناعي',
        'Operating Systems' => 'أنظمة التشغيل',
        'Computer network' => 'شبكات الحاسب',
        'DevOps' => 'DevOps',
        'Programming languages' => 'لغات البرمجة',
        'Ethical Hacking' => 'الاختراق الأخلاقي',
    ];

    private function tags(): void
    {
        Tag::all()->each(function (Tag $tag): void {
            $english = $tag->getTranslation('name', 'en');

            if (isset(self::TAGS[$english])) {
                $tag->setTranslation('name', self::LOCALE, self::TAGS[$english])->save();
            }
        });
    }

    /**
     * @var array<string, array{title: string, summary: string, learn: list<string>, sections: array<string, string>}>
     */
    private const COURSES = [
        'HTML Basics' => [
            'title' => 'أساسيات HTML',
            'summary' => 'ابنِ أول صفحات ويب لك من الصفر وافهم كيف تُبنى صفحات الإنترنت.',
            'learn' => ['كتابة HTML نظيف ودلالي', 'إضافة الروابط والصور والقوائم والجداول', 'بناء نماذج سهلة الاستخدام', 'نشر موقع بسيط'],
            'sections' => ['Getting started' => 'البداية', 'Content and media' => 'المحتوى والوسائط', 'Forms and semantics' => 'النماذج والعناصر الدلالية'],
        ],
        'CSS Fundamentals' => [
            'title' => 'أساسيات CSS',
            'summary' => 'نسّق صفحات جميلة ومتجاوبة باستخدام CSS الحديثة: المحددات، ونموذج الصندوق، وFlexbox وGrid.',
            'learn' => ['استخدام المحددات والتتالي', 'إتقان نموذج الصندوق', 'بناء التخطيطات بـ Flexbox وGrid', 'جعل الصفحات متجاوبة'],
            'sections' => ['CSS basics' => 'أساسيات CSS', 'Layout' => 'التخطيط', 'Responsive design' => 'التصميم المتجاوب'],
        ],
        'JavaScript Essentials' => [
            'title' => 'أساسيات JavaScript',
            'summary' => 'تعلّم لغة الويب: المتغيرات، والدوال، والتعامل مع الصفحة، والبرمجة غير المتزامنة.',
            'learn' => ['كتابة المتغيرات والشروط والحلقات', 'استخدام الدوال والمصفوفات', 'تعديل الصفحة عبر DOM', 'جلب البيانات من API'],
            'sections' => ['Language basics' => 'أساسيات اللغة', 'Working with the page' => 'التعامل مع الصفحة', 'Async JavaScript' => 'JavaScript غير المتزامنة'],
        ],
        'Laravel From Zero' => [
            'title' => 'Laravel من الصفر',
            'summary' => 'ابنِ تطبيق ويب كاملًا بـ Laravel: المسارات، وBlade، وEloquent، وتسجيل الدخول، والنشر.',
            'learn' => ['تنظيم مشروع Laravel', 'العمل مع نماذج Eloquent والعلاقات', 'التحقق من النماذج وحماية المسارات', 'نشر تطبيقك'],
            'sections' => ['Foundations' => 'الأساسيات', 'Database' => 'قاعدة البيانات', 'Real app features' => 'ميزات تطبيق حقيقي', 'Going live' => 'الإطلاق'],
        ],
        'React.js Crash Course' => [
            'title' => 'دورة React.js المكثفة',
            'summary' => 'ابنِ واجهات تفاعلية بمكونات React والحالة والخطافات (Hooks).',
            'learn' => ['التفكير بالمكونات', 'إدارة الحالة بالخطافات', 'جلب البيانات وعرضها', 'بناء تطبيق مصغّر كامل'],
            'sections' => ['React basics' => 'أساسيات React', 'State and effects' => 'الحالة والتأثيرات', 'Project' => 'المشروع'],
        ],
        'Flutter Mobile Apps' => [
            'title' => 'تطبيقات الجوال بـ Flutter',
            'summary' => 'اصنع تطبيقات أندرويد وiOS جميلة من كود واحد باستخدام Flutter وDart.',
            'learn' => ['كتابة كود Dart', 'بناء الواجهات بالـ Widgets', 'التنقل بين الشاشات', 'حفظ البيانات على الجهاز'],
            'sections' => ['Dart and Flutter' => 'Dart وFlutter', 'Widgets and layout' => 'العناصر والتخطيط', 'Data' => 'البيانات'],
        ],
        'Android with Kotlin' => [
            'title' => 'أندرويد بلغة Kotlin',
            'summary' => 'طوّر تطبيقات أندرويد حديثة بلغة Kotlin وJetpack Compose.',
            'learn' => ['كتابة Kotlin بأسلوب صحيح', 'بناء الواجهات بـ Jetpack Compose', 'استخدام ViewModel والحالة', 'الاتصال بالـ API عبر Retrofit'],
            'sections' => ['Kotlin' => 'Kotlin', 'Jetpack Compose' => 'Jetpack Compose', 'Networking' => 'الاتصال بالشبكة'],
        ],
        'SwiftUI for iOS' => [
            'title' => 'SwiftUI لتطبيقات iOS',
            'summary' => 'صمّم وابنِ تطبيقات آيفون بلغة Swift وSwiftUI.',
            'learn' => ['كتابة Swift', 'بناء واجهات SwiftUI', 'التعامل مع التنقل والقوائم', 'النشر على App Store'],
            'sections' => ['Swift' => 'Swift', 'SwiftUI' => 'SwiftUI', 'Shipping' => 'النشر'],
        ],
        'Ethical Hacking Basics' => [
            'title' => 'أساسيات الاختراق الأخلاقي',
            'summary' => 'تعلّم كيف يفكر المهاجم وكيف تختبر الأنظمة بأمان وبشكل قانوني.',
            'learn' => ['فهم مراحل اختبار الاختراق', 'استخدام أدوات الفحص الشائعة', 'اكتشاف ثغرات الويب', 'كتابة تقرير أمني واضح'],
            'sections' => ['Introduction' => 'مقدمة', 'Reconnaissance' => 'جمع المعلومات', 'Web security' => 'أمن الويب'],
        ],
        'Network Security' => [
            'title' => 'أمن الشبكات',
            'summary' => 'احمِ الشبكات بالجدران النارية والشبكات الخاصة والمراقبة والاستجابة للحوادث.',
            'learn' => ['تصميم شبكات آمنة', 'إعداد الجدران النارية وVPN', 'اكتشاف الاختراقات', 'الاستجابة للحوادث'],
            'sections' => ['Fundamentals' => 'الأساسيات', 'Monitoring' => 'المراقبة', 'Response' => 'الاستجابة'],
        ],
        'Python for Data Science' => [
            'title' => 'بايثون لعلم البيانات',
            'summary' => 'حلّل البيانات واعرضها برسوم بيانية باستخدام بايثون وpandas وMatplotlib.',
            'learn' => ['كتابة بايثون لتحليل البيانات', 'تنظيف البيانات بـ pandas', 'إنشاء رسوم بيانية واضحة', 'رواية قصة من البيانات'],
            'sections' => ['Python' => 'بايثون', 'pandas' => 'pandas', 'Visualization' => 'التمثيل البياني'],
        ],
        'Machine Learning Introduction' => [
            'title' => 'مقدمة في تعلّم الآلة',
            'summary' => 'افهم كيف تتعلم الآلة ودرّب أول نماذجك باستخدام scikit-learn.',
            'learn' => ['شرح التعلم الموجَّه وغير الموجَّه', 'تدريب النماذج وتقييمها', 'تجنب الإفراط في التدريب', 'بناء تطبيق تنبؤ صغير'],
            'sections' => ['Concepts' => 'المفاهيم', 'Models' => 'النماذج', 'Practice' => 'التطبيق'],
        ],
        'Linux Command Line' => [
            'title' => 'سطر أوامر لينكس',
            'summary' => 'اعتد على الطرفية وأدِر أنظمة لينكس بثقة.',
            'learn' => ['التنقل في نظام الملفات', 'إدارة المستخدمين والصلاحيات', 'تثبيت البرامج', 'كتابة سكربتات Shell'],
            'sections' => ['The terminal' => 'الطرفية', 'System administration' => 'إدارة النظام', 'Automation' => 'الأتمتة'],
        ],
        'Computer Networks Basics' => [
            'title' => 'أساسيات شبكات الحاسب',
            'summary' => 'افهم كيف تنتقل البيانات عبر الشبكات والإنترنت.',
            'learn' => ['شرح نموذجي OSI وTCP/IP', 'التعامل مع عناوين IP والشبكات الفرعية', 'فهم DNS وHTTP', 'حل مشكلات الاتصال'],
            'sections' => ['Network models' => 'نماذج الشبكات', 'Addressing' => 'العنونة', 'Troubleshooting' => 'حل المشكلات'],
        ],
        'Docker and CI-CD' => [
            'title' => 'Docker والتكامل المستمر',
            'summary' => 'غلّف تطبيقاتك في حاويات وانشرها تلقائيًا عبر مسارات CI/CD.',
            'learn' => ['كتابة ملفات Dockerfile', 'تشغيل تطبيقات متعددة الحاويات', 'بناء مسارات التكامل المستمر', 'النشر التلقائي'],
            'sections' => ['Containers' => 'الحاويات', 'Compose' => 'Compose', 'CI/CD' => 'CI/CD'],
        ],
        'Python Programming' => [
            'title' => 'البرمجة بلغة بايثون',
            'summary' => 'دورة برمجة أولى ودودة. تعلّم التفكير كمبرمج باستخدام بايثون.',
            'learn' => ['كتابة كود بايثون نظيف', 'استخدام القوائم والقواميس والدوال', 'التعامل مع الملفات والأخطاء', 'البرمجة الكائنية'],
            'sections' => ['First steps' => 'الخطوات الأولى', 'Core skills' => 'المهارات الأساسية', 'Going further' => 'التعمق أكثر'],
        ],
        'Advanced Flutter Animations' => [
            'title' => 'الحركات المتقدمة في Flutter',
            'summary' => 'أضف الحياة لتطبيقات Flutter بالحركات الضمنية والصريحة والمخصصة.',
            'learn' => ['استخدام الحركات الضمنية', 'التحكم بالحركة عبر AnimationController', 'بناء رسومات مخصصة'],
            'sections' => ['Animations' => 'الحركات'],
        ],
        'Vue.js 3 Essentials' => [
            'title' => 'أساسيات Vue.js 3',
            'summary' => 'ابنِ واجهات تفاعلية باستخدام Composition API في Vue 3.',
            'learn' => ['استخدام Composition API', 'إنشاء المكونات', 'إدارة الحالة بـ Pinia'],
            'sections' => ['Getting started' => 'البداية'],
        ],
    ];

    /**
     * @return array<string, array{title: string, summary: string, learn: list<string>, sections: array<string, string>}>
     */
    private static function courseDictionary(): array
    {
        return self::COURSES + ExtraCourses::arabicCourses();
    }

    private function courses(): void
    {
        Courses::with('AboutCourse')->get()->each(function (Courses $course): void {
            $data = self::courseDictionary()[$course->original('title')] ?? null;

            if (! $data) {
                return;
            }

            $course->setTranslations(self::LOCALE, [
                'title' => $data['title'],
                'review_note' => $course->original('review_note') ? 'رجاءً أضف قسمًا عن Pinia قبل النشر.' : null,
            ])->save();

            $course->AboutCourse?->setTranslations(self::LOCALE, [
                'course_information' => '<p>'.e($data['summary']).'</p>',
                'learn_course' => '<ul>'.collect($data['learn'])->map(fn (string $item) => '<li>'.e($item).'</li>')->implode('').'</ul>',
                'benefits_course' => '<ul><li>دروس قصيرة ومركّزة تُنهيها في جلسة واحدة</li><li>ملاحظات وتمارين قابلة للتحميل</li><li>اسأل تحت كل درس</li><li>ابنِ مشروعًا تضيفه إلى معرض أعمالك</li></ul>',
                'recommended_course' => '<p>مهارات أساسية في استخدام الحاسب. لا تحتاج خبرة سابقة في '.e($data['title']).'.</p>',
                'practical_projects' => [
                    ['title' => 'مشروع '.$data['title'].' المصغّر', 'description' => 'طبّق ما تعلمته: '.($data['learn'][0] ?? 'الأساسيات').'.'],
                    ['title' => 'مشروع التخرج لمعرض الأعمال', 'description' => 'مشروع متكامل يستخدم كل أقسام الدورة ويقيّمه المدرّب.'],
                ],
            ])->save();
        });
    }

    /** @var array<string, string> */
    private const LESSONS = [
        // HTML
        'How the web works' => 'كيف يعمل الويب', 'Your first HTML page' => 'أول صفحة HTML', 'Headings, paragraphs and text' => 'العناوين والفقرات والنصوص',
        'Links and navigation' => 'الروابط والتنقل', 'Images and video' => 'الصور والفيديو', 'Lists and tables' => 'القوائم والجداول',
        'Building forms' => 'بناء النماذج', 'Semantic layout elements' => 'عناصر التخطيط الدلالية', 'HTML cheat sheet' => 'ملخص HTML',
        // CSS
        'Adding CSS to a page' => 'إضافة CSS إلى الصفحة', 'Selectors and specificity' => 'المحددات والأولوية', 'Colors, fonts and units' => 'الألوان والخطوط والوحدات',
        'The box model' => 'نموذج الصندوق', 'Flexbox in practice' => 'Flexbox عمليًا', 'CSS Grid layouts' => 'التخطيط بـ CSS Grid',
        'Media queries' => 'استعلامات الوسائط', 'Mobile-first design' => 'التصميم للجوال أولًا', 'CSS reference sheet' => 'مرجع CSS',
        // JavaScript
        'Variables and types' => 'المتغيرات والأنواع', 'Conditions and loops' => 'الشروط والحلقات', 'Functions' => 'الدوال',
        'Selecting elements' => 'تحديد العناصر', 'Events' => 'الأحداث', 'Building a to-do list' => 'بناء قائمة مهام',
        'Promises' => 'الوعود (Promises)', 'async and await' => 'async وawait', 'JavaScript summary notes' => 'ملخص JavaScript',
        // Laravel
        'Installing Laravel' => 'تثبيت Laravel', 'Routes and controllers' => 'المسارات والمتحكمات', 'Blade templates' => 'قوالب Blade',
        'Migrations' => 'ملفات الترحيل', 'Eloquent models' => 'نماذج Eloquent', 'Relationships' => 'العلاقات',
        'Authentication' => 'تسجيل الدخول والمصادقة', 'Validation' => 'التحقق من البيانات', 'File uploads' => 'رفع الملفات',
        'Testing your app' => 'اختبار تطبيقك', 'Deployment checklist' => 'قائمة النشر', 'Laravel cheat sheet' => 'ملخص Laravel',
        // React
        'Why React?' => 'لماذا React؟', 'Components and JSX' => 'المكونات وJSX', 'Props' => 'الخصائص (Props)',
        'useState' => 'useState', 'useEffect' => 'useEffect', 'Forms in React' => 'النماذج في React',
        'Planning the app' => 'تخطيط التطبيق', 'Building the app' => 'بناء التطبيق', 'React hooks reference' => 'مرجع خطافات React',
        // Flutter
        'Setting up Flutter' => 'تجهيز Flutter', 'Dart in one hour' => 'Dart في ساعة', 'Your first app' => 'تطبيقك الأول',
        'Rows, columns and stacks' => 'الصفوف والأعمدة والطبقات', 'Lists and grids' => 'القوائم والشبكات', 'Navigation' => 'التنقل',
        'State management basics' => 'أساسيات إدارة الحالة', 'Saving data with SQLite' => 'حفظ البيانات بـ SQLite', 'Flutter widget catalog' => 'دليل عناصر Flutter',
        // Kotlin
        'Kotlin basics' => 'أساسيات Kotlin', 'Classes and null safety' => 'الأصناف والأمان من القيم الفارغة', 'Collections' => 'المجموعات',
        'Composable functions' => 'الدوال القابلة للتركيب', 'Layouts and modifiers' => 'التخطيطات والمعدِّلات', 'State in Compose' => 'الحالة في Compose',
        'Retrofit setup' => 'إعداد Retrofit', 'Showing API data' => 'عرض بيانات API', 'Android Studio shortcuts' => 'اختصارات Android Studio',
        // Swift
        'Swift basics' => 'أساسيات Swift', 'Optionals' => 'القيم الاختيارية', 'Structs and classes' => 'الهياكل والأصناف',
        'Views and modifiers' => 'العروض والمعدِّلات', 'Lists and navigation' => 'القوائم والتنقل', 'Data flow' => 'تدفق البيانات',
        'Testing on a device' => 'التجربة على جهاز حقيقي', 'App Store submission' => 'الرفع إلى App Store', 'SwiftUI reference' => 'مرجع SwiftUI',
        // Ethical hacking
        'What is ethical hacking?' => 'ما هو الاختراق الأخلاقي؟', 'Setting up a safe lab' => 'تجهيز معمل آمن', 'Laws and ethics' => 'القوانين والأخلاقيات',
        'Information gathering' => 'جمع المعلومات', 'Port scanning with Nmap' => 'فحص المنافذ بـ Nmap', 'Finding services' => 'اكتشاف الخدمات',
        'OWASP Top 10' => 'قائمة OWASP لأخطر 10 ثغرات', 'SQL injection and XSS' => 'حقن SQL وXSS', 'Report template' => 'نموذج التقرير',
        // Network security
        'Threats and attacks' => 'التهديدات والهجمات', 'Firewalls' => 'الجدران النارية', 'VPNs' => 'الشبكات الافتراضية الخاصة',
        'Logs and SIEM' => 'السجلات وSIEM', 'Intrusion detection' => 'كشف التسلل', 'Wireshark basics' => 'أساسيات Wireshark',
        'Incident response plan' => 'خطة الاستجابة للحوادث', 'Case study' => 'دراسة حالة', 'Security checklist' => 'قائمة التحقق الأمني',
        // Data science
        'Python setup with Jupyter' => 'تجهيز بايثون مع Jupyter', 'Python basics' => 'أساسيات بايثون', 'Working with files' => 'التعامل مع الملفات',
        'DataFrames' => 'إطارات البيانات (DataFrames)', 'Cleaning data' => 'تنظيف البيانات', 'Grouping and joining' => 'التجميع والدمج',
        'Charts with Matplotlib' => 'الرسوم البيانية بـ Matplotlib', 'Building a report' => 'بناء تقرير', 'pandas cheat sheet' => 'ملخص pandas',
        // Machine learning
        'What is machine learning?' => 'ما هو تعلّم الآلة؟', 'Types of learning' => 'أنواع التعلّم', 'Preparing data' => 'تجهيز البيانات',
        'Linear regression' => 'الانحدار الخطي', 'Classification' => 'التصنيف', 'Model evaluation' => 'تقييم النموذج',
        'Project: price prediction' => 'مشروع: التنبؤ بالأسعار', 'Next steps in AI' => 'خطواتك التالية في الذكاء الاصطناعي', 'ML glossary' => 'مسرد تعلّم الآلة',
        // Linux
        'Why the command line?' => 'لماذا سطر الأوامر؟', 'Moving around' => 'التنقل بين المجلدات', 'Users and permissions' => 'المستخدمون والصلاحيات',
        'Packages' => 'الحزم', 'Processes' => 'العمليات', 'Shell scripting' => 'كتابة سكربتات Shell', 'Cron jobs' => 'المهام المجدولة (Cron)', 'Command reference' => 'مرجع الأوامر',
        // Networks
        'What is a network?' => 'ما هي الشبكة؟', 'OSI model' => 'نموذج OSI', 'TCP/IP' => 'TCP/IP',
        'IP addresses' => 'عناوين IP', 'Subnetting' => 'تقسيم الشبكات', 'DNS' => 'نظام أسماء النطاقات DNS',
        'ping and traceroute' => 'ping وtraceroute', 'Common problems' => 'المشكلات الشائعة', 'Networking cheat sheet' => 'ملخص الشبكات',
        // Docker
        'Why containers?' => 'لماذا الحاويات؟', 'Images and containers' => 'الصور والحاويات', 'Writing a Dockerfile' => 'كتابة Dockerfile',
        'Docker Compose' => 'Docker Compose', 'Volumes and networks' => 'وحدات التخزين والشبكات', 'A full stack with Compose' => 'تطبيق متكامل بـ Compose',
        'What is CI/CD?' => 'ما هو CI/CD؟', 'A GitHub Actions pipeline' => 'مسار عمل في GitHub Actions', 'Docker cheat sheet' => 'ملخص Docker',
        // Python
        'Installing Python' => 'تثبيت بايثون', 'Variables and input' => 'المتغيرات والإدخال', 'Conditions' => 'الشروط',
        'Loops' => 'الحلقات', 'Lists and dictionaries' => 'القوائم والقواميس', 'Files and errors' => 'الملفات والأخطاء',
        'Classes and objects' => 'الأصناف والكائنات', 'Python summary' => 'ملخص بايثون',
        // Review and draft courses
        'Implicit animations' => 'الحركات الضمنية', 'AnimationController' => 'AnimationController', 'Custom painters' => 'الرسم المخصص',
        'Why Vue?' => 'لماذا Vue؟', 'Your first component' => 'مكوّنك الأول',
        // Interactive lessons
        'Final quiz' => 'الاختبار النهائي',
        'Exercise: count the words' => 'تمرين: عدّ الكلمات',
        'Exercise: sum of two numbers' => 'تمرين: مجموع رقمين',
        'Exercise: filter even numbers' => 'تمرين: تصفية الأرقام الزوجية',
        'Exercise: update state immutably' => 'تمرين: تحديث الحالة دون تعديل الأصل',
    ];

    /** @var array<string, string> */
    private const QUIZ = [
        'What is the best way to learn a new concept?' => 'ما أفضل طريقة لتعلّم مفهوم جديد؟',
        'Read it once' => 'قراءته مرة واحدة',
        'Watch the video twice' => 'مشاهدة الفيديو مرتين',
        'Try the example yourself and change it' => 'تجربة المثال بنفسك وتعديله',
        'Skip to the final project' => 'القفز إلى المشروع النهائي',
        'What should you do first when your code fails?' => 'ما أول شيء تفعله عندما يفشل الكود؟',
        'Start again from zero' => 'البدء من الصفر',
        'Read the error message' => 'قراءة رسالة الخطأ',
        'Copy a full answer' => 'نسخ إجابة كاملة',
        'Ignore it' => 'تجاهله',
        'Why do developers write small tests?' => 'لماذا يكتب المطورون اختبارات صغيرة؟',
        'To make the code longer' => 'لجعل الكود أطول',
        'To check results automatically' => 'للتحقق من النتائج تلقائيًا',
        'Because the editor needs them' => 'لأن المحرر يحتاجها',
        'To slow the app down' => 'لإبطاء التطبيق',
        'Exercise: count the words' => 'تمرين: عدّ الكلمات',
        "Write a function countWords(text) that returns how many words are in the text.\nWords are separated by spaces. An empty text has 0 words." => "اكتب دالة countWords(text) تُرجع عدد الكلمات في النص.\nالكلمات تفصلها مسافات، والنص الفارغ فيه 0 كلمات.",
        'Counts three words' => 'تعدّ ثلاث كلمات',
        'Empty text has no words' => 'النص الفارغ بلا كلمات',
        'Ignores extra spaces' => 'تتجاهل المسافات الزائدة',
        'Which tag creates a link?' => 'أي وسم يُنشئ رابطًا؟',
        'Which element is best for the main navigation?' => 'ما أفضل عنصر لقائمة التنقل الرئيسية؟',
        'Which attribute gives an image alternative text?' => 'أي خاصية تعطي الصورة نصًا بديلًا؟',
        'Which property makes a flex container?' => 'أي خاصية تجعل العنصر حاوية Flex؟',
        'What does the box model include?' => 'ماذا يتضمن نموذج الصندوق؟',
        'Only width and height' => 'العرض والارتفاع فقط',
        'Content, padding, border and margin' => 'المحتوى والحشو والحد والهامش',
        'Margin and color' => 'الهامش واللون',
        'Font and line height' => 'الخط وارتفاع السطر',
        'Which selector targets an element with id "menu"?' => 'أي محدد يستهدف العنصر الذي معرّفه "menu"؟',
        'Which keyword declares a value that cannot be reassigned?' => 'أي كلمة تعرّف قيمة لا يمكن إعادة إسنادها؟',
        'What does [1, 2, 3].map(n => n * 2) return?' => 'ماذا تُرجع [1, 2, 3].map(n => n * 2)؟',
        'What is the type of null in JavaScript?' => 'ما نوع null في JavaScript؟',
        'Which method adds an item to the end of an array?' => 'أي دالة تضيف عنصرًا في نهاية المصفوفة؟',
        'How do you start a function in Python?' => 'كيف تبدأ تعريف دالة في بايثون؟',
        'What does len([1, 2, 3]) return?' => 'ماذا تُرجع len([1, 2, 3])؟',
        'An error' => 'خطأ',
        'Which type is immutable?' => 'أي نوع غير قابل للتعديل؟',
        'Which command creates a model?' => 'أي أمر يُنشئ نموذجًا (Model)؟',
        'Where are web routes defined?' => 'أين تُعرَّف مسارات الويب؟',
        'What is Eloquent?' => 'ما هو Eloquent؟',
        'A template engine' => 'محرك قوالب',
        'The ORM' => 'نظام ربط الكائنات بقاعدة البيانات (ORM)',
        'A queue driver' => 'مشغّل طوابير',
        'A test runner' => 'أداة تشغيل اختبارات',
        // Exercises
        "Write a function sum(a, b) that returns the sum of a and b.\nUse console.log to try it." => "اكتب دالة sum(a, b) تُرجع مجموع a وb.\nاستخدم console.log لتجربتها.",
        'Write a function evens(numbers) that returns a new array with only the even numbers.' => 'اكتب دالة evens(numbers) تُرجع مصفوفة جديدة فيها الأرقام الزوجية فقط.',
        "Write a function addTodo(todos, text) that returns a NEW array with { text, done: false } added at the end.\nDo not change the original array — React needs a new reference." => "اكتب دالة addTodo(todos, text) تُرجع مصفوفة جديدة بإضافة { text, done: false } في نهايتها.\nلا تعدّل المصفوفة الأصلية، فـ React يحتاج مرجعًا جديدًا.",
        'sum(2, 3) is 5' => 'sum(2, 3) يساوي 5',
        'Works with negatives' => 'تعمل مع الأعداد السالبة',
        'Works with zero' => 'تعمل مع الصفر',
        'Keeps even numbers' => 'تُبقي الأرقام الزوجية',
        'Empty array stays empty' => 'المصفوفة الفارغة تبقى فارغة',
        'Does not change the input' => 'لا تعدّل المدخلات',
        'Adds the todo' => 'تضيف المهمة',
        'New todo is not done' => 'المهمة الجديدة غير منجزة',
        'Returns a new array' => 'تُرجع مصفوفة جديدة',
    ];

    private function lessons(): void
    {
        $dictionary = self::courseDictionary();
        $lessonTitles = self::LESSONS + ExtraCourses::arabicLessons();
        $courseTitles = Courses::all()->mapWithKeys(fn (Courses $course) => [$course->id => $dictionary[$course->original('title')]['title'] ?? null]);
        $sections = collect($dictionary)->flatMap(fn (array $course) => $course['sections'])->all();

        $languages = Courses::pluck('language', 'id');

        Content::all()->each(function (Content $lesson) use ($courseTitles, $sections, $languages, $lessonTitles): void {
            $english = $lesson->original('title');
            $title = $lesson->is_section === 'yes' ? ($sections[$english] ?? null) : ($lessonTitles[$english] ?? null);

            if (! $title) {
                return;
            }

            $values = ['title' => $title];

            if ($lesson->is_section !== 'yes') {
                $values['description'] = '<p>في هذا الدرس: '.e($title).'. دوّن ملاحظاتك أثناء التعلّم وجرّب التمرين في النهاية.</p>';
                $values['content'] = match ($lesson->type) {
                    'txt' => $this->lessonText($title, $courseTitles[$lesson->courses_id] ?? '', $languages[$lesson->courses_id] ?? null),
                    'quiz', 'exercise' => $this->translateJson((string) $lesson->original('content')),
                    default => null,
                };
            }

            $lesson->setTranslations(self::LOCALE, $values)->save();
        });
    }

    private function lessonText(string $lessonTitle, string $courseTitle, ?string $language = null): string
    {
        return '<h3>'.e($lessonTitle).'</h3>'
            .'<p>هذا الدرس جزء من دورة <strong>'.e($courseTitle).'</strong>. اقرأه مرة كاملة من البداية للنهاية، ثم ارجع وجرّب كل مثال بنفسك.</p>'
            .'<h4>الأفكار الرئيسية</h4>'
            .'<ul><li>ما هو المفهوم وما المشكلة التي يحلها</li><li>متى تستخدمه، ومتى يكون الحل الأبسط أفضل</li><li>الأخطاء الأكثر شيوعًا عند المبتدئين</li></ul>'
            .'<h4>مثال</h4>'
            .'<p>اقرأ المثال وشغّله، ثم غيّر شيئًا واحدًا في كل مرة وتوقّع النتيجة قبل أن تشغّله من جديد.</p>'
            .SampleCode::block($language)
            .'<blockquote>نصيحة: اكتب ملخصًا قصيرًا في ملاحظاتك. شرح الفكرة بأسلوبك هو أسرع طريقة لتذكّرها.</blockquote>'
            .'<h4>تمرين</h4>'
            .'<p>طبّق ما تعلمته على مثال صغير من عندك وشاركه في التعليقات بالأسفل.</p>';
    }

    /**
     * Translates the readable parts of a quiz or exercise and leaves code untouched.
     */
    private function translateJson(string $json): ?string
    {
        $data = json_decode($json, true);

        if (! is_array($data)) {
            return null;
        }

        $translate = fn (string $text): string => self::QUIZ[$text] ?? self::LESSONS[$text] ?? ExtraCourses::arabicLessons()[$text] ?? $text;

        foreach ($data['questions'] ?? [] as $index => $question) {
            $data['questions'][$index]['question'] = $translate($question['question']);
            $data['questions'][$index]['options'] = array_map($translate, $question['options']);
        }

        if (isset($data['instructions'])) {
            $data['title'] = $translate($data['title'] ?? '');
            $data['instructions'] = $translate($data['instructions']);
            $data['starter'] = str_replace('// your code here', '// اكتب الكود هنا', $data['starter'] ?? '');
            $data['tests'] = array_map(fn (array $test) => ['name' => $translate($test['name'])] + $test, $data['tests'] ?? []);
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /** @var array<string, array{0: string, 1: string, 2: string}> */
    private const PATHS = [
        'Front-end developer' => ['مطوّر واجهات أمامية', 'من أول صفحة HTML إلى تطبيقات React التفاعلية.', 'تعلّم لغات الويب الثلاث، ثم ابنِ واجهات حديثة بـ React. كل دورة تنتهي بمشروع تضيفه إلى معرض أعمالك.'],
        'Back-end developer' => ['مطوّر واجهات خلفية', 'ابنِ تطبيقات ويب وانشرها باستخدام PHP وLaravel.', 'ابدأ بسطر الأوامر، ثم ابنِ تطبيقات كاملة بـ Laravel، ثم انشرها بـ Docker والتكامل المستمر.'],
        'Mobile app developer' => ['مطوّر تطبيقات جوال', 'انشر تطبيقات لأندرويد وiOS.', 'ابدأ بالتطبيقات متعددة المنصات في Flutter، ثم تعلّم الأدوات الأصلية لأندرويد وiOS.'],
        'Cybersecurity analyst' => ['محلل أمن سيبراني', 'افهم الشبكات وتعلّم كيف يفكر المهاجم.', 'تعلّم كيف تعمل الشبكات، واعتد على لينكس، ثم تدرّب على الاختراق الأخلاقي وحماية الشبكات.'],
        'Data scientist' => ['عالم بيانات', 'حلّل البيانات وابنِ أول نماذج تعلّم الآلة.', 'تعلّم بايثون جيدًا، واستخدمها لاستكشاف بيانات حقيقية، ثم درّب نماذج تعلّم الآلة وقيّمها.'],
    ];

    private function paths(): void
    {
        LearningPath::all()->each(function (LearningPath $path): void {
            [$title, $summary, $description] = self::PATHS[$path->original('title')] ?? [null, null, null];

            if ($title) {
                $path->setTranslations(self::LOCALE, compact('title', 'summary', 'description'))->save();
            }
        });
    }

    /** @var array<string, string> */
    private const TESTIMONIALS = [
        'The front-end path gave me a clear order to learn in. I finished four courses and built my first portfolio.' => 'مسار الواجهات الأمامية أعطاني ترتيبًا واضحًا للتعلّم. أنهيت أربع دورات وبنيت أول معرض أعمال لي.',
        'Short lessons that I can finish on the bus. The teacher answered my questions the same day.' => 'دروس قصيرة أنهيها وأنا في الطريق. والمدرّب جاوب على أسئلتي في نفس اليوم.',
        'I tried learning Laravel from videos before and got lost. Building a real project every section made it click.' => 'حاولت أتعلم Laravel من مقاطع متفرقة وضعت. بناء مشروع حقيقي في كل قسم خلّاني أفهمه.',
        'The ethical hacking course is practical from day one. The labs are the best part.' => 'دورة الاختراق الأخلاقي عملية من أول يوم، والمعامل أفضل ما فيها.',
        'I moved from Excel to Python thanks to the data science path. Clear explanations and good exercises.' => 'انتقلت من Excel إلى بايثون بفضل مسار علم البيانات. شرح واضح وتمارين ممتازة.',
        'Great community. Teaching assistants review the projects and give honest feedback.' => 'مجتمع رائع. مساعدو التدريس يراجعون المشاريع ويعطون ملاحظات صادقة.',
        'I like that the site remembers where I stopped, so I always know what to do next.' => 'يعجبني أن الموقع يتذكر أين توقفت، فأعرف دائمًا خطوتي التالية.',
        'Flutter course was exactly what I needed to publish my first app.' => 'دورة Flutter كانت بالضبط ما احتجته لنشر أول تطبيق لي.',
    ];

    private function testimonials(): void
    {
        Testimonial::all()->each(function (Testimonial $testimonial): void {
            if (isset(self::TESTIMONIALS[$testimonial->original('body')])) {
                $testimonial->setTranslations(self::LOCALE, ['body' => self::TESTIMONIALS[$testimonial->original('body')]])->save();
            }
        });
    }

    /** @var array<string, string> */
    private const COMMENTS = [
        'Very clear explanation, thank you!' => 'شرح واضح جدًا، شكرًا لك!',
        'This finally made sense to me after this lesson.' => 'أخيرًا فهمت الفكرة بعد هذا الدرس.',
        'Could you add more examples on this part?' => 'ممكن تضيف أمثلة أكثر على هذا الجزء؟',
        'Great lesson. The exercise at the end was really helpful.' => 'درس رائع، والتمرين في النهاية كان مفيدًا جدًا.',
        'I got an error when I tried the example, but I fixed it by re-reading the second step.' => 'ظهر لي خطأ لما جربت المثال، وحليته لما رجعت للخطوة الثانية.',
        'Short and to the point, I like this style.' => 'مختصر ومباشر، يعجبني هذا الأسلوب.',
        'Is there a way to do this without the extra library?' => 'هل فيه طريقة لعمل هذا بدون المكتبة الإضافية؟',
        'Thanks! I used this in my graduation project.' => 'شكرًا! استخدمت هذا في مشروع تخرجي.',
        'The pace is perfect for beginners.' => 'السرعة مناسبة جدًا للمبتدئين.',
        'Please make a follow-up lesson on the advanced part.' => 'نتمنى درسًا إضافيًا عن الجزء المتقدم.',
        'I watched it twice and took notes, excellent content.' => 'شاهدته مرتين ودوّنت ملاحظات، محتوى ممتاز.',
        'The real-world example helped a lot.' => 'المثال الواقعي ساعدني كثيرًا.',
        'Good question! Check the second half of the video, I explain it with an example there.' => 'سؤال جميل! شاهد النصف الثاني من الفيديو، شرحتها هناك بمثال.',
        'You are right — I will add another example to the lesson notes.' => 'معك حق، سأضيف مثالًا آخر في ملاحظات الدرس.',
        'Make sure you saved the file and refreshed the page. If it still fails, share your code here.' => 'تأكد أنك حفظت الملف وحدّثت الصفحة. إذا استمرت المشكلة شارك الكود هنا.',
        'Good question — I covered this in the next lesson, take a look.' => 'سؤال جميل، شرحت هذا في الدرس التالي، اطّلع عليه.',
        'Thank you, glad it helped!' => 'شكرًا لك، سعيد أنه أفادك!',
        'Should I use <section> or <div> for the cards on my portfolio?' => 'هل أستخدم <section> أو <div> للبطاقات في معرض أعمالي؟',
        'Use <section> when the block has its own heading, otherwise <div> is fine. Your portfolio cards can be <article>.' => 'استخدمي <section> إذا كان للجزء عنوان خاص به، وإلا فـ <div> مناسب. وبطاقات معرض الأعمال يمكن أن تكون <article>.',
        'Why does my flex container not wrap on small screens?' => 'لماذا لا تنزل عناصر الـ flex لسطر جديد في الشاشات الصغيرة؟',
        'Add flex-wrap: wrap to the container. By default flex items stay on one line.' => 'أضيفي flex-wrap: wrap للحاوية. العناصر تبقى افتراضيًا في سطر واحد.',
        'That fixed it, thank you!' => 'تم الحل، شكرًا لك!',
        'What is the difference between == and === ? Which one should I use?' => 'ما الفرق بين == و=== ؟ وأيهما أستخدم؟',
        'Can I put a link inside a heading?' => 'هل يمكن وضع رابط داخل عنوان؟',
        'Is rem better than px for font sizes?' => 'هل rem أفضل من px لأحجام الخطوط؟',
        'php artisan migrate says "could not find driver". What should I install?' => 'الأمر php artisan migrate يعطيني "could not find driver". ماذا أثبّت؟',
        'Which editor are you using in the video?' => 'أي محرر تستخدم في الفيديو؟',
        'Does this work the same way on Windows and Mac?' => 'هل يعمل هذا بنفس الطريقة على ويندوز وماك؟',
        'I did not understand the last step. Can you explain it again?' => 'لم أفهم الخطوة الأخيرة، ممكن تشرحها مرة ثانية؟',
        'Is this used a lot in real companies?' => 'هل هذا مستخدم كثيرًا في الشركات؟',
        'How long did it take you to learn this?' => 'كم أخذ منك وقت لتتعلم هذا؟',
        'Can we get the slides for this lesson?' => 'ممكن نحصل على عرض الشرائح لهذا الدرس؟',
        'What is the best way to practice this after the course?' => 'ما أفضل طريقة للتدرّب على هذا بعد الدورة؟',
        'I tried it on my own project and it worked!' => 'جربته في مشروعي الخاص ونجح!',
        'Is this topic important for job interviews?' => 'هل هذا الموضوع مهم في مقابلات العمل؟',
        'The PDF summary is really useful, thank you.' => 'ملخص الـ PDF مفيد جدًا، شكرًا لك.',
        'Yes, it is used a lot. Most job interviews ask about it, so practice the exercise twice.' => 'نعم، مستخدم كثيرًا وأغلب المقابلات تسأل عنه، فتدرّب على التمرين مرتين.',
        'Build a small project with it this week. That is the fastest way to make it stick.' => 'ابنِ مشروعًا صغيرًا به هذا الأسبوع، فهي أسرع طريقة لترسيخه.',
        'It works the same on every system. Only the install step is a little different.' => 'يعمل بنفس الطريقة على كل الأنظمة، فقط خطوة التثبيت تختلف قليلًا.',
        'I had the same problem. Restarting the server fixed it for me.' => 'واجهت نفس المشكلة، وحلّها عندي إعادة تشغيل الخادم.',
        'Watch the part at the middle of the video again, it is explained there.' => 'أعد مشاهدة منتصف الفيديو، الشرح موجود هناك.',
        'Same question here!' => 'نفس سؤالي!',
        'I use VS Code, it works well for this.' => 'أستخدم VS Code وهو مناسب جدًا لهذا.',
    ];

    private function comments(): void
    {
        Comments::all()->each(function (Comments $comment): void {
            $raw = (string) $comment->original('comment');
            $plain = trim(html_entity_decode(strip_tags($raw)));
            $arabic = self::COMMENTS[$plain] ?? self::COMMENTS[$raw] ?? null;

            if ($arabic) {
                $comment->setTranslations(self::LOCALE, ['comment' => str_starts_with($raw, '<p>') ? '<p>'.e($arabic).'</p>' : $arabic])->save();
            }
        });
    }

    /** @var array<string, array{0: string, 1: string}> */
    private const PROJECTS = [
        'Personal Portfolio Website' => ['موقع معرض أعمال شخصي', 'معرض أعمال متجاوب فيه عرض للمشاريع ونموذج تواصل ووضع ليلي.'],
        'Task Manager App' => ['تطبيق إدارة المهام', 'تطبيق مهام فيه تصنيفات ومواعيد تسليم وترتيب بالسحب والإفلات.'],
        'Online Bookstore' => ['متجر كتب إلكتروني', 'متجر إلكتروني فيه سلة مشتريات ودفع ولوحة تحكم للإدارة.'],
        'Weather Dashboard' => ['لوحة الطقس', 'تعرض توقعات الطقس لأي مدينة مع رسوم بيانية للحرارة والأمطار.'],
        'Expense Tracker' => ['متتبع المصاريف', 'تتبّع الدخل والمصاريف مع تقارير شهرية ورسوم بيانية.'],
        'Recipe Finder' => ['باحث الوصفات', 'ابحث عن وصفات بالمكونات الموجودة عندك في البيت.'],
        'Chat Application' => ['تطبيق محادثة', 'غرف محادثة فورية مع مؤشر الكتابة وحالة الاتصال.'],
        'Network Scanner' => ['فاحص الشبكة', 'أداة سطر أوامر تكتشف الأجهزة في الشبكة المحلية.'],
        'Movie Recommender' => ['مقترح الأفلام', 'يقترح أفلامًا بناءً على تقييماتك السابقة.'],
        'Fitness Tracker' => ['متتبع اللياقة', 'سجّل تمارينك وشاهد تقدمك أسبوعًا بعد أسبوع.'],
        'Blog Platform' => ['منصة تدوين', 'مدونة متعددة الكتّاب فيها وسوم وتعليقات وبحث.'],
        'Password Strength Checker' => ['فاحص قوة كلمة المرور', 'يقيّم كلمات المرور ويشرح كيف تجعلها أقوى.'],
    ];

    /** @var array<string, string> */
    private const ARTICLES = [
        '10 CSS Tricks Every Beginner Should Know' => '10 حيل في CSS يحتاجها كل مبتدئ',
        'How I Built My First Laravel API' => 'كيف بنيت أول API لي بـ Laravel',
        'Understanding JavaScript Promises in Plain English' => 'فهم الوعود في JavaScript بلغة بسيطة',
        'Flutter vs React Native: My Experience' => 'Flutter أم React Native: تجربتي',
        'Why Every Developer Should Learn Git' => 'لماذا يجب على كل مطوّر تعلّم Git',
        'A Gentle Introduction to Machine Learning' => 'مقدمة لطيفة في تعلّم الآلة',
        'Protecting Your Web App from XSS' => 'حماية تطبيق الويب من هجمات XSS',
        'Linux Commands I Use Every Day' => 'أوامر لينكس التي أستخدمها كل يوم',
        'Docker for Absolute Beginners' => 'Docker للمبتدئين تمامًا',
        'How to Stay Motivated While Learning to Code' => 'كيف تحافظ على حماسك أثناء تعلّم البرمجة',
    ];

    /** @var array<string, array{0: string, 1: string}> */
    private const REPORTS = [
        'The video in the second lesson does not load on my phone' => ['فيديو الدرس الثاني لا يعمل على جوالي', 'فيديو الدرس الثاني لا يعمل على جوالي. جربت تحديث الصفحة واستخدام متصفح آخر.'],
        'Typo in the CSS Fundamentals course description' => ['خطأ إملائي في وصف دورة أساسيات CSS', 'خطأ إملائي في وصف دورة أساسيات CSS. جربت تحديث الصفحة واستخدام متصفح آخر.'],
        'Please add Arabic subtitles to the videos' => ['أرجو إضافة ترجمة عربية للفيديوهات', 'أرجو إضافة ترجمة عربية للفيديوهات، فهي تساعد كثيرًا في الفهم.'],
        'The quiz timer does not show on mobile' => ['مؤقت الاختبار لا يظهر على الجوال', 'في جوالي صفحة الاختبار تخفي زر الإرسال خلف لوحة المفاتيح.'],
    ];

    /** @var array<string, string> */
    private const NOTES = [
        'Review this lesson again before the project. Practice the example with my own data.' => 'أراجع هذا الدرس قبل المشروع، وأطبّق المثال على بياناتي.',
        'Flexbox: justify-content is the main axis, align-items is the cross axis.' => 'Flexbox: الخاصية justify-content للمحور الرئيسي، وalign-items للمحور العرضي.',
        'const for values that never change, let for the rest. Avoid var.' => 'const للقيم الثابتة، وlet لغيرها. وتجنّب var.',
        'Run php artisan serve, then open http://localhost:8000' => 'شغّل php artisan serve، ثم افتح http://localhost:8000',
    ];

    private function studentWork(): void
    {
        Projects::all()->each(function (Projects $project): void {
            [$name, $description] = self::PROJECTS[$project->original('name')] ?? [null, null];

            if ($name) {
                $project->setTranslations(self::LOCALE, [
                    'name' => $name,
                    'description' => '<p>'.e($description).'</p><p>بنيته أثناء متابعة الدورة. ملاحظاتكم مرحّب بها!</p>',
                ])->save();
            }
        });

        Articles::with('user')->get()->each(function (Articles $article): void {
            $title = self::ARTICLES[$article->original('title')] ?? null;

            if (! $title) {
                return;
            }

            app()->setLocale(self::LOCALE);
            $author = $article->user ? $article->user->first_name.' '.$article->user->last_name : null;
            app()->setLocale('en');

            $article->setTranslations(self::LOCALE, [
                'title' => $title,
                'name' => $author,
                'article' => '<p>'.e($title).': في هذا المقال أشارككم ما تعلمته والأخطاء التي وقعت فيها.</p>'
                    .'<h3>المشكلة</h3><p>عندما بدأت لم أجد شرحًا بسيطًا، فكتبت الشرح الذي تمنيت أن أجده.</p>'
                    .'<h3>ما الذي نجح معي</h3><ul><li>ابدأ بمثال صغير</li><li>غيّر شيئًا واحدًا في كل مرة</li><li>دوّن ما تتعلمه</li></ul>'
                    .'<h3>الخلاصة</h3><p>تدرّب قليلًا كل يوم. الاستمرار أهم من الاندفاع.</p>',
            ])->save();
        });

        Report::all()->each(function (Report $report): void {
            [$title, $description] = self::REPORTS[$report->original('title')] ?? [null, null];

            if ($title) {
                $report->setTranslations(self::LOCALE, compact('title', 'description'))->save();
            }
        });

        $replies = [
            'Thanks Sara. We moved the submit button above the keyboard. Could you try again and tell us if it works?' => 'شكرًا يا سارة. نقلنا زر الإرسال فوق لوحة المفاتيح. هل يمكنك المحاولة مرة أخرى وإخبارنا إن كان يعمل؟',
            'Fixed, thank you for letting us know.' => 'تم الإصلاح، شكرًا لإبلاغنا.',
        ];
        ReportMessage::all()->each(function (ReportMessage $message) use ($replies): void {
            if (isset($replies[$message->original('body')])) {
                $message->setTranslations(self::LOCALE, ['body' => $replies[$message->original('body')]])->save();
            }
        });

        Note::all()->each(function (Note $note): void {
            if (isset(self::NOTES[$note->original('note')])) {
                $note->setTranslations(self::LOCALE, ['note' => self::NOTES[$note->original('note')]])->save();
            }
        });
    }

    /** @var array<string, string> */
    private const SUBMISSIONS = [
        'Personal portfolio page' => 'صفحة معرض أعمال شخصية',
        'Responsive landing page' => 'صفحة هبوط متجاوبة',
        'To-do list app' => 'تطبيق قائمة المهام',
        'Restaurant menu page' => 'صفحة قائمة مطعم',
        'Travel blog homepage' => 'الصفحة الرئيسية لمدونة سفر',
        'Pricing table with Flexbox' => 'جدول أسعار بـ Flexbox',
        'Final portfolio project' => 'مشروع التخرج لمعرض الأعمال',
        'My first full page. I used semantic elements for every section.' => 'أول صفحة كاملة لي. استخدمت عناصر دلالية لكل قسم.',
        'Saves tasks in localStorage.' => 'يحفظ المهام في localStorage.',
        'Please check the mobile layout.' => 'أرجو مراجعة التصميم على الجوال.',
        "Great structure and clean semantic HTML.\nNext time add alt text to the gallery images." => "هيكلة ممتازة وHTML دلالي نظيف.\nفي المرة القادمة أضيفي نصًا بديلًا لصور المعرض.",
        'The layout breaks below 400px. Use flex-wrap on the feature cards and try again.' => 'التصميم ينكسر تحت 400px. استخدمي flex-wrap لبطاقات المميزات وأعيدي المحاولة.',
        'Solid work. Clean code and a clear README.' => 'عمل متقن. كود نظيف وملف README واضح.',
        'Nice use of tables for the menu. Add a caption for screen readers.' => 'استخدام جميل للجداول في القائمة. أضف عنوانًا (caption) لقارئات الشاشة.',
    ];

    private function submissions(): void
    {
        ProjectSubmission::all()->each(function (ProjectSubmission $submission): void {
            $title = $submission->original('title');
            $miniProject = str_ends_with((string) $title, ' mini project') ? (self::COURSES[substr($title, 0, -13)]['title'] ?? null) : null;

            $submission->setTranslations(self::LOCALE, [
                'title' => self::SUBMISSIONS[$title] ?? ($miniProject ? 'مشروع '.$miniProject.' المصغّر' : null),
                'notes' => self::SUBMISSIONS[$submission->original('notes') ?? ''] ?? null,
                'feedback' => self::SUBMISSIONS[$submission->original('feedback') ?? ''] ?? null,
            ])->save();
        });
    }
}
