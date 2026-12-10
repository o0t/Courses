<?php

namespace Database\Seeders;

/**
 * More demo courses, each written once in English and Arabic so both seeders read the same source.
 * Every course has three sections of three lessons; the seeders add a quiz and a code exercise.
 */
class ExtraCourses
{
    /**
     * teacher: index in DemoSeeder's teachers list.
     *
     * @var list<array{title: array{0: string, 1: string}, photo: string, tag: string, level: string, teacher: int, language: string, price?: int, summary: array{0: string, 1: string}, learn: list<array{0: string, 1: string}>, sections: list<array{0: string, 1: string, 2: list<array{0: string, 1: string}>}>}>
     */
    private const COURSES = [
        [
            'title' => ['Node.js REST APIs', 'بناء واجهات REST بـ Node.js'], 'photo' => 'node_api.png', 'tag' => 'Web development', 'level' => 'intermediate', 'teacher' => 0, 'language' => 'JavaScript',
            'summary' => ['Design and build fast REST APIs with Node.js and Express, from routing to authentication.', 'صمّم وابنِ واجهات REST سريعة بـ Node.js وExpress، من التوجيه حتى المصادقة.'],
            'learn' => [['Create an Express server', 'إنشاء خادم Express'], ['Design clean REST routes', 'تصميم مسارات REST واضحة'], ['Validate input and handle errors', 'التحقق من المدخلات ومعالجة الأخطاء'], ['Protect routes with JWT', 'حماية المسارات بـ JWT']],
            'sections' => [
                ['Express basics', 'أساسيات Express', [['Installing Node.js and npm', 'تثبيت Node.js وnpm'], ['Your first Express server', 'أول خادم Express'], ['Routes and parameters', 'المسارات والمعاملات']]],
                ['Working with data', 'التعامل مع البيانات', [['Reading JSON bodies', 'قراءة بيانات JSON'], ['Validation with Zod', 'التحقق باستخدام Zod'], ['Error handling middleware', 'وسيط معالجة الأخطاء']]],
                ['Security and deployment', 'الأمان والنشر', [['JWT authentication', 'المصادقة بـ JWT'], ['Rate limiting', 'تحديد معدل الطلبات'], ['Deploying the API', 'نشر الواجهة']]],
            ],
        ],
        [
            'title' => ['Tailwind CSS in Practice', 'Tailwind CSS عمليًا'], 'photo' => 'tailwind-css.png', 'tag' => 'Web development', 'level' => 'beginner', 'teacher' => 0, 'language' => 'CSS',
            'summary' => ['Build modern, responsive interfaces quickly with utility classes and a consistent design system.', 'ابنِ واجهات حديثة ومتجاوبة بسرعة باستخدام الأصناف الجاهزة ونظام تصميم متّسق.'],
            'learn' => [['Think in utility classes', 'التفكير بالأصناف الجاهزة'], ['Build responsive layouts', 'بناء تخطيطات متجاوبة'], ['Add dark mode', 'إضافة الوضع الداكن'], ['Customize the theme', 'تخصيص الألوان والخطوط']],
            'sections' => [
                ['Getting started', 'البداية', [['Why utility-first CSS', 'لماذا CSS المعتمدة على الأصناف'], ['Installing Tailwind', 'تثبيت Tailwind'], ['Spacing, colors and type', 'المسافات والألوان والخطوط']]],
                ['Layouts', 'التخطيطات', [['Flex and grid utilities', 'أصناف Flex وGrid'], ['Responsive breakpoints', 'نقاط التجاوب'], ['Building a landing page', 'بناء صفحة هبوط']]],
                ['Going further', 'خطوة أبعد', [['Dark mode', 'الوضع الداكن'], ['Reusable components', 'مكونات قابلة لإعادة الاستخدام'], ['Customizing the theme', 'تخصيص السمة']]],
            ],
        ],
        [
            'title' => ['MySQL for Developers', 'MySQL للمطورين'], 'photo' => 'mysql.png', 'tag' => 'Data science', 'level' => 'beginner', 'teacher' => 5, 'language' => 'SQL',
            'summary' => ['Store and query data with confidence: tables, joins, indexes and transactions.', 'خزّن البيانات واستعلم عنها بثقة: الجداول، والربط، والفهارس، والمعاملات.'],
            'learn' => [['Design tables and keys', 'تصميم الجداول والمفاتيح'], ['Write SELECT queries with joins', 'كتابة استعلامات SELECT مع الربط'], ['Speed up queries with indexes', 'تسريع الاستعلامات بالفهارس'], ['Keep data safe with transactions', 'حماية البيانات بالمعاملات']],
            'sections' => [
                ['SQL basics', 'أساسيات SQL', [['Tables, rows and columns', 'الجداول والصفوف والأعمدة'], ['SELECT and WHERE', 'SELECT وWHERE'], ['Sorting and limiting', 'الترتيب وتحديد العدد']]],
                ['Relationships', 'العلاقات', [['Primary and foreign keys', 'المفاتيح الأساسية والأجنبية'], ['INNER and LEFT JOIN', 'الربط INNER وLEFT'], ['Grouping and aggregates', 'التجميع والدوال الإحصائية']]],
                ['Performance', 'الأداء', [['How indexes work', 'كيف تعمل الفهارس'], ['Reading EXPLAIN', 'قراءة EXPLAIN'], ['Transactions', 'المعاملات']]],
            ],
        ],
        [
            'title' => ['MongoDB Essentials', 'أساسيات MongoDB'], 'photo' => 'mongodb.png', 'tag' => 'Web development', 'level' => 'intermediate', 'teacher' => 5, 'language' => 'JavaScript',
            'summary' => ['Model flexible data with documents, write queries and aggregations, and connect MongoDB to your app.', 'صمّم بيانات مرنة بالمستندات، واكتب الاستعلامات والتجميعات، واربط MongoDB بتطبيقك.'],
            'learn' => [['Model data as documents', 'تمثيل البيانات كمستندات'], ['Query and update collections', 'الاستعلام عن المجموعات وتحديثها'], ['Use the aggregation pipeline', 'استخدام مسار التجميع'], ['Connect from Node.js', 'الاتصال من Node.js']],
            'sections' => [
                ['Documents', 'المستندات', [['Documents and collections', 'المستندات والمجموعات'], ['CRUD operations', 'عمليات الإنشاء والقراءة والتعديل والحذف'], ['Query operators', 'معاملات الاستعلام']]],
                ['Data modeling', 'نمذجة البيانات', [['Embedding or referencing', 'التضمين أو الإشارة'], ['Indexes in MongoDB', 'الفهارس في MongoDB'], ['Schema validation', 'التحقق من البنية']]],
                ['Aggregation', 'التجميع', [['The aggregation pipeline', 'مسار التجميع'], ['Grouping and sorting', 'التجميع والترتيب'], ['MongoDB with Node.js', 'MongoDB مع Node.js']]],
            ],
        ],
        [
            'title' => ['Django Web Apps', 'تطبيقات الويب بـ Django'], 'photo' => 'django.png', 'tag' => 'Web development', 'level' => 'intermediate', 'teacher' => 3, 'language' => 'Python',
            'summary' => ['Build complete web applications in Python with Django: models, views, templates and the admin.', 'ابنِ تطبيقات ويب متكاملة ببايثون باستخدام Django: النماذج، والعروض، والقوالب، ولوحة الإدارة.'],
            'learn' => [['Start a Django project', 'إنشاء مشروع Django'], ['Define models and migrations', 'تعريف النماذج والترحيلات'], ['Render templates', 'عرض القوالب'], ['Use the Django admin', 'استخدام لوحة إدارة Django']],
            'sections' => [
                ['First steps', 'الخطوات الأولى', [['Projects and apps', 'المشاريع والتطبيقات'], ['URLs and views', 'الروابط والعروض'], ['Templates', 'القوالب']]],
                ['Data', 'البيانات', [['Models and migrations', 'النماذج والترحيلات'], ['The Django ORM', 'ORM في Django'], ['The admin site', 'لوحة الإدارة']]],
                ['Users and forms', 'المستخدمون والنماذج', [['Forms and validation', 'النماذج والتحقق'], ['Login and permissions', 'تسجيل الدخول والصلاحيات'], ['Deploying Django', 'نشر Django']]],
            ],
        ],
        [
            'title' => ['Jetpack Compose UI', 'واجهات Jetpack Compose'], 'photo' => 'jetpack_compose.png', 'tag' => 'Mobile app development', 'level' => 'intermediate', 'teacher' => 1, 'language' => 'Kotlin',
            'summary' => ['Build native Android interfaces with Kotlin and Jetpack Compose, the modern declarative toolkit.', 'ابنِ واجهات أندرويد أصلية بلغة Kotlin وJetpack Compose، أداة الواجهات التصريحية الحديثة.'],
            'learn' => [['Write composable functions', 'كتابة الدوال القابلة للتركيب'], ['Manage state', 'إدارة الحالة'], ['Build lists and navigation', 'بناء القوائم والتنقل'], ['Theme your app with Material 3', 'تنسيق التطبيق بـ Material 3']],
            'sections' => [
                ['Compose basics', 'أساسيات Compose', [['Composable functions', 'الدوال القابلة للتركيب'], ['Layouts: Row, Column and Box', 'التخطيطات: Row وColumn وBox'], ['Modifiers', 'المعدِّلات']]],
                ['State', 'الحالة', [['remember and mutableStateOf', 'remember وmutableStateOf'], ['State hoisting', 'رفع الحالة'], ['ViewModel with Compose', 'ViewModel مع Compose']]],
                ['Real screens', 'شاشات حقيقية', [['Lazy lists', 'القوائم الكسولة'], ['Navigation', 'التنقل'], ['Material 3 theming', 'تنسيق Material 3']]],
            ],
        ],
        [
            'title' => ['Kubernetes Fundamentals', 'أساسيات Kubernetes'], 'photo' => 'kubernetes.png', 'tag' => 'DevOps', 'level' => 'professional', 'teacher' => 4, 'language' => 'YAML', 'price' => 349,
            'summary' => ['Run containers at scale: pods, deployments, services and configuration on a real cluster.', 'شغّل الحاويات على نطاق واسع: الـ Pods، والنشر، والخدمات، والإعدادات على عنقود حقيقي.'],
            'learn' => [['Understand the cluster architecture', 'فهم بنية العنقود'], ['Deploy and scale apps', 'نشر التطبيقات وتوسيعها'], ['Expose apps with services and ingress', 'إتاحة التطبيقات بالخدمات وIngress'], ['Manage config and secrets', 'إدارة الإعدادات والأسرار']],
            'sections' => [
                ['Cluster basics', 'أساسيات العنقود', [['Why Kubernetes', 'لماذا Kubernetes'], ['Pods and nodes', 'الـ Pods والعُقد'], ['kubectl essentials', 'أساسيات kubectl']]],
                ['Workloads', 'أحمال العمل', [['Deployments and ReplicaSets', 'النشر وReplicaSets'], ['Services and ingress', 'الخدمات وIngress'], ['Rolling updates', 'التحديثات التدريجية']]],
                ['Configuration', 'الإعدادات', [['ConfigMaps and Secrets', 'ConfigMaps والأسرار'], ['Persistent volumes', 'وحدات التخزين الدائمة'], ['Helm charts', 'مخططات Helm']]],
            ],
        ],
        [
            'title' => ['Cloud Computing Basics', 'أساسيات الحوسبة السحابية'], 'photo' => 'cloud_computing.png', 'tag' => 'DevOps', 'level' => 'beginner', 'teacher' => 4, 'language' => 'Bash',
            'summary' => ['Understand the cloud: servers, storage, networking and pricing, with hands-on examples.', 'افهم السحابة: الخوادم، والتخزين، والشبكات، والتسعير، مع أمثلة عملية.'],
            'learn' => [['Explain IaaS, PaaS and SaaS', 'شرح IaaS وPaaS وSaaS'], ['Launch a virtual server', 'تشغيل خادم افتراضي'], ['Store files in object storage', 'تخزين الملفات في التخزين الكائني'], ['Estimate cloud costs', 'تقدير تكاليف السحابة']],
            'sections' => [
                ['Cloud concepts', 'مفاهيم السحابة', [['What the cloud is', 'ما هي السحابة'], ['IaaS, PaaS and SaaS', 'IaaS وPaaS وSaaS'], ['Regions and availability zones', 'المناطق ومناطق التوفر']]],
                ['Core services', 'الخدمات الأساسية', [['Virtual machines', 'الأجهزة الافتراضية'], ['Object storage and S3', 'التخزين الكائني وS3'], ['Managed databases', 'قواعد البيانات المُدارة']]],
                ['Running in the cloud', 'التشغيل في السحابة', [['Networking and security groups', 'الشبكات ومجموعات الأمان'], ['Monitoring and alerts', 'المراقبة والتنبيهات'], ['Keeping costs low', 'تقليل التكاليف']]],
            ],
        ],
        [
            'title' => ['Penetration Testing Lab', 'مختبر اختبار الاختراق'], 'photo' => 'penetration_testing.png', 'tag' => 'Cybersecurity', 'level' => 'professional', 'teacher' => 2, 'language' => 'Bash', 'price' => 229,
            'summary' => ['Plan and run a professional penetration test in a safe lab, from reconnaissance to the final report.', 'خطّط ونفّذ اختبار اختراق احترافيًا في بيئة آمنة، من جمع المعلومات حتى التقرير النهائي.'],
            'learn' => [['Scope a test legally', 'تحديد نطاق الاختبار قانونيًا'], ['Find services and weaknesses', 'اكتشاف الخدمات ونقاط الضعف'], ['Exploit common web flaws', 'استغلال ثغرات الويب الشائعة'], ['Write a clear report', 'كتابة تقرير واضح']],
            'sections' => [
                ['Planning', 'التخطيط', [['Rules of engagement', 'قواعد الاشتباك'], ['Building a safe lab', 'بناء مختبر آمن'], ['Reconnaissance', 'جمع المعلومات']]],
                ['Testing', 'الاختبار', [['Scanning with Nmap', 'الفحص بـ Nmap'], ['Web application testing', 'اختبار تطبيقات الويب'], ['Privilege escalation', 'رفع الصلاحيات']]],
                ['Reporting', 'التقارير', [['Rating the risk', 'تقييم الخطورة'], ['Writing the report', 'كتابة التقرير'], ['Retesting fixes', 'إعادة اختبار الإصلاحات']]],
            ],
        ],
        [
            'title' => ['Incident Response', 'الاستجابة للحوادث الأمنية'], 'photo' => 'incident_response.png', 'tag' => 'Cybersecurity', 'level' => 'intermediate', 'teacher' => 2, 'language' => 'Bash',
            'summary' => ['Detect, contain and recover from security incidents with a clear, repeatable process.', 'اكتشف الحوادث الأمنية واحتوِها وتعافَ منها بعملية واضحة قابلة للتكرار.'],
            'learn' => [['Prepare an incident plan', 'إعداد خطة للحوادث'], ['Read logs to find attacks', 'قراءة السجلات لاكتشاف الهجمات'], ['Contain and recover', 'الاحتواء والتعافي'], ['Learn from each incident', 'التعلّم من كل حادثة']],
            'sections' => [
                ['Preparation', 'الاستعداد', [['The incident lifecycle', 'دورة حياة الحادثة'], ['Building the response team', 'بناء فريق الاستجابة'], ['Playbooks', 'أدلة الإجراءات']]],
                ['Detection', 'الاكتشاف', [['Reading logs', 'قراءة السجلات'], ['Signs of compromise', 'مؤشرات الاختراق'], ['Triage', 'فرز الحوادث']]],
                ['Recovery', 'التعافي', [['Containment', 'الاحتواء'], ['Eradication and recovery', 'الإزالة والتعافي'], ['Lessons learned', 'الدروس المستفادة']]],
            ],
        ],
        [
            'title' => ['Deep Learning with TensorFlow', 'التعلّم العميق بـ TensorFlow'], 'photo' => 'tensorflow.png', 'tag' => 'Artificial Intelligence', 'level' => 'professional', 'teacher' => 3, 'language' => 'Python', 'price' => 279,
            'summary' => ['Build and train neural networks for images and text with TensorFlow and Keras.', 'ابنِ الشبكات العصبية ودرّبها على الصور والنصوص باستخدام TensorFlow وKeras.'],
            'learn' => [['Understand neural networks', 'فهم الشبكات العصبية'], ['Train models with Keras', 'تدريب النماذج بـ Keras'], ['Classify images with CNNs', 'تصنيف الصور بالشبكات الالتفافية'], ['Avoid overfitting', 'تجنّب الإفراط في التدريب']],
            'sections' => [
                ['Neural networks', 'الشبكات العصبية', [['Neurons and layers', 'العصبونات والطبقات'], ['Loss and optimizers', 'دالة الخسارة والمُحسِّنات'], ['Your first Keras model', 'أول نموذج Keras']]],
                ['Computer vision', 'رؤية الحاسب', [['Convolutional networks', 'الشبكات الالتفافية'], ['Data augmentation', 'زيادة البيانات'], ['Transfer learning', 'نقل التعلّم']]],
                ['Better models', 'نماذج أفضل', [['Overfitting and dropout', 'الإفراط في التدريب وDropout'], ['Evaluating models', 'تقييم النماذج'], ['Saving and serving models', 'حفظ النماذج وتشغيلها']]],
            ],
        ],
        [
            'title' => ['Natural Language Processing', 'معالجة اللغات الطبيعية'], 'photo' => 'nlp.png', 'tag' => 'Artificial Intelligence', 'level' => 'intermediate', 'teacher' => 3, 'language' => 'Python',
            'summary' => ['Teach computers to work with text: tokenization, embeddings, classification and transformers.', 'علّم الحاسب التعامل مع النصوص: التقطيع، والتضمينات، والتصنيف، ونماذج المحوّلات.'],
            'learn' => [['Clean and tokenize text', 'تنظيف النصوص وتقطيعها'], ['Turn words into vectors', 'تحويل الكلمات إلى متجهات'], ['Classify sentiment', 'تصنيف المشاعر'], ['Use a pretrained transformer', 'استخدام نموذج محوّل مدرّب مسبقًا']],
            'sections' => [
                ['Text basics', 'أساسيات النصوص', [['Tokenization', 'التقطيع'], ['Stop words and stemming', 'كلمات التوقف والتجذير'], ['Bag of words', 'حقيبة الكلمات']]],
                ['Meaning', 'المعنى', [['Word embeddings', 'تضمينات الكلمات'], ['Sentiment analysis', 'تحليل المشاعر'], ['Working with Arabic text', 'التعامل مع النص العربي']]],
                ['Transformers', 'المحوّلات', [['Attention in plain words', 'آلية الانتباه ببساطة'], ['Using pretrained models', 'استخدام النماذج المدرّبة مسبقًا'], ['Building a small chatbot', 'بناء روبوت محادثة صغير']]],
            ],
        ],
        [
            'title' => ['UI and UX Design Principles', 'مبادئ تصميم الواجهات وتجربة المستخدم'], 'photo' => 'ux_ui_design.png', 'tag' => 'Web development', 'level' => 'beginner', 'teacher' => 5, 'language' => 'CSS',
            'summary' => ['Design interfaces people enjoy: research, wireframes, visual hierarchy and usability testing.', 'صمّم واجهات يستمتع بها الناس: البحث، والمخططات الأولية، والتسلسل البصري، واختبار سهولة الاستخدام.'],
            'learn' => [['Understand your users', 'فهم المستخدمين'], ['Sketch wireframes', 'رسم المخططات الأولية'], ['Use color, type and spacing', 'استخدام الألوان والخطوط والمسافات'], ['Test designs with real people', 'اختبار التصاميم مع أشخاص حقيقيين']],
            'sections' => [
                ['Research', 'البحث', [['What UX really means', 'ما معنى تجربة المستخدم'], ['User interviews', 'مقابلات المستخدمين'], ['Personas and journeys', 'الشخصيات ورحلات المستخدم']]],
                ['Design', 'التصميم', [['Wireframes', 'المخططات الأولية'], ['Visual hierarchy', 'التسلسل البصري'], ['Color and typography', 'الألوان والخطوط']]],
                ['Testing', 'الاختبار', [['Prototypes', 'النماذج التفاعلية'], ['Usability testing', 'اختبار سهولة الاستخدام'], ['Accessibility checklist', 'قائمة تحقق إتاحة الوصول']]],
            ],
        ],
        [
            'title' => ['Java Programming', 'البرمجة بلغة Java'], 'photo' => 'java.png', 'tag' => 'Programming languages', 'level' => 'beginner', 'teacher' => 5, 'language' => 'Java',
            'summary' => ['Learn Java from scratch: syntax, object-oriented programming, collections and exceptions.', 'تعلّم Java من الصفر: قواعد اللغة، والبرمجة كائنية التوجه، والمجموعات، والاستثناءات.'],
            'learn' => [['Write and run Java programs', 'كتابة برامج Java وتشغيلها'], ['Use classes and objects', 'استخدام الأصناف والكائنات'], ['Work with lists and maps', 'التعامل مع القوائم والخرائط'], ['Handle errors with exceptions', 'معالجة الأخطاء بالاستثناءات']],
            'sections' => [
                ['Java basics', 'أساسيات Java', [['Installing the JDK', 'تثبيت JDK'], ['Variables and types', 'المتغيرات والأنواع'], ['Conditions and loops', 'الشروط والحلقات']]],
                ['Object-oriented Java', 'Java كائنية التوجه', [['Classes and objects', 'الأصناف والكائنات'], ['Inheritance and interfaces', 'الوراثة والواجهات'], ['Encapsulation', 'التغليف']]],
                ['Core library', 'المكتبة الأساسية', [['Lists and maps', 'القوائم والخرائط'], ['Exceptions', 'الاستثناءات'], ['Streams', 'التدفقات']]],
            ],
        ],
    ];

