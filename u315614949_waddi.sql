-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 31, 2026 at 09:10 AM
-- Server version: 12.3.4-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u315614949_waddi`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(60) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'المدير العام',
  `avatar` varchar(255) DEFAULT 'css/logo.jpeg',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `full_name`, `email`, `password`, `role`, `avatar`, `last_login`, `created_at`) VALUES
(1, 'admin', 'مدير موقع ودّي', 'admin@waddimoving.online', '$2y$10$65HoWwnhyGb45PMc7vKHC.oGqA2iBgCNvEO/CNc25pcoHZvVAfL3i', 'المدير العام', 'css/logo.jpeg', '2026-12-31 09:04:17', '2026-12-31 08:45:48');

-- --------------------------------------------------------

--
-- Table structure for table `articles`
--

CREATE TABLE `articles` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `articles`
--

INSERT INTO `articles` (`id`, `title`, `content`, `image_path`, `image_alt`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'كيف تجهز منزلك في جدة قبل يوم نقل العفش؟', 'يُنصح بفرز الأغراض الشخصية والأوراق المهمة ووضعها في حقيبة منفصلة، وتصوير أسلاك الشاشات والأجهزة قبل فصلها لتسهيل التركيب، مع إبلاغ إدارة المبنى بموعد الشاحنة لتأمين موقف قريب وتسهيل حركة الونش.', 'css/p (13).jpg', 'كيف تجهز منزلك قبل يوم النقل', 1, 1, '2026-12-31 08:45:48'),
(2, 'لماذا التغليف الاحترافي يحافظ على قيمة الأثاث؟', 'الاعتماد على الاسترتش والفقاعات الهوائية والكراتين المقواة يمنع الاحتكاك المباشر بين الأخشاب والزجاج أثناء الطريق، وهو الفارق الحقيقي بين نقلة سليمة وأخرى تسبب خدوشاً مزعجة أو تلفاً في الزوايا.', 'css/p (17).jpg', 'أهمية التغليف متعدد الطبقات للأثاث', 2, 1, '2026-12-31 08:45:48'),
(3, '5 معايير لاختيار أفضل شركة نقل عفش في جدة', 'تأكد من وجود شاحنات مغلقة، عمالة متخصصة في النجارة والفك والتركيب، خامات تغليف أصلية، تنظيم واضح للصناديق والبراغي، والتزام فعلي بمواعيد الحضور والتسليم في جميع أحياء المدينة.', 'css/p (19).jpg', 'اختيار أفضل شركة نقل عفش بجدة', 3, 1, '2026-12-31 08:45:48');

-- --------------------------------------------------------

--
-- Table structure for table `cards_items`
--

CREATE TABLE `cards_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `group_key` enum('why_us','services','steps','idea_plan') NOT NULL,
  `step_label` varchar(20) DEFAULT NULL,
  `icon` varchar(80) DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cards_items`
--

INSERT INTO `cards_items` (`id`, `group_key`, `step_label`, `icon`, `title`, `description`, `sort_order`, `is_active`) VALUES
(1, 'why_us', '01', 'fa-solid fa-shield-halved', 'حماية مضاعفة للأثاث', 'تغليف بالبابلز والاسترتش والكراتين المقواة مع بطانيات عزل داخل الشاحنات لمنع الاحتكاك والرطوبة.', 1, 1),
(2, 'why_us', '02', 'fa-solid fa-clock', 'التزام دقيق بالمواعيد', 'نصل إلى موقعك في الوقت المحدد بالضبط وننهي العمل بسرعة وتنظيم يحافظ على جدول يومك.', 2, 1),
(3, 'why_us', '03', 'fa-solid fa-screwdriver-wrench', 'فنيون متخصصون', 'نجارون لغرف النوم والمطابخ، وفنيون للأجهزة الكهربائية والشاشات والمكيفات والقطع الحساسة.', 3, 1),
(4, 'why_us', '04', 'fa-solid fa-boxes-packing', 'تنسيق وترتيب متكامل', 'لا نكتفي بالإنزال بل نعيد تركيب الغرف وتوزيع الكراتين حسب مخطط كل غرفة في منزلك الجديد.', 4, 1),
(5, 'services', NULL, 'fa-solid fa-house-chimney', 'نقل عفش المنازل والفلل', 'خطة نقل شاملة لغرف النوم، المجالس، الصالونات، والمطابخ من الباب إلى الباب مع إعادة الترتيب.', 1, 1),
(6, 'services', NULL, 'fa-solid fa-hammer', 'فك وتركيب الغرف', 'نجارون متخصصون في فك وتركيب غرف النوم الإيكيا والمحلية والمودرن والكلاسيك بدقة عالية.', 2, 1),
(7, 'services', NULL, 'fa-solid fa-building', 'نقل المكاتب والشركات', 'نقل المكاتب والأجهزة الإدارية والملفات بسرعة وهدوء دون تعطيل سير عملك.', 3, 1),
(8, 'services', NULL, 'fa-solid fa-plug-circle-check', 'نقل الأجهزة الكهربائية', 'تعامل احترافي مع الثلاجات، الغسالات، الأفران، والشاشات الكبيرة مع تأمين كامل.', 4, 1),
(9, 'services', NULL, 'fa-solid fa-truck-ramp-box', 'أوناش رفع العفش', 'أوناش هيدروليكية حديثة لرفع وتنزيل الأثاث من الأدوار المرتفعة والمداخل الضيقة.', 5, 1),
(10, 'services', NULL, 'fa-solid fa-warehouse', 'تغليف وتخزين آمن', 'حلول تغليف متكاملة للتخزين طويل أو قصير الأمد في مستودعات جافة ومؤمنة.', 6, 1),
(11, 'steps', '1', 'fa-solid fa-phone-volume', 'التواصل والمعاينة', 'تتواصل معنا هاتفياً أو عبر واتساب ونحدد تفاصيل العفش والموعد المناسب.', 1, 1),
(12, 'steps', '2', 'fa-solid fa-box-open', 'الفك والتغليف', 'يصل الفريق ويبدأ بفك الغرف وتغليف كل قطعة بخامات حماية أصلية.', 2, 1),
(13, 'steps', '3', 'fa-solid fa-truck-fast', 'التحميل والنقل', 'رص احترافي داخل الشاحنة المغلقة ونقل مباشر وآمن إلى الموقع الجديد.', 3, 1),
(14, 'steps', '4', 'fa-solid fa-circle-check', 'التركيب والتسليم', 'إعادة تركيب الغرف وترتيب الأثاث والتأكد من رضاك التام عن كل تفصيلة.', 4, 1),
(15, 'idea_plan', NULL, 'fa-solid fa-suitcase-medical', 'حقيبة الطوارئ العائلية', 'جهز حقيبة مستقلة تضم الشواحن، الأدوية، المستندات الرسمية، ملابس اليوم الأول، وأدوات النظافة السريعة.', 1, 1),
(16, 'idea_plan', NULL, 'fa-solid fa-tags', 'ترقيم الصناديق بالألوان', 'استخدم ملصقات لونية لكل غرفة (أزرق للرئيسية، أخضر للأطفال، أصفر للمطبخ) لتوجيه الفريق فوراً.', 2, 1),
(17, 'idea_plan', NULL, 'fa-solid fa-bed', 'أولوية غرف النوم والمطبخ', 'ابدأ بتركيب الأسرة وتشغيل الثلاجة والمكيفات أولاً ثم انتقل إلى الديكورات والكماليات.', 3, 1);

-- --------------------------------------------------------

--
-- Table structure for table `daily_visits`
--

CREATE TABLE `daily_visits` (
  `visit_date` date NOT NULL,
  `visits_count` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `daily_visits`
--

INSERT INTO `daily_visits` (`visit_date`, `visits_count`) VALUES
('2026-12-25', 42),
('2026-12-26', 58),
('2026-12-27', 51),
('2026-12-28', 74),
('2026-12-29', 89),
('2026-12-30', 96),
('2026-12-31', 65);

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(10) UNSIGNED NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `sort_order`, `is_active`) VALUES
(1, 'هل تشمل الخدمة الفك والتركيب والتغليف؟', 'نعم، نوفر باقات شاملة تتضمن الفك والتركيب بواسطة نجارين محترفين، التغليف بخامات عالية الجودة، التحميل والنقل بشاحنات مغلقة، وإعادة الترتيب.', 1, 1),
(2, 'كيف يتم التعامل مع الغرف المعقدة والمطابخ الجاهزة؟', 'يقوم نجارونا بتصوير وترقيم الوصلات والمفصلات والرفوف قبل الفك، وحفظ المسامير في أكياس مخصصة لكل وحدة لإعادتها بنفس المتانة والمحاذاة.', 2, 1),
(3, 'هل يمكن طلب الونش فقط أو مع خدمة النقل الكاملة؟', 'نعم، يمكنك طلب الونش الهيدروليكي ضمن خطة النقل الكاملة أو لتنزيل ورفع قطع محددة في الأدوار العليا، ويمكنك التنسيق مباشرة عبر 0561340393.', 3, 1);

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `id` int(10) UNSIGNED NOT NULL,
  `home_size` varchar(120) NOT NULL,
  `service_type` varchar(150) NOT NULL,
  `area` varchar(150) NOT NULL,
  `status` enum('new','contacted','completed','cancelled') NOT NULL DEFAULT 'new',
  `notes` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`id`, `home_size`, `service_type`, `area`, `status`, `notes`, `ip_address`, `created_at`) VALUES
(1, 'شقة 3 أو 4 غرف', 'نقل شامل (فك + تغليف + تركيب)', 'جدة - الحمدانية', 'completed', 'تم النقل بنجاح', NULL, '2026-12-26 08:45:48'),
(2, 'فيلا / دور كامل', 'نقل مع ونش رفع عفش', 'جدة - أبحر الشمالية', 'contacted', 'جاري تأكيد الموعد', NULL, '2026-12-28 08:45:48'),
(3, 'شقة غرفة أو غرفتين', 'نقل مع فك وتركيب فقط', 'جدة - السلامة', 'new', NULL, NULL, '2026-12-30 08:45:48'),
(4, 'مكتب أو شركة', 'نقل شامل (فك + تغليف + تركيب)', 'جدة - الروضة', 'new', NULL, NULL, '2026-12-31 08:45:48');

-- --------------------------------------------------------

--
-- Table structure for table `neighborhoods`
--

CREATE TABLE `neighborhoods` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `region_type` enum('jeddah','ksa') NOT NULL DEFAULT 'jeddah',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `neighborhoods`
--

INSERT INTO `neighborhoods` (`id`, `name`, `region_type`, `sort_order`, `is_active`) VALUES
(1, 'أبحر الشمالية', 'jeddah', 1, 1),
(2, 'الحمدانية', 'jeddah', 2, 1),
(3, 'الشاطئ', 'jeddah', 3, 1),
(4, 'الروضة', 'jeddah', 4, 1),
(5, 'السلامة', 'jeddah', 5, 1),
(6, 'المحمدية', 'jeddah', 6, 1),
(7, 'الصفا', 'jeddah', 7, 1),
(8, 'المروة', 'jeddah', 8, 1),
(9, 'النسيم', 'jeddah', 9, 1),
(10, 'السامر', 'jeddah', 10, 1),
(11, 'الفيصلية', 'jeddah', 11, 1),
(12, 'الزهراء', 'jeddah', 12, 1),
(13, 'الحمراء', 'jeddah', 13, 1),
(14, 'طيبة', 'jeddah', 14, 1),
(15, 'الرحيلي', 'jeddah', 15, 1),
(16, 'الوزيرية', 'jeddah', 16, 1),
(17, 'الرياض', 'ksa', 17, 1),
(18, 'مكة المكرمة', 'ksa', 18, 1),
(19, 'المدينة المنورة', 'ksa', 19, 1),
(20, 'الطائف', 'ksa', 20, 1),
(21, 'الدمام', 'ksa', 21, 1),
(22, 'الخبر', 'ksa', 22, 1),
(23, 'ينبع', 'ksa', 23, 1),
(24, 'تبوك', 'ksa', 24, 1),
(25, 'أبها', 'ksa', 25, 1),
(26, 'خميس مشيط', 'ksa', 26, 1),
(27, 'جازان', 'ksa', 27, 1),
(28, 'القصيم', 'ksa', 28, 1);

-- --------------------------------------------------------

--
-- Table structure for table `page_sections`
--

CREATE TABLE `page_sections` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_key` varchar(60) NOT NULL,
  `html_id` varchar(60) DEFAULT NULL,
  `badge` varchar(150) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `content_2` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `image_2` varchar(255) DEFAULT NULL,
  `image_2_alt` varchar(255) DEFAULT NULL,
  `btn_text` varchar(120) DEFAULT NULL,
  `btn_link` varchar(255) DEFAULT NULL,
  `btn2_text` varchar(120) DEFAULT NULL,
  `btn2_link` varchar(255) DEFAULT NULL,
  `theme` enum('dark','soft') NOT NULL DEFAULT 'dark',
  `layout_type` enum('normal','reverse','tall_left','double_img','contact_cta') NOT NULL DEFAULT 'normal',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `page_sections`
