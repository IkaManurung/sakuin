<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Envelope;
use App\Models\User;
use App\Models\Wallet;

class CommandParserService
{
    public function parse(User $user, string $input): array
    {
        $raw = trim($input);
        $lower = mb_strtolower($raw);

        $amount = 0;
        if (preg_match('/\b(\d+(?:[.,]\d+)?)\s*(k|rb|ribu|jt|juta)?\b/u', $lower, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $unit = $m[2] ?? '';
            $amount = match ($unit) {
                'k', 'rb', 'ribu' => (int) round($num * 1000),
                'jt', 'juta' => (int) round($num * 1000000),
                default => (int) round($num),
            };
        }

        $splitCount = 1;
        if (preg_match('/\/(\d+)\b/', $lower, $m)) {
            $splitCount = max(1, (int) $m[1]);
        }

        $envelope = null;
        if (preg_match('/#([a-z0-9_-]+)/u', $lower, $m)) {
            $envelope = Envelope::where('user_id', $user->id)
                ->where('tag_slug', $m[1])
                ->first();
        }

        $wallet = Wallet::where('user_id', $user->id)->get()->first(
            fn ($w) => preg_match('/\b' . preg_quote(mb_strtolower($w->slug), '/') . '\b/u', $lower)
        ) ?? Wallet::where('user_id', $user->id)->first();

        $category = Category::where(function ($q) use ($user) {
            $q->whereNull('user_id')->orWhere('user_id', $user->id);
        })->get()->first(function ($cat) use ($lower) {
            foreach ((array) $cat->keywords as $kw) {
                if ($kw !== '' && str_contains($lower, mb_strtolower($kw))) {
                    return true;
                }
            }
            return false;
        });

        $desc = preg_replace('/\b\d+(?:[.,]\d+)?\s*(k|rb|ribu|jt|juta)?\b/u', '', $raw);
        $desc = preg_replace('/\/\d+\b/', '', $desc);
        $desc = preg_replace('/#[a-z0-9_-]+/iu', '', $desc);
        if ($wallet) {
            $desc = preg_replace('/\b' . preg_quote($wallet->slug, '/') . '\b/iu', '', $desc);
        }
        $desc = trim(preg_replace('/\s+/', ' ', $desc));

        return [
            'raw_command' => $raw,
            'description' => $desc ?: 'Transaksi cepat',
            'amount' => $amount,
            'split_count' => $splitCount,
            'is_split' => $splitCount > 1,
            'wallet_id' => $wallet?->id,
            'envelope_id' => $envelope?->id,
            'category_id' => $category?->id,
        ];
    }
}