<?php

namespace Database\Seeders;

use App\Enums\MerchantPaymentAccountType;
use App\Enums\UserType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\BudgetAlert;
use App\Models\BudgetCategory;
use App\Models\Distributor;
use App\Models\FiscalYearClosing;
use App\Models\InventoryCount;
use App\Models\InventoryCountItem;
use App\Models\MerchantCategory;
use App\Models\MerchantCustomer;
use App\Models\MerchantCustomerPayment;
use App\Models\MerchantPaymentAccount;
use App\Models\MerchantProduct;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\PosSaleReturn;
use App\Models\PosSaleReturnItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SystemFeedback;
use App\Models\Team;
use App\Models\User;
use App\Models\UserMerchant;
use App\Models\UserMerchantAccountEntry;
use App\Models\UserMerchantAccountStatement;
use App\Models\UserMerchantOrder;
use App\Models\UserMerchantOrderItem;
use App\Models\UserMerchantPaymentTransaction;
use App\Models\UserMerchantProduct;
use App\Models\UserMerchantWallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder ضخم للمشروع كامل ببيانات مصرية:
 * 30 فرع (محلات) + مئات العملاء والموردين والموزعين + ~1000 منتج
 * + آلاف المبيعات والمرتجعات والمدفوعات + ميزانيات + المنظومة القديمة.
 *
 * التشغيل: php artisan db:seed --class=MassiveEgyptianDataSeeder
 * آمن لإعادة التشغيل (firstOrCreate في كل مكان تقريبًا).
 */
class MassiveEgyptianDataSeeder extends Seeder
{
    private string $passwordHash;

    /** [الاسم، السعر، التكلفة، الوحدة] - قوالب منتجات مصرية */
    private array $templates = [
        ['زيت عباد شمس 1 لتر', 95, 78, 'لتر'], ['أرز مصري 1 كجم', 42, 35, 'كيلو'],
        ['سكر ناعم 1 كجم', 38, 32, 'كيلو'], ['مكرونة 400 جم', 22, 18, 'علبة'],
        ['شاي فرط 250 جم', 85, 70, 'علبة'], ['لبن بودرة 400 جم', 210, 175, 'علبة'],
        ['مسحوق غسيل 3 كجم', 240, 195, 'كيس'], ['سائل غسيل أطباق 750 مل', 55, 42, 'زجاجة'],
        ['شامبو 400 مل', 85, 62, 'زجاجة'], ['جبنة قريش 500 جم', 65, 52, 'علبة'],
        ['عصير جوافة 1 لتر', 35, 28, 'علبة'], ['عسل نحل 500 جم', 280, 210, 'برطمان'],
        ['لمبات ليد 9 وات', 45, 32, 'حبه'], ['بطاريات AA - 4 حبات', 60, 45, 'علبة'],
        ['كابل شحن تايب سي 1 متر', 95, 70, 'قطعة'], ['مقلاة تيفال 28 سم', 450, 360, 'قطعة'],
        ['حلة استلس 5 لتر', 650, 520, 'قطعة'], ['تيشيرت قطن رجالي', 250, 180, 'قطعة'],
        ['بنطلون جينز رجالي', 550, 410, 'قطعة'], ['حذاء رياضي', 750, 560, 'زوج'],
        ['سماعة بلوتوث', 650, 480, 'قطعة'], ['فلاشة 64 جيجا', 320, 240, 'قطعة'],
        ['مروحة عمودية 16 بوصة', 1850, 1450, 'قطعة'], ['غلاية كهرباء 1.8 لتر', 550, 420, 'قطعة'],
        ['مكواة بخار', 850, 640, 'قطعة'], ['طقم معالق 12 قطعة', 180, 140, 'علبة'],
        ['عباية حريمي', 650, 480, 'قطعة'], ['شراب قطن 6 أزواج', 120, 85, 'علبة'],
        ['معجون أسنان 120 مل', 48, 36, 'قطعة'], ['مناديل مطبخ 6 رول', 75, 60, 'علبة'],
    ];

    private array $firstNames = ['محمد', 'أحمد', 'علي', 'حسن', 'إبراهيم', 'مصطفى', 'كريم', 'عمر', 'يوسف', 'خالد', 'سارة', 'منى', 'هبة', 'نور', 'فاطمة', 'مريم', 'ريم', 'دينا', 'آية', 'شيماء', 'حسام', 'طارق', 'وائل', 'سامح'];
    private array $lastNames = ['محمد', 'علي', 'إبراهيم', 'حسن', 'السيد', 'عبد الله', 'خليل', 'عثمان', 'سالم', 'حسين', 'رضوان', 'الشريف', 'النجار', 'الحداد', 'عبد الرحمن', 'محمود', 'سعد', 'فراج', 'علام', 'الغريب'];