--

INSERT INTO `page_sections` (`id`, `section_key`, `html_id`, `badge`, `title`, `content`, `content_2`, `image`, `image_alt`, `image_2`, `image_2_alt`, `btn_text`, `btn_link`, `btn2_text`, `btn2_link`, `theme`, `layout_type`, `sort_order`, `is_active`) VALUES
(1, 'about', 'about', 'من نحن', 'ودّي Waddi.. اسم يعني الثقة والدقة في كل نقلة', 'نحن في <strong>ودّي</strong> نؤمن بأن كل قطعة أثاث في منزلك تحمل قيمة مادية ومعنوية كبيرة. لذلك لا نتعامل مع العفش كأغراض عابرة، بل نضع خطة نقل مدروسة تبدأ من المعاينة وتحديد حجم الشاحنة المناسبة، مروراً بفك الغرف والمطابخ بأيدي نجارين مهرة، والتغليف متعدد الطبقات، وحتى الوصول والتركيب وإعادة الترتيب في منزلك الجديد.', 'نغطي شمال وجنوب وشرق وغرب جدة، وننقل إلى جميع مدن المملكة، بسرعة استجابة عالية وأنظمة عمل دقيقة تمنحك تجربة سلسة من أول لحظة وحتى استقرار آخر قطعة في مكانها الصحيح.', 'css/p (1).jpg', 'فريق ودّي أثناء فك ونقل الأثاث في جدة', NULL, NULL, 'تواصل معنا لترتيب نقلك', '#contact', NULL, NULL, 'dark', 'normal', 1, 1),
(2, 'packing', 'packing', 'خدمة التغليف الاحترافي', 'تغليف كل قطعة بما يناسب حساسيتها', 'نستخدم في <strong>ودّي</strong> خامات تغليف مخصصة لكل نوع من أنواع الأثاث؛ فالكنب والمجالس يتم تغليفها بالاسترتش والبطانيات السميكة لحمايتها من الغبار والبقع، بينما تُغلف القطع الزجاجية والشاشات بالفقاعات الهوائية (البابلز) ثم توضع داخل كراتين مبطنة تحميها من الصدمات أثناء التحميل والتفريغ.', 'كما نوفر صناديق كرتونية قوية مع ترقيم واضح لكل صندوق يوضح محتواه والغرفة المخصصة له، مما يسهل عليك عملية التفريغ والترتيب في المنزل الجديد خلال وقت قياسي دون فوضى.', 'css/p (2).jpg', 'تغليف الكنب والأثاث بعناية قبل النقل', NULL, NULL, NULL, NULL, NULL, NULL, 'dark', 'reverse', 2, 1),
(3, 'fleet', NULL, 'الأسطول الحديث', 'دينا وشاحنات نقل عفش مغلقة ومبطنة', 'أجواء جدة الساحلية قد تتسبب في أضرار للأثاث إذا تم نقله في سيارات مكشوفة. لذلك يضم أسطولنا شاحنات ودينات مغلقة بالكامل ومعزولة ضد الحرارة والرطوبة والأتربة، مع أرضيات وجدران مبطنة تحمي الأخشاب والأجهزة طوال الطريق.', 'نختار حجم الشاحنة بناءً على حجم منزلك سواء كنت تنقل شقة صغيرة، فيلا كاملة، أو مقراً إدارياً لتوفير الوقت وضمان نقل كل أغراضك في رحلة واحدة منظمة.', 'css/p (3).jpg', 'شاحنة نقل عفش مغلقة من ودّي في جدة', NULL, NULL, NULL, NULL, NULL, NULL, 'soft', 'normal', 3, 1),
(4, 'kitchen', NULL, 'عناية خاصة بالمطبخ', 'تغليف الأواني والقطع الزجاجية بدون كسر', 'أكثر ما يقلق الأسر يوم الانتقال هو أدوات المطبخ، الأطقم الصيني، والأجهزة الصغيرة. في ودّي نقوم بلف كل قطعة على حدة بورق مقوى وبابلز، ثم تعبئتها داخل كراتين متينة مع فواصل داخلية وملصقات واضحة (قابل للكسر) لتصل كما هي دون أي خدش.', NULL, 'css/p (5).jpg', 'تغليف أدوات المطبخ والزجاج بعناية', NULL, NULL, NULL, NULL, NULL, NULL, 'soft', 'normal', 4, 1),
(5, 'appliances', NULL, 'نقل الأجهزة الثقيلة', 'أمان كامل للثلاجات والغسالات والأجهزة الذكية', 'نستخدم عربات ترولي مخصصة وأحزمة تثبيت احترافية لتحريك الثلاجات الكبيرة والغسالات والأفران دون الإضرار بالأرضيات أو الجدران أو هيكل الجهاز. كما نحرص على وضع الأجهزة في وضعيتها الصحيحة داخل الشاحنة لحماية المواتير والمكونات الداخلية.', NULL, 'css/p (6).jpg', 'نقل الثلاجات والأجهزة المنزلية الثقيلة', NULL, NULL, NULL, NULL, NULL, NULL, 'dark', 'reverse', 5, 1),
(6, 'carpentry', NULL, 'فك وتركيب احترافي', 'نجارون مهرة لكل أنواع غرف النوم والخزائن', 'الفك العشوائي هو السبب الأول لتلف المفصلات وتفكك الأخشاب. لذلك يتولى نجارو ودّي فك الدواليب والأسرة والتسريحات بمعدات حديثة، مع حفظ جميع المسامير والقطع الصغيرة في أكياس مرقمة، وإعادة تركيبها وموزونيتها بدقة في المكان الجديد.', NULL, 'css/p (7).jpg', 'فك وتركيب غرف النوم بواسطة نجارين محترفين', NULL, NULL, NULL, NULL, NULL, NULL, 'soft', 'normal', 6, 1),
(7, 'loading', NULL, 'تنظيم التحميل', 'رص احترافي داخل الشاحنة يمنع أي حركة', 'نعتمد أسلوب الرص الهندسي داخل الدينا، حيث توضع القطع الثقيلة والمتينة في الأسفل، وتُثبت الجوانب بأحزمة أمان، بينما توضع الكراتين الخفيفة والقطع الحساسة في الأعلى بعيداً عن أي ضغط. هذا الترتيب يضمن ثبات العفش طوال الطريق.', NULL, 'css/p (8).jpg', 'ترتيب الكراتين والأثاث داخل شاحنة ودّي', NULL, NULL, NULL, NULL, NULL, NULL, 'dark', 'reverse', 7, 1),
(8, 'crane', NULL, 'حلول الأدوار العليا', 'ونش رفع عفش هيدروليكي للسلالم الضيقة', 'إذا كان منزلك في دور مرتفع أو كانت المداخل والسلالم ضيقة لا تسمح بمرور الكنب الكبير أو الثلاجات دون احتكاك، نوفر لك ونش رفع عفش هيدروليكي آمن يصل إلى الأدوار العليا بسلاسة، وينزل ويرفع أثاثك من الواجهة الخارجية بسرعة وأمان تام.', NULL, 'css/p (10).jpg', 'ونش رفع عفش للأدوار العليا في جدة', NULL, NULL, 'احجز الونش الآن', 'tel:0561340393', NULL, NULL, 'soft', 'tall_left', 8, 1),
(9, 'team_quality', NULL, 'جودة ميدانية', 'فريق منظم يعمل بروح واحدة', 'نحرص في ودّي على أن يعمل كل فرد في الفريق وفق مهام واضحة؛ فريق للنجارة، فريق للتغليف، وفريق للتحميل والرص، بقيادة مشرف يتابع أدق التفاصيل من لحظة الدخول حتى تسليم المفتاح.', NULL, 'css/p (11).jpg', 'تحميل عفش في جدة', 'css/p (12).jpg', 'دينا نقل أثاث مجهزة', NULL, NULL, NULL, NULL, 'soft', 'double_img', 9, 1),
(10, 'idea_climate', NULL, 'فكرة 1: نصيحة مناخية', 'حماية الأخشاب والجلود من رطوبة جدة الساحلية', 'في الأحياء القريبة من البحر مثل الشاطئ والحمراء وأبحر، يُنصح بتغليف الأثاث الخشبي والجلدي بطبقة عازلة محكمة قبل التحميل، وتجنب ترك الصناديق الكرتونية ملامسة للأرضيات الرطبة لفترات طويلة، مع تهوية الغرف فور تركيب الدواليب للحفاظ على لمعان القشرة الطبيعية.', NULL, 'css/p (4).jpg', 'حماية الأثاث من رطوبة جدة', NULL, NULL, NULL, NULL, NULL, NULL, 'dark', 'reverse', 10, 1),
(11, 'idea_kids', NULL, 'فكرة 3: عناية بالأسر', 'تجهيز غرف الأطفال والمكاتب الدراسية بهدوء', 'نقل غرف الأطفال يحتاج إلى أسلوب خاص يقلل من توتر الصغار؛ نُغلف الكتب والقصص في كراتين متوسطة الحجم حتى لا يثقل وزنها، ونحافظ على ترتيب المكاتب والأدراج الصغيرة بحيث تعود الغرفة لشكلها المألوف سريعاً وتمنح أطفالك إحساساً بالأمان.', NULL, 'css/p (9).jpg', 'نقل غرف الأطفال والمكاتب الدراسية', NULL, NULL, NULL, NULL, NULL, NULL, 'dark', 'reverse', 11, 1),
(12, 'idea_art', NULL, 'فكرة 4: قطع فنية', 'أصول حمل اللوحات والمرايا والتحف الثمينة', 'اللوحات الفنية والمرايا الكبيرة لا تُحمل بشكل مسطح أبداً بل تُثبت عمودياً داخل إطارات واقية مع حماية الزوايا بالكرتون المضلع، وتُفصل عن أي أجسام صلبة داخل الشاحنة لضمان وصولها سليمة دون أي تشقق أو انحناء.', NULL, 'css/p (18).jpg', 'حماية التحف واللوحات والمرايا', NULL, NULL, NULL, NULL, NULL, NULL, 'soft', 'normal', 12, 1),
(13, 'guarantee', NULL, 'الضمان والثقة', 'راحة بالك هي أولويتنا الأولى', 'نقدم ضماناً حقيقياً على سلامة المنقولات طوال مراحل الفك والتغليف والتحميل والتركيب. فريقنا مدرب على التعامل مع الأثاث الفاخر، القطع الثقيلة، والأجهزة الحساسة بأعلى درجات الحرص والمسؤولية مع متابعة مستمرة لكل مرحلة.', NULL, 'css/p (16).jpg', 'تركيب الخزائن وغرف النوم بدقة', NULL, NULL, NULL, NULL, NULL, NULL, 'dark', 'normal', 13, 1),
(14, 'fast_response', NULL, 'سرعة الاستجابة', 'جاهزون لنقلك في نفس اليوم', 'سواء كنت تخطط للانتقال الأسبوع القادم أو تحتاج إلى نقل عاجل اليوم داخل جدة، أو إلى أي مدينة في المملكة، نوفر لك فرقاً جاهزة وشاحنات مستعدة للتحرك فوراً لتلبية طلبك بأعلى جودة ممكنة وبأدق تفاصيل العناية.', NULL, 'css/p (14).jpg', 'نقل الأثاث في جميع شوارع وأحياء جدة', NULL, NULL, NULL, NULL, NULL, NULL, 'dark', 'reverse', 14, 1),
(15, 'contact_cta', 'contact', 'تواصل معنا', 'جاهز تنقل عفشك بكل راحة وأمان؟', 'تواصل الآن مع فريق <strong>ودّي Waddi</strong> في جدة وجميع أنحاء المملكة لتنسيق موعد المعاينة أو النقل والحصول على متابعة فورية. خدمة عملاء سريعة عبر الاتصال المباشر أو الواتساب.', NULL, 'css/p (15).jpg', 'فريق ودّي جاهز لخدمة نقل العفش في جدة', NULL, NULL, 'واتساب: 0561340393', 'https://wa.me/966561340393', 'اتصال مباشر', 'tel:0561340393', 'dark', 'contact_cta', 15, 1);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('areas_badge', 'تغطية شاملة', '2026-12-31 08:45:48'),
('areas_desc', 'أينما كان موقعك في جدة أو أي مدينة بالمملكة، تصل شاحناتنا إليك بأسرع وقت وتنظيم عالٍ.', '2026-12-31 08:45:48'),
('areas_title', 'نخدم جدة وجميع أنحاء المملكة على مدار الساعة', '2026-12-31 08:45:48'),
('articles_badge', 'المقالات', '2026-12-31 08:45:48'),
('articles_title', 'دليلك الشامل لنقل عفش آمن بدون متاعب', '2026-12-31 08:45:48'),
('calc_badge', 'أداة ذكية', '2026-12-31 08:45:48'),
('calc_btn', 'أرسل التفاصيل على واتساب', '2026-12-31 08:45:48'),
('calc_desc', 'اختر مواصفات النقلة وسنجهز لك رسالة واتساب جاهزة بالتفاصيل لتأكيد الحجز والتنسيق مع فريق ودّي.', '2026-12-31 08:45:48'),
('calc_title', 'جهّز تفاصيل طلبك وأرسلها فوراً', '2026-12-31 08:45:48'),
('faq_badge', 'الأسئلة الشائعة', '2026-12-31 08:45:48'),
('faq_title', 'إجابات سريعة على أكثر الاستفسارات', '2026-12-31 08:45:48'),
('footer_about', 'ودّي Waddi لخدمات نقل العفش والأثاث في جدة وجميع أنحاء المملكة العربية السعودية. نوفر أحدث الشاحنات المغلقة، الفك والتركيب، التغليف الاحترافي، وأوناش الرفع بأعلى معايير الأمان والدقة.', '2026-12-31 08:45:48'),
('footer_copyright', '© 2026 جميع الحقوق محفوظة لشركة ودّي Waddi لنقل العفش - جدة والمملكة العربية السعودية', '2026-12-31 08:45:48'),
('footer_dev_name', 'GMTWEB', '2026-12-31 08:45:48'),
('footer_dev_url', 'https://www.facebook.com/profile.php?id=100090592885243', '2026-12-31 08:45:48'),
('footer_region', 'جدة وجميع أنحاء المملكة العربية السعودية', '2026-12-31 08:45:48'),
('hero_badge', 'خدمة نقل عفش احترافية في جدة وجميع أنحاء المملكة', '2026-12-31 08:45:48'),
('hero_bg', 'css/hero.jpg', '2026-12-31 08:45:48'),
('hero_btn_call', 'اتصال: 0561340393', '2026-12-31 08:45:48'),
('hero_btn_wa', 'احجز عبر واتساب الآن', '2026-12-31 08:45:48'),
('hero_subtitle', 'نحوّل يوم الانتقال من مجهود شاق وقلق على الأثاث إلى تجربة منظمة ومريحة بالكامل. نوفر لك شاحنات مغلقة ومجهزة، نجارين وفنيين محترفين للفك والتركيب، وخامات تغليف عالية الجودة تحمي كل قطعة من الخدش أو الكسر في جدة وجميع أنحاء المملكة العربية السعودية.', '2026-12-31 08:45:48'),
('hero_title_before', 'نقل عفش في جدة وجميع أنحاء المملكة بأمان تام مع', '2026-12-31 08:45:48'),
('hero_title_highlight', 'ودّي Waddi', '2026-12-31 08:45:48'),
('idea2_badge', 'فكرة 2: خطة تنظيم', '2026-12-31 08:45:48'),
('idea2_desc', 'أفكار عملية تجعل أول ليلة في منزلك الجديد مريحة ومرتبة دون البحث العشوائي في الكراتين.', '2026-12-31 08:45:48'),
('idea2_title', 'قائمة ترتيب ذكية لليوم الأول في السكن الجديد', '2026-12-31 08:45:48'),
('logo', 'css/logo.jpeg', '2026-12-31 08:45:48'),
('meta_author', 'GMTWEB', '2026-12-31 08:45:48'),
('meta_description', 'شركة ودّي Waddi لخدمات نقل العفش في جدة وجميع أنحاء المملكة العربية السعودية بأحدث الشاحنات المجهزة وعمالة مدربة. فك وتركيب غرف النوم والمطابخ والمكيفات، تغليف احترافي، أوناش رفع، وأسعار تنافسية. اتصل الآن: 0561340393', '2026-12-31 08:45:48'),
('meta_keywords', 'نقل عفش جدة, شركة نقل عفش بجدة, دينا نقل عفش جدة, نقل اثاث جدة, فك وتركيب عفش جدة, تغليف اثاث جدة, تخزين عفش جدة, ونش رفع عفش جدة, ودي لنقل العفش, Waddi Jeddah, نقل عفش السعودية, نقل عفش بين المدن, نقل عفش من جدة إلى الرياض', '2026-12-31 08:45:48'),
('mobile_nav_title', 'ودّي Waddi - جدة والمملكة', '2026-12-31 08:45:48'),
('og_description', 'خدمة نقل عفش متكاملة في جدة وجميع أنحاء المملكة مع ضمان شامل على كافة المنقولات. تواصل واتس أو اتصال: 0561340393', '2026-12-31 08:45:48'),
('og_title', 'ودّي Waddi | نقل عفش في جدة وجميع أنحاء المملكة بأعلى معايير الأمان', '2026-12-31 08:45:48'),
('phone', '0561340393', '2026-12-31 08:45:48'),
('primary_color', '#F26722', '2026-12-31 09:02:58'),
('services_badge', 'خدماتنا', '2026-12-31 08:45:48'),
('services_title', 'باقة متكاملة من خدمات نقل الأثاث في جدة وجميع أنحاء المملكة', '2026-12-31 08:45:48'),
('site_name', 'ودّي Waddi', '2026-12-31 08:45:48'),
('site_title', 'ودّي Waddi | شركة نقل عفش في جدة وجميع أنحاء المملكة مع الفك والتغليف', '2026-12-31 08:45:48'),
('steps_badge', 'كيف نعمل؟', '2026-12-31 08:45:48'),
('steps_title', '4 خطوات بسيطة تفصلك عن بيتك الجديد', '2026-12-31 08:45:48'),
('testimonials_badge', 'آراء عملائنا', '2026-12-31 08:45:48'),
('testimonials_title', 'ماذا يقول عملاؤنا في جدة عن ودّي؟', '2026-12-31 08:45:48'),
('whatsapp', '966561340393', '2026-12-31 08:45:48'),
('why_badge', 'لماذا ودّي؟', '2026-12-31 08:45:48'),
('why_desc', 'نجمع بين الخبرة الميدانية والالتزام الصارم بالجودة والوقت لنمنحك راحة بال حقيقية في كل خطوة.', '2026-12-31 08:45:48'),
('why_title', 'مميزات تجعلنا الخيار الأول لنقل العفش في جدة وجميع أنحاء المملكة', '2026-12-31 08:45:48'),
('works_badge', 'أعمالنا', '2026-12-31 08:45:48'),
('works_btn', 'شاهد جميع الأعمال', '2026-12-31 08:45:48'),
('works_desc', 'صور واقعية من مواقع النقل والتغليف والفك والتركيب الخاصة بفريقنا.', '2026-12-31 08:45:48'),
('works_initial_count', '16', '2026-12-31 08:45:48'),
('works_title', 'لقطات حقيقية من أعمال ودّي', '2026-12-31 08:45:48');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(10) UNSIGNED NOT NULL,
  `client_name` varchar(120) NOT NULL,
  `comment` text NOT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `city` varchar(80) DEFAULT 'جدة',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `client_name`, `comment`, `rating`, `city`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'أبو فهد العتيبي', '\"تعامل راقٍ جداً، نقلوا شقتي من الحمدانية إلى أبحر الشمالية في نفس اليوم، كل الغرف تغلفت وتركبت بدون أي خدش.\"', 5, 'جدة', 1, 1, '2026-12-31 08:45:48'),
