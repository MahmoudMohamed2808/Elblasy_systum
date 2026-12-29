<?php

namespace Database\Seeders;

use App\Enums\MerchantPaymentAccountType;
use App\Enums\UserType;
use App\Models\Account;
use App\Models\Distributor;
use App\Models\MerchantCustomer;
use App\Models\MerchantPaymentAccount;
use App\Models\MerchantProduct;
use App\Models\Supplier;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * بيانات مصرية كاملة لصاحب النظام: محمود محمد (بلطيم، كفر الشيخ)
 * + موردين وموزعين وعملاء ومنتجات بالجنيه المصري.
 * التشغيل: php artisan db:seed --class=EgyptianDataSeeder
 */
class EgyptianDataSeeder extends Seeder
{
    /** هاتف مصري وهمي فريد بالصيغة 01xxxxxxxxx */
    private function egyptPhone(int $i): string
    {
        $prefixes = ['010', '011', '012', '015'];

        return $prefixes[$i % 4] . str_pad((string) (10000000 + ($i * 7919) % 89999999), 8, '0', STR_PAD_LEFT);
    }

    public function run(): void
    {
        mt_srand(20261221);

        // ---- صاحب النظام -------------------------------------------------
        $owner = User::updateOrCreate(
            ['email' => 'mahmoud@example.com'],
            [
                'name' => 'محمود محمد',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role' => UserType::MERCHANT->value,
                'phone' => '01068202484',
                'address' => 'مصر - كفر الشيخ - بلطيم',
                'currency' => 'EGP',
                'business_name' => 'محمود محمد - بلطيم',
                'business_activity' => 'تجارة وتجزئة - مواد غذائية وأدوات منزلية',
                'business_location' => 'بلطيم، كفر الشيخ، مصر',
            ]
        );

        $team = Team::updateOrCreate(
            ['slug' => 'baltim-branch'],
            [
                'name' => 'فرع بلطيم - كفر الشيخ',
                'description' => 'مصر - كفر الشيخ - بلطيم',
                'currency' => 'EGP',
                'is_active' => true,
            ]
        );

        $team->members()->syncWithoutDetaching([
            $owner->id => ['role' => 'owner'],
        ]);

        if (Account::where('team_id', $team->id)->doesntExist()) {
            (new ChartOfAccountsSeeder)->run($team);
        }

        // ---- حسابات التحصيل المصرية -------------------------------------
        $paymentAccounts = [
            [MerchantPaymentAccountType::BANK, 'البنك الأهلي المصري', '6221000012345678', false],
            [MerchantPaymentAccountType::BANK, 'بنك مصر', '6221000098765432', false],
            [MerchantPaymentAccountType::CARD, 'فودافون كاش', '01068202484', true],
            [MerchantPaymentAccountType::CARD, 'انستا باي', '01068202484@instapay', false],
        ];

        foreach ($paymentAccounts as [$type, $name, $number, $isDefault]) {
            MerchantPaymentAccount::updateOrCreate(
                ['team_id' => $team->id, 'account_number' => $number],
                ['type' => $type, 'name' => $name, 'is_default' => $isDefault, 'is_active' => true]
            );
        }

        // ---- الموردون -----------------------------------------------------
        $supplierNames = [
            'شركة النيل للتجارة والتوزيع', 'مؤسسة الدلتا للجملة', 'الجمهورية للمواد الغذائية',
            'شركة النور للأجهزة الكهربائية', 'مؤسسة الإخلاص للمنظفات', 'المتحدة للعناية الشخصية',
            'شركة الشروق للملابس', 'الصفوة للأدوات المنزلية', 'مؤسسة البركة للبقالة',
            'شركة الأمل للتوزيع', 'مؤسسة الرحمة التجارية', 'شركة الفجر للأغذية',
            'الشركة المصرية للبلاستيك', 'مؤسسة السلام للأجهزة', 'شركة الهدى للمنسوجات',
            'مؤسسة النصر للتجارة', 'شركة الحياة للصناعات الغذائية', 'الشركة العربية للأدوات',
            'مؤسسة التوفيق للجملة', 'شركة الياسمين للعطور', 'مؤسسة الخير للمواد الغذائية',
            'شركة المنارة للإلكترونيات', 'مؤسسة الدعاء للتوزيع', 'شركة المستقبل للتجارة',
        ];

        $suppliers = [];
        foreach ($supplierNames as $i => $name) {
            $suppliers[] = Supplier::updateOrCreate(
                ['team_id' => $team->id, 'phone' => $this->egyptPhone(900 + $i)],
                [
                    'name' => $name,
                    'email' => 'supplier' . ($i + 1) . '@example.com',
                    'tax_number' => str_pad((string) (100000000 + $i * 123457), 9, '0', STR_PAD_LEFT),
                    'balance' => mt_rand(0, 25000),
                    'is_active' => true,
                ]
            );
        }

        // ---- الموزعون -----------------------------------------------------
        $cities = ['بلطيم', 'كفر الشيخ', 'المنصورة', 'طنطا', 'المحلة الكبرى', 'دمنهور', 'الزقازيق', 'بنها', 'شبين الكوم', 'القاهرة', 'الجيزة', 'الإسكندرية', 'أسيوط', 'سوهاج', 'الأقصر', 'أسوان'];

        foreach ($cities as $i => $city) {
            Distributor::updateOrCreate(
                ['team_id' => $team->id, 'phone' => $this->egyptPhone(1200 + $i)],
                [
                    'supplier_id' => $suppliers[$i % count($suppliers)]->id,
                    'name' => 'موزع ' . $city,
                    'contact_info' => 'توزيع داخل ' . $city . ' - مصر',
                    'is_active' => true,
                ]
            );
        }

        // ---- العملاء -------------------------------------------------------
        $firstNames = ['محمد', 'أحمد', 'علي', 'حسن', 'إبراهيم', 'مصطفى', 'كريم', 'عمر', 'يوسف', 'خالد', 'سارة', 'منى', 'هبة', 'نور', 'فاطمة', 'مريم', 'ريم', 'دينا', 'أية', 'شيماء'];
        $lastNames = ['محمد', 'علي', 'إبراهيم', 'حسن', 'السيد', 'عبد الله', 'خليل', 'عثمان', 'سالم', 'حسين', 'رضوان', 'الشريف', 'النجار', 'الحداد', 'عبد الرحمن', 'محمود', 'سعد', 'فراج', 'علام', 'الغريب'];

        for ($i = 1; $i <= 80; $i++) {
            MerchantCustomer::updateOrCreate(
                ['team_id' => $team->id, 'phone' => $this->egyptPhone($i)],
                [
                    'name' => $firstNames[$i % count($firstNames)] . ' ' . $lastNames[($i * 7) % count($lastNames)],
                    'email' => 'customer' . $i . '@example.com',
                    'balance' => $i % 3 === 0 ? mt_rand(200, 15000) : ($i % 3 === 1 ? 0 : mt_rand(50, 1500)),
                    'credit_balance' => $i % 4 === 0 ? mt_rand(500, 5000) : 0,
                    'is_active' => $i <= 77,
                ]
            );
        }

        // ---- المنتجات (بالجنيه المصري) ------------------------------------
        // [الاسم، سعر البيع، التكلفة، الوحدة]
        $consumables = [
            ['زيت عباد شمس 1 لتر', 95, 78, 'لتر'],
            ['أرز مصري فاخر 1 كجم', 42, 35, 'كيلو'],
            ['سكر ناعم 1 كجم', 38, 32, 'كيلو'],
            ['دقيق فاخر 1 كجم', 28, 23, 'كيلو'],
            ['مكرونة إسباجيتي 400 جم', 22, 18, 'علبة'],
            ['شاي فرط 250 جم', 85, 70, 'علبة'],
            ['قهوة مطحونة 200 جم', 120, 98, 'علبة'],
            ['لبن بودرة 400 جم', 210, 175, 'علبة'],
            ['جبنة قريش 500 جم', 65, 52, 'علبة'],
            ['زبادي بلدي 170 جم', 18, 14, 'علبة'],
            ['عصير جوافة 1 لتر', 35, 28, 'علبة'],
            ['صلصة طماطم 350 جم', 32, 26, 'علبة'],
            ['عسل نحل طبيعي 500 جم', 280, 210, 'برطمان'],
            ['عدس أصفر 1 كجم', 55, 45, 'كيلو'],
            ['فول مدمس 400 جم', 30, 24, 'علبة'],
            ['تونة بزيت الزيتون 185 جم', 58, 46, 'علبة'],
            ['مسحوق غسيل 3 كجم', 240, 195, 'كيس'],
            ['سائل غسيل أطباق 750 مل', 55, 42, 'زجاجة'],
            ['مناديل مطبخ 6 رول', 75, 60, 'علبة'],
            ['شامبو 400 مل', 85, 62, 'زجاجة'],
            ['صابون جلسرين 4 حبات', 70, 52, 'علبة'],
            ['معجون أسنان 120 مل', 48, 36, 'قطعة'],
            ['فرشاة أسنان', 35, 24, 'قطعة'],
            ['كريم مرطب 200 مل', 110, 82, 'علبة'],
            ['شراب قطن 6 أزواج', 120, 85, 'علبة'],
            ['بطاريات قلم AA - 4 حبات', 60, 45, 'علبة'],
            ['لمبات ليد 9 وات', 45, 32, 'حبه'],
            ['شريط لحام كهرباء', 25, 18, 'قطعة'],
            ['مبيد حشري 400 مل', 75, 58, 'علبة'],
            ['سلك مواعين 3 حبات', 30, 22, 'علبة'],
            ['أطباق فوم 50 قطعة', 85, 65, 'علبة'],
            ['أكياس قمامة 30 كيس', 45, 34, 'رول'],
            ['كابل شحن تايب سي 1 متر', 95, 70, 'قطعة'],
            ['ملح طعام 1 كجم', 15, 11, 'كيلو'],
            ['خل أبيض 1 لتر', 28, 22, 'زجاجة'],
            ['دقيق ذرة 1 كجم', 32, 26, 'كيلو'],
        ];

        $durables = [
            ['مقلاة تيفال 28 سم', 450, 360, 'قطعة'],
            ['حلة استلس 5 لتر', 650, 520, 'قطعة'],
            ['طقم معالق 12 قطعة', 180, 140, 'علبة'],
            ['تيشيرت قطن رجالي', 250, 180, 'قطعة'],
            ['بنطلون جينز رجالي', 550, 410, 'قطعة'],
            ['حذاء رياضي', 750, 560, 'زوج'],
            ['عباية حريمي', 650, 480, 'قطعة'],
            ['سماعة بلوتوث لاسلكية', 650, 480, 'قطعة'],
            ['فلاشة تخزين 64 جيجا', 320, 240, 'قطعة'],
            ['مروحة عمودية 16 بوصة', 1850, 1450, 'قطعة'],
            ['غلاية كهرباء 1.8 لتر', 550, 420, 'قطعة'],
            ['مكواة بخار', 850, 640, 'قطعة'],
            ['شاشة رياضية 32 بوصة', 9500, 8200, 'قطعة'],
            ['سخان مياه كهربائي 50 لتر', 6200, 5100, 'قطعة'],
            ['هاتف ذكي اقتصادي', 8500, 7200, 'قطعة'],
            ['مكنسة يدوية كهربائية', 2400, 1900, 'قطعة'],
            ['طاولة بلاستيك قابلة للطي', 950, 720, 'قطعة'],
            ['كرسي بلاستيك', 350, 260, 'قطعة'],
        ];

        $products = [];
        foreach ($consumables as [$name, $price, $cost, $unit]) {
            foreach ([1, 2, 5] as $pack) {
                $products[] = [
                    'name' => $pack === 1 ? $name : $name . ' (عبوة ×' . $pack . ')',
                    'price' => round($price * $pack * ($pack === 1 ? 1 : 0.92), 2),
                    'cost' => round($cost * $pack * ($pack === 1 ? 1 : 0.92), 2),
                    'unit' => $unit,
                ];
            }
        }
        foreach ($durables as [$name, $price, $cost, $unit]) {
            $products[] = ['name' => $name, 'price' => $price, 'cost' => $cost, 'unit' => $unit];
        }

        foreach ($products as $idx => $p) {
            $n = $idx + 1;
            MerchantProduct::updateOrCreate(
                ['team_id' => $team->id, 'barcode' => '622' . str_pad((string) (1000000000 + $n * 137), 10, '0', STR_PAD_LEFT)],
                [
                    'supplier_id' => $suppliers[$idx % count($suppliers)]->id,
                    'name' => $p['name'],
                    'sku' => 'EG-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT),
                    'price' => $p['price'],
                    'cost' => $p['cost'],
                    'stock_quantity' => $n % 17 === 0 ? 0 : mt_rand(20, 400),
                    'unit' => $p['unit'],
                    'is_active' => true,
                    'description' => 'منتج مصري - بلطيم، كفر الشيخ',
                ]
            );
        }

        $this->command?->info('تم إنشاء البيانات المصرية بنجاح لصالح محمود محمد - بلطيم، كفر الشيخ');
        $this->command?->info('منتجات: ' . MerchantProduct::where('team_id', $team->id)->count()
            . ' | عملاء: ' . MerchantCustomer::where('team_id', $team->id)->count()
            . ' | موردين: ' . Supplier::where('team_id', $team->id)->count()
            . ' | موزعين: ' . Distributor::where('team_id', $team->id)->count());
    }
}