    /** نفس صيغة EgyptianDataSeeder عشان الأرقام ما تتكررش */
    private function egyptPhone(int $i): string
    {
        $prefixes = ['010', '011', '012', '015'];

        return $prefixes[$i % 4] . str_pad((string) (10000000 + ($i * 7919) % 89999999), 8, '0', STR_PAD_LEFT);
    }

    private function randDateTime(): string
    {
        return date('Y-m-d H:i:s', strtotime('2026-01-01') + mt_rand(0, 353 * 86400));
    }

    private function egyptName(int $i): string
    {
        return $this->firstNames[$i % count($this->firstNames)] . ' ' . $this->lastNames[($i * 7) % count($this->lastNames)];
    }

    public function run(): void
    {
        $this->passwordHash = Hash::make('password');
        (new EgyptianDataSeeder)->run();
        mt_srand(424242);

        $mainTeam = Team::where('slug', 'baltim-branch')->firstOrFail();
        $mainOwner = User::where('email', 'mahmoud@example.com')->firstOrFail();

        $saleSeq = 0;
        $returnSeq = 0;
        $paySeq = 0;

        // ---- عملاء إضافيون للفرع الرئيسي (81 - 200) وحسابات بوابة لهم ----
        $portalUsers = [];
        for ($i = 1; $i <= 120; $i++) {
            $phone = $this->egyptPhone(80 + $i);
            $portalUsers[] = User::firstOrCreate(['email' => "portal{$i}@example.com"], [
                'name' => $this->egyptName(500 + $i),
                'password' => $this->passwordHash,
                'email_verified_at' => now(),
                'role' => UserType::USER->value,
                'phone' => $phone,
                'address' => 'مصر - ' . ['كفر الشيخ - بلطيم', 'المنصورة', 'طنطا', 'القاهرة', 'الجيزة', 'الزقازيق', 'دمنهور', 'أسيوط'][$i % 8],
                'currency' => 'EGP',
                'salary' => $i % 3 === 0 ? mt_rand(3000, 20000) : null,
                'min_spending_limit' => 0,
                'max_spending_limit' => mt_rand(5000, 40000),
                'max_debt_limit' => mt_rand(1000, 15000),
            ]);
        }

        for ($i = 81; $i <= 200; $i++) {
            MerchantCustomer::firstOrCreate(
                ['team_id' => $mainTeam->id, 'phone' => $this->egyptPhone($i)],
                [
                    'name' => $this->egyptName(900 + $i),
                    'email' => "customer{$i}@example.com",
                    'balance' => $i % 3 === 0 ? mt_rand(200, 15000) : mt_rand(0, 1500),
                    'credit_balance' => $i % 4 === 0 ? mt_rand(500, 5000) : 0,
                    'is_active' => $i <= 197,
                ]
            );
        }

        foreach ($portalUsers as $idx => $user) {
            MerchantCustomer::where('team_id', $mainTeam->id)
                ->where('phone', $this->egyptPhone(81 + $idx))
                ->update(['user_id' => $user->id]);
        }

        $mainCtx = $this->buildContextFromDb($mainTeam, $mainOwner, true);
        $this->seedExtraMainProducts($mainCtx);
        $mainCtx = $this->buildContextFromDb($mainTeam, $mainOwner, true);
        $this->seedSalesForTeam($mainCtx, 500, $saleSeq, $returnSeq);
        $this->seedPaymentsForTeam($mainCtx, 250, $paySeq);
        $this->flushStock($mainCtx);

        // ---- 29 فرع مصري جديد --------------------------------------------
        $cities = ['المنصورة', 'طنطا', 'الزقازيق', 'دمنهور', 'المحلة الكبرى', 'بنها', 'شبين الكوم', 'دسوق', 'فوه', 'سيدي سالم', 'الإسكندرية', 'القاهرة', 'الجيزة', 'شبرا الخيمة', 'بور سعيد', 'الإسماعيلية', 'السويس', 'أسيوط', 'سوهاج', 'قنا', 'الأقصر', 'أسوان', 'المنيا', 'بني سويف', 'الفيوم', 'العريش', 'مرسى مطروح', 'الغردقة', 'شرم الشيخ'];

        foreach ($cities as $idx => $city) {
            $n = $idx + 1;
            $owner = User::firstOrCreate(['email' => "branch{$n}@example.com"], [
                'name' => $this->egyptName(2000 + $n) . ' - ' . $city,
                'password' => $this->passwordHash,
                'email_verified_at' => now(),
                'role' => UserType::MERCHANT->value,
                'phone' => $this->egyptPhone(3000 + $n),
                'address' => "مصر - {$city}",
                'currency' => 'EGP',
                'business_name' => "محل {$city}",
                'business_activity' => 'تجارة وتجزئة',
                'business_location' => $city,
            ]);

            $team = Team::firstOrCreate(['slug' => "eg-branch-{$n}"], [
                'name' => "فرع {$city}",
                'description' => "مصر - {$city}",
                'currency' => 'EGP',
                'is_active' => true,
            ]);
            $team->members()->syncWithoutDetaching([$owner->id => ['role' => 'owner']]);

            if (Account::where('team_id', $team->id)->doesntExist()) {
                (new ChartOfAccountsSeeder)->run($team);
            }

            $ctx = ['team' => $team, 'owner' => $owner, 'customers' => [], 'products' => [], 'accounts' => [], 'categories' => []];

            foreach (['مواد غذائية', 'أدوات منزلية', 'ملابس', 'إلكترونيات', 'عناية شخصية', 'منظفات'] as $ci => $catName) {
                $ctx['categories'][] = MerchantCategory::firstOrCreate(
                    ['team_id' => $team->id, 'name' => $catName],
                    ['icon' => 'heroicon-o-tag', 'color' => ['#2563eb', '#059669', '#d97706', '#7c3aed', '#db2777', '#0891b2'][$ci]]
                )->id;
            }

            $bank = MerchantPaymentAccount::firstOrCreate(
                ['team_id' => $team->id, 'account_number' => '6221' . str_pad((string) (10000000 + $n * 977), 12, '0', STR_PAD_LEFT)],
                ['type' => MerchantPaymentAccountType::BANK, 'name' => 'البنك الأهلي المصري', 'is_default' => true, 'is_active' => true]
            );
            $wallet = MerchantPaymentAccount::firstOrCreate(
                ['team_id' => $team->id, 'account_number' => $owner->phone],
                ['type' => MerchantPaymentAccountType::CARD, 'name' => 'فودافون كاش', 'is_default' => false, 'is_active' => true]
            );
            $ctx['accounts'] = [$bank->id, $wallet->id];

            $suppliers = [];
            for ($i = 1; $i <= 5; $i++) {
                $suppliers[] = Supplier::firstOrCreate(
                    ['team_id' => $team->id, 'phone' => $this->egyptPhone(4000 + $n * 10 + $i)],
                    ['name' => ['شركة النيل للتوزيع', 'مؤسسة الدلتا', 'الجمهورية للأغذية', 'شركة النور', 'مؤسسة الإخلاص'][$i - 1] . " - {$city}", 'email' => "supplier-b{$n}-{$i}@example.com", 'tax_number' => str_pad((string) (200000000 + $n * 1000 + $i * 137), 9, '0', STR_PAD_LEFT), 'balance' => mt_rand(0, 20000), 'is_active' => true]
                );
            }

            for ($i = 1; $i <= 3; $i++) {
                Distributor::firstOrCreate(
                    ['team_id' => $team->id, 'phone' => $this->egyptPhone(4500 + $n * 10 + $i)],
                    ['supplier_id' => $suppliers[($i - 1) % count($suppliers)]->id, 'name' => "موزع {$city} - {$i}", 'contact_info' => "توزيع داخل {$city} - مصر", 'is_active' => true]
                );
            }

            for ($i = 1; $i <= 15; $i++) {
                $customer = MerchantCustomer::firstOrCreate(
                    ['team_id' => $team->id, 'phone' => $this->egyptPhone(5000 + $n * 100 + $i)],
                    ['name' => $this->egyptName(3000 + $n * 100 + $i), 'email' => "customer-b{$n}-{$i}@example.com", 'balance' => mt_rand(0, 8000), 'credit_balance' => $i % 4 === 0 ? mt_rand(300, 3000) : 0, 'is_active' => $i <= 14]
                );
                $ctx['customers'][] = $customer->id;
            }

            foreach ($this->templates as $ti => [$name, $price, $cost, $unit]) {
                $product = MerchantProduct::firstOrCreate(
                    ['team_id' => $team->id, 'barcode' => '622' . str_pad((string) (3000000000 + $n * 100000 + $ti * 137), 10, '0', STR_PAD_LEFT)],
                    [
                        'supplier_id' => $suppliers[$ti % count($suppliers)]->id,
                        'name' => $name,
                        'sku' => "EG{$n}-" . str_pad((string) ($ti + 1), 3, '0', STR_PAD_LEFT),
                        'price' => round($price * mt_rand(90, 112) / 100, 2),
                        'cost' => round($cost * mt_rand(90, 110) / 100, 2),
                        'stock_quantity' => mt_rand(10, 200),
                        'unit' => $unit,
                        'is_active' => true,
                        'description' => "منتج مصري - {$city}",
                    ]
                );
                $ctx['products'][] = ['id' => $product->id, 'name' => $product->name, 'price' => (float) $product->price, 'cost' => (float) $product->cost, 'stock' => (float) $product->stock_quantity];
            }

            $this->seedSalesForTeam($ctx, 50, $saleSeq, $returnSeq);
            $this->seedPaymentsForTeam($ctx, 10, $paySeq);
            $this->flushStock($ctx);
        }

        $this->seedBudgets($portalUsers);
        $this->seedLegacyEcosystem($mainTeam, $mainOwner);
        $this->seedInventoryCounts($mainCtx, $mainOwner);
        $this->seedFeedbacks($portalUsers, $mainTeam);
        $this->seedFiscalClosing($mainTeam, $mainOwner);

        $this->command?->info('=== Massive EgyptianDataSeeder اكتمل ===');
        $this->command?->info('مستخدمين: ' . User::count() . ' | فروع: ' . Team::count()
            . ' | منتجات: ' . MerchantProduct::count() . ' | عملاء: ' . MerchantCustomer::count()
            . ' | موردين: ' . Supplier::count() . ' | موزعين: ' . Distributor::count());
        $this->command?->info('مبيعات: ' . PosSale::count() . ' | أصناف مباعة: ' . PosSaleItem::count()
            . ' | مرتجعات: ' . PosSaleReturn::count() . ' | مدفوعات عملاء: ' . MerchantCustomerPayment::count()
            . ' | حركات مخزون: ' . StockMovement::count());
        $this->command?->info('ميزانيات: ' . Budget::count() . ' | طلبات قديمة: ' . UserMerchantOrder::count()
            . ' | قيود محاسبية: ' . \App\Models\JournalEntry::count());
    }

