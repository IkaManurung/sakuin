<?php

namespace App\Services;

class DebtSimplificationService
{
    /**
     * @param  array<int|string, int>  $netBalances
     * @return array<int, array{from: int|string, to: int|string, amount: int}>
     */
    public function simplify(array $netBalances): array
    {
        $debtors = [];
        $creditors = [];

        foreach ($netBalances as $memberId => $balance) {
            if ($balance < 0) {
                $debtors[] = ['id' => $memberId, 'amount' => abs($balance)];
            } elseif ($balance > 0) {
                $creditors[] = ['id' => $memberId, 'amount' => $balance];
            }
        }

        usort($debtors, fn ($a, $b) => $b['amount'] <=> $a['amount']);
        usort($creditors, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        $settlements = [];
        $i = $j = 0;

        while ($i < count($debtors) && $j < count($creditors)) {
            $settle = min($debtors[$i]['amount'], $creditors[$j]['amount']);
            if ($settle > 0) {
                $settlements[] = [
                    'from' => $debtors[$i]['id'],
                    'to' => $creditors[$j]['id'],
                    'amount' => $settle,
                ];
            }

            $debtors[$i]['amount'] -= $settle;
            $creditors[$j]['amount'] -= $settle;

            if ($debtors[$i]['amount'] === 0) {
                $i++;
            }
            if ($creditors[$j]['amount'] === 0) {
                $j++;
            }
        }

        return $settlements;
    }
}