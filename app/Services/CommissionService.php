<?php

namespace App\Services;

use App\Models\User;

class CommissionService
{
    /**
     * Calculate commissions for a bill with proper allocation
     *
     * @param string $sellerId
     * @param string $commissionType
     * @param float $commissionValue
     * @param string $commissionBase
     * @param float $billTotal
     * @return array
     */
    public static function calculateCommissions(
        string $sellerId,
        string $commissionType,
        float $commissionValue,
        string $commissionBase,
        float $billTotal
    ): array {
        $seller = User::find($sellerId);
        if (!$seller) return [];

        // Obtener comisiones en cascada y agregar la principal
        $commissions = $seller->getCommissionsUpFlatOrdered();
        array_unshift($commissions, [
            'seller_id' => $sellerId,
            'base' => $commissionBase,
            'value' => $commissionValue,
            'type' => $commissionType
        ]);

        return self::calculateCommissionAmounts($commissions, $billTotal);
    }

    /**
     * Calculate actual commission amounts with proper cascade
     *
     * @param array $commissions
     * @param float $billTotal
     * @return array
     */
    protected static function calculateCommissionAmounts(array $commissions, float $billTotal): array
    {
        if (empty($commissions)) return [];

        // Convertir a porcentaje relativo a total para cascada
        foreach ($commissions as &$commission) {
            $commission['percentage'] = match($commission['base'] ?? null) {
                'total' => $commission['value'] / 100,
                'subtotal' => ($commission['value'] / 100) / 1.16,
                default => 0
            };
        }

        unset($commission);

        // Ordenar de mayor a menor porcentaje
        usort($commissions, fn($a, $b) => $b['percentage'] <=> $a['percentage']);

        // Calcular real_percentage en cascada
        $count = count($commissions);
        for ($i = 0; $i < $count; $i++) {
            $commissions[$i]['real_percentage'] = $i < $count - 1
                ? $commissions[$i]['percentage'] - $commissions[$i + 1]['percentage']
                : $commissions[$i]['percentage'];
        }

        // Calcular montos sobre total
        foreach ($commissions as &$commission) {
            $commission['calculated_on'] = $billTotal;
            $commission['amount'] = $billTotal * $commission['real_percentage'];
        }
        unset($commission);

        return $commissions;
    }

    /**
     * Calculate total commission amount
     *
     * @param array $commissions
     * @return float
     */
    public static function calculateTotalCommission(array $commissions): float
    {
        return array_sum(array_column($commissions, 'amount'));
    }
}