(2, 'محمد الغامدي', '\"أفضل فريق تعاملت معه في جدة. التزام بالوقت، نجارين شاطرين جداً، وتنظيم ممتاز من لحظة الفك حتى التسليم.\"', 5, 'جدة', 2, 1, '2026-12-31 08:45:48'),
(3, 'سارة الحربي', '\"استخدمنا الونش لرفع الكنب للدور الخامس وكان الشغل مرتب وآمن جداً. أنصح بشركة ودّي وبقوة.\"', 5, 'جدة', 3, 1, '2026-12-31 08:45:48');

-- --------------------------------------------------------

--
-- Table structure for table `works`
--

CREATE TABLE `works` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL DEFAULT 'أعمال نقل عفش ودّي جدة',
  `category` varchar(80) NOT NULL DEFAULT 'نقل وتغليف',
  `image_path` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `works`
--

INSERT INTO `works` (`id`, `title`, `category`, `image_path`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'أعمال نقل عفش ودّي جدة 1', 'نقل وتغليف', 'css/p (1).jpg', 1, 1, '2026-12-31 08:45:48'),
(2, 'أعمال نقل عفش ودّي جدة 2', 'تغليف احترافي', 'css/p (2).jpg', 2, 1, '2026-12-31 08:45:48'),
(3, 'أعمال نقل عفش ودّي جدة 3', 'أسطول الشاحنات', 'css/p (3).jpg', 3, 1, '2026-12-31 08:45:48'),
(4, 'أعمال نقل عفش ودّي جدة 4', 'نقل وتغليف', 'css/p (4).jpg', 4, 1, '2026-12-31 08:45:48'),
(5, 'أعمال نقل عفش ودّي جدة 5', 'تغليف احترافي', 'css/p (5).jpg', 5, 1, '2026-12-31 08:45:48'),
(6, 'أعمال نقل عفش ودّي جدة 6', 'نقل أجهزة', 'css/p (6).jpg', 6, 1, '2026-12-31 08:45:48'),
(7, 'أعمال نقل عفش ودّي جدة 7', 'فك وتركيب', 'css/p (7).jpg', 7, 1, '2026-12-31 08:45:48'),
(8, 'أعمال نقل عفش ودّي جدة 8', 'أسطول الشاحنات', 'css/p (8).jpg', 8, 1, '2026-12-31 08:45:48'),
(9, 'أعمال نقل عفش ودّي جدة 9', 'نقل وتغليف', 'css/p (9).jpg', 9, 1, '2026-12-31 08:45:48'),
(10, 'أعمال نقل عفش ودّي جدة 10', 'أوناش رفع', 'css/p (10).jpg', 10, 1, '2026-12-31 08:45:48'),
(11, 'أعمال نقل عفش ودّي جدة 11', 'نقل وتغليف', 'css/p (11).jpg', 11, 1, '2026-12-31 08:45:48'),
(12, 'أعمال نقل عفش ودّي جدة 12', 'أسطول الشاحنات', 'css/p (12).jpg', 12, 1, '2026-12-31 08:45:48'),
(13, 'أعمال نقل عفش ودّي جدة 13', 'تغليف احترافي', 'css/p (13).jpg', 13, 1, '2026-12-31 08:45:48'),
(14, 'أعمال نقل عفش ودّي جدة 14', 'نقل وتغليف', 'css/p (14).jpg', 14, 1, '2026-12-31 08:45:48'),
(15, 'أعمال نقل عفش ودّي جدة 15', 'فك وتركيب', 'css/p (15).jpg', 15, 1, '2026-12-31 08:45:48'),
(16, 'أعمال نقل عفش ودّي جدة 16', 'فك وتركيب', 'css/p (16).jpg', 16, 1, '2026-12-31 08:45:48'),
(17, 'أعمال نقل عفش ودّي جدة 17', 'تغليف احترافي', 'css/p (17).jpg', 17, 1, '2026-12-31 08:45:48'),
(18, 'أعمال نقل عفش ودّي جدة 18', 'تغليف احترافي', 'css/p (18).jpg', 18, 1, '2026-12-31 08:45:48'),
(19, 'أعمال نقل عفش ودّي جدة 19', 'نقل وتغليف', 'css/p (19).jpg', 19, 1, '2026-12-31 08:45:48'),
(20, 'أعمال نقل عفش ودّي جدة 20', 'نقل وتغليف', 'css/p (20).jpg', 20, 1, '2026-12-31 08:45:48'),
(21, 'أعمال نقل عفش ودّي جدة 21', 'نقل وتغليف', 'css/ph (1).jpeg', 21, 1, '2026-12-31 08:45:48'),
(22, 'أعمال نقل عفش ودّي جدة 22', 'تغليف احترافي', 'css/ph (2).jpeg', 22, 1, '2026-12-31 08:45:48'),
(23, 'أعمال نقل عفش ودّي جدة 23', 'فك وتركيب', 'css/ph (3).jpeg', 23, 1, '2026-12-31 08:45:48'),
(24, 'أعمال نقل عفش ودّي جدة 24', 'أسطول الشاحنات', 'css/ph (4).jpeg', 24, 1, '2026-12-31 08:45:48'),
(25, 'أعمال نقل عفش ودّي جدة 25', 'نقل وتغليف', 'css/ph (5).jpeg', 25, 1, '2026-12-31 08:45:48'),
(26, 'أعمال نقل عفش ودّي جدة 26', 'تغليف احترافي', 'css/ph (6).jpeg', 26, 1, '2026-12-31 08:45:48'),
(27, 'أعمال نقل عفش ودّي جدة 27', 'نقل أجهزة', 'css/ph (7).jpeg', 27, 1, '2026-12-31 08:45:48'),
(28, 'أعمال نقل عفش ودّي جدة 28', 'أوناش رفع', 'css/ph (8).jpeg', 28, 1, '2026-12-31 08:45:48'),
(29, 'أعمال نقل عفش ودّي جدة 29', 'فك وتركيب', 'css/ph (9).jpeg', 29, 1, '2026-12-31 08:45:48'),
(30, 'أعمال نقل عفش ودّي جدة 30', 'نقل وتغليف', 'css/ph (10).jpeg', 30, 1, '2026-12-31 08:45:48');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cards_items`
--
ALTER TABLE `cards_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_group` (`group_key`);

--
-- Indexes for table `daily_visits`
--
ALTER TABLE `daily_visits`
  ADD PRIMARY KEY (`visit_date`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `neighborhoods`
--
ALTER TABLE `neighborhoods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `page_sections`
--
ALTER TABLE `page_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `section_key` (`section_key`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `works`
--
ALTER TABLE `works`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `articles`
--
ALTER TABLE `articles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cards_items`
--
ALTER TABLE `cards_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `neighborhoods`
--
ALTER TABLE `neighborhoods`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `page_sections`
--
ALTER TABLE `page_sections`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `works`
--
ALTER TABLE `works`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