    private function buildContextFromDb(Team $team, User $owner, bool $isMain = false): array
    {
        return [
            'team' => $team,
            'owner' => $owner,
            'isMain' => $isMain,
            'customers' => MerchantCustomer::where('team_id', $team->id)->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'products' => MerchantProduct::where('team_id', $team->id)->get(['id', 'name', 'price', 'cost', 'stock_quantity'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price, 'cost' => (float) $p->cost, 'stock' => (float) $p->stock_quantity])->all(),
            'accounts' => MerchantPaymentAccount::where('team_id', $team->id)->pluck('id')->map(fn ($id) => (int) $id)->all(),
        ];
    }

    private function seedExtraMainProducts(array &$ctx): void
    {
        $team = $ctx['team'];
        $seq = 500000;
        foreach ($this->templates as [$name, $price, $cost, $unit]) {
            foreach ([1, 3] as $pack) {
                $seq++;
                MerchantProduct::firstOrCreate(
                    ['team_id' => $team->id, 'barcode' => '622' . str_pad((string) (500000000 + $seq * 151), 10, '0', STR_PAD_LEFT)],
                    [
                        'name' => $pack === 1 ? ($name . ' - عرض خاص') : ($name . ' (عبوة ×3)'),
                        'sku' => 'MAIN-X' . $seq,
                        'price' => round($price * $pack * 0.9, 2),
                        'cost' => round($cost * $pack * 0.9, 2),
                        'stock_quantity' => mt_rand(15, 300),
                        'unit' => $unit,
                        'is_active' => true,
                        'description' => 'منتج مصري - بلطيم، كفر الشيخ',
                    ]
                );
            }
        }
    }