    /**
     * The new teachers: [first, last, username, email, about, first (ar), last (ar), about (ar)].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string, 6: string, 7: string}>
     */
    public const TEACHERS = [
        ['Hassan', 'Ali', 'hassan', 'hassan@raqeeb.test', 'Cloud architect who has moved dozens of apps to the cloud.', 'حسن', 'علي', 'مهندس حلول سحابية نقل عشرات التطبيقات إلى السحابة.'],
        ['Dana', 'Yousef', 'dana', 'dana@raqeeb.test', 'Product designer and database lover. I teach by building real products.', 'دانة', 'يوسف', 'مصممة منتجات ومحبة لقواعد البيانات. أعلّم من خلال بناء منتجات حقيقية.'],
    ];

    /**
     * Courses in the shape DemoSeeder::catalog() uses.
     *
     * @return list<array<string, mixed>>
     */
    public static function catalog(): array
    {
        return array_map(fn (array $course) => [
            'title' => $course['title'][0],
            'photo' => $course['photo'],
            'tag' => $course['tag'],
            'level' => $course['level'],
            'teacher' => $course['teacher'],
            'summary' => $course['summary'][0],
            'learn' => array_column($course['learn'], 0),
            'sections' => collect($course['sections'])->mapWithKeys(fn (array $section) => [$section[0] => array_column($section[2], 0)])->all(),
        ], self::COURSES);
    }

