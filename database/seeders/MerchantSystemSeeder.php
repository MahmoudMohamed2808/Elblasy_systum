<?php

namespace Database\Seeders;

use App\Enums\MerchantPaymentAccountType;
use App\Enums\UserType;
use App\Models\MerchantCustomer;
use App\Models\MerchantPaymentAccount;
use App\Models\MerchantProduct;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MerchantSystemSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = User::factory()->merchant()->create([
            'name' => 'تاجر تجريبي',
            'email' => 'merchant@example.com',
            'password' => Hash::make('password'),
        ]);

        $team = Team::create([
            'name' => 'فرع بلطيم - كفر الشيخ',
            'slug' => 'baltim-branch',
            'description' => 'مصر - كفر الشيخ - بلطيم',
        ]);

        $team->members()->attach($merchant, ['role' => 'owner']);

        (new ChartOfAccountsSeeder)->run($team);

        MerchantPaymentAccount::create([
            'team_id' => $team->id,
            'type' => MerchantPaymentAccountType::BANK,
            'name' => 'البنك الأهلي المصري',
            'account_number' => '6221000012345678901',
            'is_default' => true,
        ]);

        MerchantPaymentAccount::create([
            'team_id' => $team->id,
            'type' => MerchantPaymentAccountType::CARD,
            'name' => 'فودافون كاش',
            'account_number' => '0100000001',
            'is_default' => true,
        ]);

        MerchantProduct::create([
            'team_id' => $team->id,
            'name' => 'شامبو',
            'barcode' => '0001',
            'sku' => 'SH-001',
            'price' => 85.00,
            'cost' => 55.00,
            'stock_quantity' => 100,
            'unit' => 'قطعة',
        ]);

        MerchantProduct::create([
            'team_id' => $team->id,
            'name' => 'زيت شعر',
            'sku' => 'HS-002',
            'price' => 65.00,
            'cost' => 40.00,
            'stock_quantity' => 50,
            'unit' => 'قطعة',
        ]);

        $user = User::factory()->user()->create([
            'name' => 'مستخدم تجريبي',
            'email' => 'user@example.com',
            'password' => Hash::make('password'),
        ]);

        $userTeam = Team::create([
            'name' => 'حسابي الشخصي',
            'slug' => 'personal-account',
        ]);

        $userTeam->members()->attach($user, ['role' => 'owner']);

        MerchantCustomer::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'name' => 'عميل نقدي',
            'phone' => '0100000001',
            'email' => $user->email,
        ]);
    }
}
