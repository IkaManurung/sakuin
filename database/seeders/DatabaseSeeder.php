<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Envelope;
use App\Models\IncomeSchedule;
use App\Models\SplitBill;
use App\Models\SplitBillItem;
use App\Models\SplitGroup;
use App\Models\SplitMember;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@sakuin.test'],
            [
                'name' => 'Raka Mahasiswa',
                'password' => Hash::make('password'),
                'payment_info' => [
                    'bca' => '1234567890 a.n Raka',
                    'gopay' => '081234567890',
                ],
            ]
        );

        $bca = Wallet::updateOrCreate(
            ['user_id' => $user->id, 'slug' => 'bca'],
            ['name' => 'BCA', 'balance' => 1850000]
        );
        $gopay = Wallet::updateOrCreate(
            ['user_id' => $user->id, 'slug' => 'gopay'],
            ['name' => 'GoPay', 'balance' => 150000]
        );

        $jajan = Envelope::firstOrCreate(
            ['user_id' => $user->id, 'tag_slug' => 'jajan'],
            ['name' => 'Uang Jajan', 'type' => 'personal', 'allocated_amount' => 800000, 'is_locked' => false, 'monthly_budget' => 1200000]
        );
        $himpunan = Envelope::firstOrCreate(
            ['user_id' => $user->id, 'tag_slug' => 'himpunan'],
            ['name' => 'Kas Himpunan', 'type' => 'organization', 'allocated_amount' => 700000, 'is_locked' => true]
        );
        $smoother = Envelope::firstOrCreate(
            ['user_id' => $user->id, 'tag_slug' => 'smoother'],
            ['name' => 'Cadangan Proyek', 'type' => 'smoother', 'allocated_amount' => 500000, 'is_locked' => true]
        );

        $makan = Category::firstOrCreate(
            ['user_id' => null, 'name' => 'Makan & Minum', 'type' => 'expense'],
            ['keywords' => ['geprek', 'kopi', 'warteg', 'bakso', 'mie', 'nasi']]
        );
        $event = Category::firstOrCreate(
            ['user_id' => null, 'name' => 'Kebutuhan Acara', 'type' => 'expense'],
            ['keywords' => ['banner', 'cetak', 'print', 'konsumsi']]
        );

        IncomeSchedule::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Honor Asdos Web'],
            [
                'source_envelope_id' => $smoother->id,
                'target_envelope_id' => $jajan->id,
                'total_amount' => 1500000,
                'monthly_payout' => 500000,
                'months_total' => 3,
                'months_released' => 1,
                'next_release_date' => now()->addMonth()->startOfMonth(),
                'status' => 'active',
            ]
        );

        Transaction::firstOrCreate(
            ['user_id' => $user->id, 'description' => 'Ayam geprek siang'],
            [
                'wallet_id' => $gopay->id,
                'envelope_id' => $jajan->id,
                'category_id' => $makan->id,
                'type' => 'expense',
                'amount' => 18000,
                'raw_command' => 'geprek 18k gopay',
                'transaction_date' => now()->subDay(),
            ]
        );

        Transaction::firstOrCreate(
            ['user_id' => $user->id, 'description' => 'Cetak banner seminar'],
            [
                'wallet_id' => $bca->id,
                'envelope_id' => $himpunan->id,
                'category_id' => $event->id,
                'type' => 'expense',
                'amount' => 120000,
                'raw_command' => 'cetak banner 120k bca #himpunan',
                'transaction_date' => now()->subDays(2),
            ]
        );

        $group = SplitGroup::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Grup KKN'],
            ['invite_token' => Str::lower(Str::random(10))]
        );
        $raka = SplitMember::firstOrCreate(['split_group_id' => $group->id, 'name' => 'Raka', 'is_owner' => true]);
        $nisa = SplitMember::firstOrCreate(['split_group_id' => $group->id, 'name' => 'Nisa', 'contact_wa' => '081200001111']);

        $bill = SplitBill::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Kopi Sore Bareng'],
            [
                'split_group_id' => $group->id,
                'paid_by_member_id' => $raka->id,
                'public_token' => (string) Str::ulid(),
                'subtotal' => 60000,
                'delivery_fee' => 10000,
                'discount_amount' => 10000,
                'grand_total' => 60000,
                'status' => 'open',
            ]
        );

        SplitBillItem::firstOrCreate(
            ['split_bill_id' => $bill->id, 'split_member_id' => $nisa->id, 'item_name' => 'Aren Latte'],
            [
                'base_price' => 30000,
                'proportional_extra' => 5000,
                'proportional_discount' => 5000,
                'final_share' => 30000,
                'is_paid' => false,
            ]
        );
    }
}