    /**
     * @return array<string, string>
     */
    public static function languages(): array
    {
        return collect(self::COURSES)->mapWithKeys(fn (array $course) => [$course['title'][0] => $course['language']])->all();
    }

    /**
     * @return array<string, int>
     */
    public static function prices(): array
    {
        return collect(self::COURSES)->filter(fn (array $course) => isset($course['price']))->mapWithKeys(fn (array $course) => [$course['title'][0] => $course['price']])->all();
    }

    /**
     * Courses in the shape ArabicDemoSeeder::COURSES uses.
     *
     * @return array<string, array{title: string, summary: string, learn: list<string>, sections: array<string, string>}>
     */
    public static function arabicCourses(): array
    {
        return collect(self::COURSES)->mapWithKeys(fn (array $course) => [$course['title'][0] => [
            'title' => $course['title'][1],
            'summary' => $course['summary'][1],
            'learn' => array_column($course['learn'], 1),
            'sections' => collect($course['sections'])->mapWithKeys(fn (array $section) => [$section[0] => $section[1]])->all(),
        ]])->all();
    }

    /**
     * Lesson titles, English to Arabic.
     *
     * @return array<string, string>
     */
    public static function arabicLessons(): array
    {
        return collect(self::COURSES)
            ->flatMap(fn (array $course) => collect($course['sections'])->flatMap(fn (array $section) => $section[2]))
            ->mapWithKeys(fn (array $lesson) => [$lesson[0] => $lesson[1]])
            ->all();
    }
}