    private function seedSalesForTeam(array &$ctx, int $count, int &$saleSeq, int &$returnSeq): void
    {
        $team = $ctx['team'];
        $owner = $ctx['owner'];
        if (empty($ctx['customers']) || empty($ctx['products'])) {
            return;
        }

        for ($s = 1; $s <= $count; $s++) {
            $saleSeq++;
            $saleNumber = 'EG26-' . str_pad((string) $saleSeq, 6, '0', STR_PAD_LEFT);
            $date = $this->randDateTime();

            $itemIndexes = array_rand($ctx['products'], mt_rand(2, 5));
            $itemIndexes = is_array($itemIndexes) ? $itemIndexes : [$itemIndexes];

            $lines = [];
            $total = 0.0;
            foreach ($itemIndexes as $pi) {
                $p = &$ctx['products'][$pi];
                $qty = (int) min(mt_rand(1, 4), max(1, (int) floor($p['stock'])));
                $lineTotal = round($p['price'] * $qty, 2);
                $total += $lineTotal;
                $lines[] = ['index' => $pi, 'product' => $p, 'qty' => $qty, 'total' => $lineTotal];
                unset($p);
            }

            $typeIdx = $saleSeq % 3;
            [$paymentType, $paid, $credit] = match ($typeIdx) {
                0 => ['cash', $total, 0.0],
                1 => ['credit', 0.0, $total],
                default => ['partial', round($total * mt_rand(40, 70) / 100, 2), 0.0],
            };
            if ($paymentType === 'partial') {
                $credit = round($total - $paid, 2);
            }

            $method = ['cash', 'card', 'transfer'][$saleSeq % 3];

            $sale = PosSale::firstOrCreate(
                ['team_id' => $team->id, 'sale_number' => $saleNumber],
                [
                    'merchant_customer_id' => $ctx['customers'][array_rand($ctx['customers'])],
                    'total_amount' => $total,
                    'paid_amount' => $paid,
                    'credit_amount' => $credit,
                    'payment_type' => $paymentType,
                    'payment_method' => $method,
                    'merchant_payment_account_id' => $method === 'cash' || empty($ctx['accounts']) ? null : $ctx['accounts'][array_rand($ctx['accounts'])],
                    'payment_reference' => $method === 'cash' ? null : 'REF-' . $saleNumber,
                    'status' => 'completed',
                    'notes' => 'عملية بيع - كفر الشيخ',
                    'sold_by' => $owner->id,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]
            );

            if (! $sale->wasRecentlyCreated) {
                continue;
            }

            $firstItem = null;
            foreach ($lines as $line) {
                $stockBefore = $ctx['products'][$line['index']]['stock'];
                $stockAfter = max(0, $stockBefore - $line['qty']);
                $ctx['products'][$line['index']]['stock'] = $stockAfter;
                $item = PosSaleItem::create([
                    'pos_sale_id' => $sale->id,
                    'merchant_product_id' => $line['product']['id'],
                    'product_name' => $line['product']['name'],
                    'quantity' => $line['qty'],
                    'unit_price' => $line['product']['price'],
                    'total' => $line['total'],
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
                $firstItem ??= ['item' => $item, 'line' => $line];

                StockMovement::create([
                    'team_id' => $team->id,
                    'merchant_product_id' => $line['product']['id'],
                    'movement_type' => 'sale',
                    'direction' => 'out',
                    'quantity' => $line['qty'],
                    'unit_cost' => $line['product']['cost'],
                    'total_cost' => round($line['product']['cost'] * $line['qty'], 2),
                    'quantity_before' => $stockBefore,
                    'quantity_after' => $stockAfter,
                    'reference_type' => PosSale::class,
                    'reference_id' => $sale->id,
                    'journal_entry_id' => null,
                    'notes' => 'بيع POS ' . $saleNumber,
                    'created_by' => $owner->id,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }

            // مرتجع كل 20 فاتورة تقريبًا
            if ($saleSeq % 20 === 0 && $firstItem) {
                $returnSeq++;
                $retNumber = 'RET26-' . str_pad((string) $returnSeq, 6, '0', STR_PAD_LEFT);
                $qty = (int) min(mt_rand(1, 2), (int) $firstItem['line']['qty']);
                $amount = round($qty * $firstItem['line']['product']['price'], 2);
                $retDate = date('Y-m-d H:i:s', strtotime($date) + mt_rand(1, 10) * 86400);

                $return = PosSaleReturn::firstOrCreate(['return_number' => $retNumber], [
                    'team_id' => $team->id,
                    'pos_sale_id' => $sale->id,
                    'return_type' => 'return',
                    'refund_method' => 'cash',
                    'returned_amount' => $amount,
                    'exchange_amount' => 0,
                    'price_difference' => 0,
                    'refunded_to_customer' => $amount,
                    'charged_to_customer' => 0,
                    'credit_note_amount' => 0,
                    'receivable_reduction_amount' => $paymentType === 'cash' ? 0 : $amount,
                    'status' => 'completed',
                    'notes' => 'مرتجع - العميل غيّر رأيه',
                    'processed_by' => $owner->id,
                    'created_at' => $retDate,
                    'updated_at' => $retDate,
                ]);

                if ($return->wasRecentlyCreated) {
                    PosSaleReturnItem::create([
                        'pos_sale_return_id' => $return->id,
                        'pos_sale_item_id' => $firstItem['item']->id,
                        'merchant_product_id' => $firstItem['line']['product']['id'],
                        'product_name' => $firstItem['line']['product']['name'],
                        'quantity_returned' => $qty,
                        'unit_price' => $firstItem['line']['product']['price'],
                        'total_price' => $amount,
                        'unit_cost' => $firstItem['line']['product']['cost'],
                        'return_reason' => 'changed_mind',
                        'item_condition' => 'resellable',
                        'created_at' => $retDate,
                        'updated_at' => $retDate,
                    ]);

                    foreach ($ctx['products'] as &$p) {
                        if ($p['id'] === $firstItem['line']['product']['id']) {
                            $before = $p['stock'];
                            $p['stock'] += $qty;
                            StockMovement::create([
                                'team_id' => $team->id, 'merchant_product_id' => $p['id'],
                                'movement_type' => 'sale_return', 'direction' => 'in',
                                'quantity' => $qty, 'unit_cost' => $p['cost'],
                                'total_cost' => round($p['cost'] * $qty, 2),
                                'quantity_before' => $before, 'quantity_after' => $p['stock'],
                                'reference_type' => PosSaleReturn::class, 'reference_id' => $return->id,
                                'journal_entry_id' => null, 'notes' => 'مرتجع ' . $retNumber,
                                'created_by' => $owner->id, 'created_at' => $retDate, 'updated_at' => $retDate,
                            ]);
                            break;
                        }
                    }
                    unset($p);
                }
            }
        }
    }

    private function seedPaymentsForTeam(array $ctx, int $count, int &$paySeq): void
    {
        $team = $ctx['team'];
        $owner = $ctx['owner'];
        if (empty($ctx['customers'])) {
            return;
        }

        for ($i = 1; $i <= $count; $i++) {
            $paySeq++;
            $amount = mt_rand(100, 8000);
            MerchantCustomerPayment::firstOrCreate(
                ['team_id' => $team->id, 'reference_number' => 'PAY26-' . str_pad((string) $paySeq, 6, '0', STR_PAD_LEFT)],
                [
                    'merchant_customer_id' => $ctx['customers'][array_rand($ctx['customers'])],
                    'merchant_payment_account_id' => empty($ctx['accounts']) ? null : $ctx['accounts'][array_rand($ctx['accounts'])],
                    'payment_method' => ['cash', 'card', 'wallet', 'transfer'][$paySeq % 4],
                    'amount' => $amount,
                    'applied_to_balance' => $amount,
                    'surplus_to_credit' => 0,
                    'notes' => 'سداد من عميل - مصر',
                    'received_by' => $owner->id,
                    'created_at' => $this->randDateTime(),
                    'updated_at' => $this->randDateTime(),
                ]
            );
        }
    }

    private function flushStock(array $ctx): void
    {
        foreach ($ctx['products'] as $p) {
            MerchantProduct::where('id', $p['id'])->update(['stock_quantity' => $p['stock']]);
        }
    }

    private function seedBudgets(array $portalUsers): void
    {
        $mainTeam = Team::where('slug', 'baltim-branch')->first();
        $catNames = ['طعام وبقالة', 'مواصلات', 'فواتير وخدمات', 'تسوق'];

        foreach (array_slice($portalUsers, 0, 100) as $idx => $user) {
            $limit = mt_rand(3000, 30000);
            $spentPct = mt_rand(15, 95);
            $spent = round($limit * $spentPct / 100, 2);

            $budget = Budget::firstOrCreate(
                ['user_id' => $user->id, 'name' => 'ميزانية شهرية'],
                ['team_id' => $mainTeam?->id, 'description' => 'ميزانية مصروفات شهرية بالجنيه المصري', 'period' => 'monthly', 'total_limit' => $limit, 'spent_amount' => $spent, 'remaining_amount' => round($limit - $spent, 2), 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'alert_percentage' => 80, 'is_active' => true, 'auto_renew' => true]
            );

            $catSpent = 0;
            foreach ($catNames as $ci => $catName) {
                $catLimit = round($limit / count($catNames), 2);
                $catAmount = round($catLimit * mt_rand(20, 100) / 100, 2);
                $catSpent += $catAmount;
                BudgetCategory::firstOrCreate(
                    ['budget_id' => $budget->id, 'name' => $catName],
                    ['team_id' => $mainTeam?->id, 'user_id' => $user->id, 'description' => $catName, 'budget_limit' => $catLimit, 'spent_amount' => $catAmount, 'icon' => 'banknotes', 'color' => ['#2563eb', '#059669', '#d97706', '#db2777'][$ci], 'is_active' => true, 'sort_order' => $ci]
                );
            }

            if ($spentPct >= 80) {
                BudgetAlert::firstOrCreate(
                    ['budget_id' => $budget->id, 'title' => 'تنبيه اقتراب حد الميزانية'],
                    ['team_id' => $mainTeam?->id, 'user_id' => $user->id, 'budget_category_id' => null, 'type' => $spentPct >= 95 ? 'exceeded' : 'warning', 'message' => "صرفت {$spentPct}% من الميزانية الشهرية", 'trigger_percentage' => $spentPct, 'current_amount' => $spent, 'is_read' => $idx % 2 === 0, 'read_at' => $idx % 2 === 0 ? now() : null]
                );
            }
        }
    }

    /** المنظومة القديمة: UserMerchants + منتجاتهم وطلباتهم ومحفظاتهم وكشوفهم */
    private function seedLegacyEcosystem(Team $team, User $owner): void
    {
        $shopNames = ['بقالة النور', 'سوبر ماركت السلام', 'محل الأمل', 'معرض التوفيق', 'بقالة الريان', 'سوبر ماركت المدينة', 'محل الخير', 'ماركت النصر', 'بقالة الإيمان', 'محل السلامة', 'سوبر ماركت الهدى', 'محل البركة', 'ماركت الصفا', 'بقالة الأخوة', 'محل النور', 'سوبر ماركت العائلة', 'محل التفاؤل', 'ماركت الدلتا', 'بقالة الربيع', 'محل المستقبل', 'سوبر ماركت الأمين', 'محل الرحمة', 'ماركت الوفاء', 'بقالة الصدق', 'محل الأمانة'];
        $orderSeq = 0;

        foreach ($shopNames as $mi => $shopName) {
            $merchant = UserMerchant::firstOrCreate(
                ['team_id' => $team->id, 'phone' => $this->egyptPhone(8000 + $mi)],
                ['user_id' => $owner->id, 'name' => $shopName, 'email' => "shop{$mi}@example.com", 'information' => 'محل مصري - بلطيم، كفر الشيخ', 'is_active' => true, 'balance' => mt_rand(0, 5000)]
            );

            $wallet = UserMerchantWallet::firstOrCreate(
                ['user_merchant_id' => $merchant->id, 'bank_name' => 'بنك مصر'],
                ['team_id' => $team->id, 'account_name' => $shopName, 'bank_account_number' => '6221' . str_pad((string) (20000000 + $mi * 331), 12, '0', STR_PAD_LEFT), 'is_active' => true]
            );

            $products = [];
            for ($pi = 0; $pi < 8; $pi++) {
                [$name, $price, $cost, $unit] = $this->templates[($mi * 3 + $pi) % count($this->templates)];
                $products[] = UserMerchantProduct::firstOrCreate(
                    ['team_id' => $team->id, 'user_merchant_id' => $merchant->id, 'barcode' => '622' . str_pad((string) (700000000 + $mi * 1000 + $pi * 137), 10, '0', STR_PAD_LEFT)],
                    ['name' => $name, 'price' => $price, 'description' => 'منتج مصري', 'brand' => 'مصري', 'is_active' => true]
                );
            }

            $runningBalance = 0;
            for ($oi = 1; $oi <= 6; $oi++) {
                $orderSeq++;
                $date = $this->randDateTime();
                $picked = collect($products)->shuffle()->take(mt_rand(1, 3));
                $total = 0.0;
                $lines = [];
                foreach ($picked as $prod) {
                    $qty = mt_rand(1, 3);
                    $lineTotal = round((float) $prod->price * $qty, 2);
                    $total += $lineTotal;
                    $lines[] = ['product' => $prod, 'qty' => $qty, 'total' => $lineTotal];
                }

                $order = UserMerchantOrder::firstOrCreate(
                    ['team_id' => $team->id, 'order_number' => 'LEG26-' . str_pad((string) $orderSeq, 6, '0', STR_PAD_LEFT)],
                    ['user_merchant_id' => $merchant->id, 'user_id' => $owner->id, 'note' => 'طلب مصري - بلطيم', 'total_price' => $total, 'created_at' => $date, 'updated_at' => $date]
                );

                if (! $order->wasRecentlyCreated) {
                    $runningBalance += $total;
                    continue;
                }

                foreach ($lines as $line) {
                    UserMerchantOrderItem::create([
                        'team_id' => $team->id,
                        'user_merchant_order_id' => $order->id,
                        'user_merchant_product_id' => $line['product']->id,
                        'unit' => 'حبه',
                        'quantity' => $line['qty'],
                        'price' => $line['product']->price,
                        'total_price' => $line['total'],
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);
                }

                $runningBalance += $total;
                UserMerchantAccountStatement::create([
                    'team_id' => $team->id, 'user_id' => $owner->id, 'user_merchant_id' => $merchant->id,
                    'debit_amount' => $total, 'credit_amount' => 0, 'balance' => $runningBalance, 'transaction_type' => 'order',
                    'reference_type' => 'order', 'reference_id' => $order->id,
                    'description' => 'طلب ' . $order->order_number,
                    'transaction_date' => substr($date, 0, 10),
                    'created_at' => $date, 'updated_at' => $date,
                ]);

                UserMerchantAccountEntry::create([
                    'team_id' => $team->id, 'user_id' => $owner->id, 'user_merchant_id' => $merchant->id,
                    'entry_number' => 'LEGENT-' . str_pad((string) $orderSeq, 6, '0', STR_PAD_LEFT),
                    'entry_type' => 'debit', 'amount' => $total, 'debit_amount' => $total, 'credit_amount' => 0,
                    'description' => 'طلب ' . $order->order_number, 'reference_type' => UserMerchantOrder::class, 'reference_id' => $order->id,
                    'balance_after' => $runningBalance, 'entry_date' => substr($date, 0, 10), 'created_by' => $owner->id,
                    'created_at' => $date, 'updated_at' => $date,
                ]);
            }

            for ($ti = 1; $ti <= 4; $ti++) {
                $txSeq = $mi * 10 + $ti;
                UserMerchantPaymentTransaction::firstOrCreate(
                    ['transaction_number' => 'TXN26-' . str_pad((string) $txSeq, 6, '0', STR_PAD_LEFT)],
                    ['team_id' => $team->id, 'user_id' => $owner->id, 'user_merchant_id' => $merchant->id, 'user_merchant_wallet_id' => $wallet->id, 'amount' => mt_rand(100, 5000), 'payment_method' => 'cash', 'status' => 'completed', 'notes' => 'سداد نقدي', 'reference_number' => 'REF-TXN-' . $txSeq, 'payment_date' => substr($this->randDateTime(), 0, 10)]
                );
            }
        }
    }

    private function seedInventoryCounts(array $ctx, User $owner): void
    {
        $team = $ctx['team'];
        foreach ([['draft', 'جرد بداية العام'], ['completed', 'جرد نصف سنوي'], ['approved', 'جرد سنوي']] as $ci => [$status, $note]) {
            $count = InventoryCount::firstOrCreate(
                ['count_number' => 'CNT26-' . ($ci + 1)],
                ['team_id' => $team->id, 'count_date' => '2026-0' . (2 + $ci * 3) . '-15', 'fiscal_year' => 2026, 'status' => $status, 'notes' => $note, 'created_by' => $owner->id, 'approved_by' => $status === 'approved' ? $owner->id : null, 'approved_at' => $status === 'approved' ? now() : null]
            );
            if (! $count->wasRecentlyCreated || empty($ctx['products'])) {
                continue;
            }

            $bookTotal = 0.0;
            $countedTotal = 0.0;
            foreach (array_slice($ctx['products'], 0, 20) as $p) {
                $bookQty = $p['stock'];
                $countedQty = max(0, $bookQty + mt_rand(-3, 2));
                $bookTotal += $bookQty * $p['cost'];
                $countedTotal += $countedQty * $p['cost'];
                InventoryCountItem::create([
                    'inventory_count_id' => $count->id, 'merchant_product_id' => $p['id'], 'product_name' => $p['name'],
                    'unit' => 'قطعة', 'book_quantity' => $bookQty, 'counted_quantity' => $countedQty,
                    'variance_quantity' => $countedQty - $bookQty, 'unit_cost' => $p['cost'],
                    'book_value' => round($bookQty * $p['cost'], 2), 'counted_value' => round($countedQty * $p['cost'], 2),
                    'variance_value' => round(($countedQty - $bookQty) * $p['cost'], 2), 'notes' => 'جرد مصري',
                ]);
            }
            $count->update(['total_book_value' => round($bookTotal, 2), 'total_counted_value' => round($countedTotal, 2), 'variance_value' => round($countedTotal - $bookTotal, 2)]);
        }
    }

    private function seedFeedbacks(array $portalUsers, Team $team): void
    {
        $topics = [
            ['suggestion', 'اقتراح إضافة فودافون كاش للمدفوعات', 'ياريت تضيفوا فودافون كاش كطريقة دفع أساسية.'],
            ['bug_report', 'مشكلة في تقرير المبيعات', 'تقرير اليوم بيظهر مبيعات كفر الشيخ متأخرة شوية.'],
            ['other', 'طلب تفعيل الفرع الجديد', 'محتاجين نفتح فرع في المنصورة قريب.'],
            ['suggestion', 'طباعة الفاتورة بالعربي', 'أفضّل فاتورة عربية كاملة بالجنيه المصري.'],
        ];
        foreach ($topics as $i => [$type, $title, $content]) {
            for ($j = 0; $j < 8; $j++) {
                SystemFeedback::firstOrCreate(
                    ['user_id' => $portalUsers[($i * 8 + $j) % count($portalUsers)]->id, 'title' => $title . ' - ' . ($j + 1)],
                    ['team_id' => $team->id, 'type' => $type, 'content' => $content, 'status' => 'pending']
                );
            }
        }
    }

    private function seedFiscalClosing(Team $team, User $owner): void
    {
        $revenue = (float) PosSale::where('team_id', $team->id)->sum('total_amount');
        FiscalYearClosing::firstOrCreate(
            ['team_id' => $team->id, 'fiscal_year' => 2025],
            [
                'closing_date' => '2025-12-31', 'status' => 'closed',
                'total_revenue' => $revenue, 'total_expense' => round($revenue * 0.62, 2),
                'net_income' => round($revenue * 0.38, 2),
                'retained_earnings_before' => 0, 'retained_earnings_after' => round($revenue * 0.38, 2),
                'journal_entry_id' => null, 'notes' => 'إغلاق سنوي مصري', 'closed_by' => $owner->id, 'posted_at' => '2026-01-05 10:00:00',
            ]
        );
    }
}
