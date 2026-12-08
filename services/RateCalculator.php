<?php
/**
 * RateCalculator Service
 * Calculates and compares delivery fees across all active couriers for a company
 * based on destination city, chargeable weight (actual vs volumetric), and COD amount.
 */

class RateCalculator
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Calculate and compare rates for all active couriers.
     *
     * @param int   $companyId
     * @param int   $cityId
     * @param int   $weightGrams
     * @param float $codAmount
     * @param array $dimensions Optional ['length_cm' => float, 'width_cm' => float, 'height_cm' => float]
     * @return array
     * @throws InvalidArgumentException
     */
    public function calculate(
        int $companyId,
        int $cityId,
        int $weightGrams,
        float $codAmount = 0.0,
        array $dimensions = []
    ): array {
        if ($companyId <= 0) {
            throw new InvalidArgumentException('Invalid company_id.');
        }
        if ($cityId <= 0) {
            throw new InvalidArgumentException('Invalid city_id.');
        }
        if ($weightGrams <= 0) {
            throw new InvalidArgumentException('weight_grams must be greater than 0.');
        }
        if ($codAmount < 0) {
            throw new InvalidArgumentException('cod_amount cannot be negative.');
        }

        // Verify city exists
        $cityStmt = $this->pdo->prepare('
            SELECT c.id, c.name AS city_name, d.name AS district_name
            FROM cities c
            INNER JOIN districts d ON d.id = c.district_id
            WHERE c.id = ?
        ');
        $cityStmt->execute([$cityId]);
        $city = $cityStmt->fetch();

        if (!$city) {
            throw new InvalidArgumentException('Destination city not found.');
        }

        // Volumetric weight: (L * W * H cm) / 5000 * 1000 grams
        $volumetricGrams = 0;
        $l = (float) ($dimensions['length_cm'] ?? 0);
        $w = (float) ($dimensions['width_cm'] ?? 0);
        $h = (float) ($dimensions['height_cm'] ?? 0);
        if ($l > 0 && $w > 0 && $h > 0) {
            $volumetricGrams = (int) ceil(($l * $w * $h / 5000) * 1000);
        }

        $chargeableGrams = max($weightGrams, $volumetricGrams);

        // Fetch active couriers and their rate for the mapped city zone
        $sql = '
            SELECT
                cr.id AS courier_id,
                cr.name AS courier_name,
                cr.code AS courier_code,
                cz.id AS zone_id,
                cz.zone_name,
                rt.base_weight_grams,
                rt.base_rate,
                rt.extra_weight_grams,
                rt.extra_rate,
                rt.cod_percentage,
                rt.cod_fixed_fee
            FROM couriers cr
            INNER JOIN city_zone_map czm
                ON czm.courier_id = cr.id AND czm.city_id = ?
            INNER JOIN courier_zones cz
                ON cz.id = czm.zone_id AND cz.courier_id = cr.id
            INNER JOIN courier_rates rt
                ON rt.courier_id = cr.id AND rt.zone_id = cz.id
            WHERE cr.company_id = ?
              AND cr.is_active = 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$cityId, $companyId]);
        $rows = $stmt->fetchAll();

        $rates = [];
        foreach ($rows as $row) {
            $baseWeightGrams  = (int) $row['base_weight_grams'];
            $baseRate         = (float) $row['base_rate'];
            $extraWeightGrams = (int) $row['extra_weight_grams'];
            $extraRate        = (float) $row['extra_rate'];
            $codPercentage    = (float) $row['cod_percentage'];
            $codFixedFee      = (float) $row['cod_fixed_fee'];

            $extraUnits = 0;
            $extraFee   = 0.00;
            if ($chargeableGrams > $baseWeightGrams && $extraWeightGrams > 0) {
                $excessGrams = $chargeableGrams - $baseWeightGrams;
                $extraUnits  = (int) ceil($excessGrams / $extraWeightGrams);
                $extraFee    = round($extraUnits * $extraRate, 2);
            }

            $codFee = 0.00;
            if ($codAmount > 0) {
                $codFee = round(($codAmount * ($codPercentage / 100)) + $codFixedFee, 2);
            }

            $deliveryFee = round($baseRate + $extraFee, 2);
            $totalFee    = round($deliveryFee + $codFee, 2);

            $rates[] = [
                'courier_id'         => (int) $row['courier_id'],
                'courier_name'       => $row['courier_name'],
                'courier_code'       => $row['courier_code'],
                'zone_id'            => (int) $row['zone_id'],
                'zone_name'          => $row['zone_name'],
                'base_weight_grams'  => $baseWeightGrams,
                'base_rate'          => $baseRate,
                'extra_weight_grams' => $extraWeightGrams,
                'extra_units'        => $extraUnits,
                'extra_fee'          => $extraFee,
                'delivery_fee'       => $deliveryFee,
                'cod_fee'            => $codFee,
                'total_fee'          => $totalFee,
                'is_cheapest'        => false,
            ];
        }

        // Sort cheapest total_fee first
        usort($rates, fn(array $a, array $b) => $a['total_fee'] <=> $b['total_fee']);

        if (!empty($rates)) {
            $rates[0]['is_cheapest'] = true;
        }

        return [
            'city' => [
                'id'            => (int) $city['id'],
                'name'          => $city['city_name'],
                'district_name' => $city['district_name'],
            ],
            'weight' => [
                'actual_grams'     => $weightGrams,
                'volumetric_grams' => $volumetricGrams,
                'chargeable_grams' => $chargeableGrams,
            ],
            'cod_amount' => round($codAmount, 2),
            'rates'      => $rates,
        ];
    }
}
