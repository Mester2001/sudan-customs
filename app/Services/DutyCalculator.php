<?php

namespace App\Services;

use App\Models\Declaration;
use App\Models\HsCode;

/**
 * حساب الرسوم الجمركية لكل صنف ثم للبيان كاملاً.
 *
 * التسلسل (كل ضريبة تُحسب على الوعاء الذي يشمل ما قبلها):
 *   القيمة الجمركية (جنيه) = القيمة CIF بالعملة الأجنبية × سعر الصرف
 *   الرسم الجمركي          = القيمة الجمركية × نسبة الرسم
 *   رسم الإنتاج            = (القيمة الجمركية + الرسم الجمركي) × نسبة رسم الإنتاج
 *   القيمة المضافة         = (القيمة الجمركية + الرسم الجمركي + رسم الإنتاج) × نسبة القيمة المضافة
 *   رسوم الخدمات (للبيان)  = max(مجموع القيمة الجمركية × النسبة، الحد الأدنى)
 *
 * الصادرات: لا رسم جمركي ولا قيمة مضافة، رسوم الخدمات فقط.
 */
class DutyCalculator
{
    public function calculateItem(HsCode $hs, float $valueForeign, float $exchangeRate, bool $isExport = false): array
    {
        $customsValue = round($valueForeign * $exchangeRate, 2);

        $dutyRate   = $isExport ? 0.0 : (float) $hs->duty_rate;
        $exciseRate = $isExport ? 0.0 : (float) $hs->excise_rate;
        $vatRate    = $isExport ? 0.0 : (float) $hs->vat_rate;

        $duty   = round($customsValue * $dutyRate / 100, 2);
        $excise = round(($customsValue + $duty) * $exciseRate / 100, 2);
        $vat    = round(($customsValue + $duty + $excise) * $vatRate / 100, 2);

        return [
            'customs_value' => $customsValue,
            'duty_rate'     => $dutyRate,
            'excise_rate'   => $exciseRate,
            'vat_rate'      => $vatRate,
            'duty'          => $duty,
            'excise'        => $excise,
            'vat'           => $vat,
        ];
    }

    public function serviceFee(float $customsValue): float
    {
        if ($customsValue <= 0) {
            return 0.0;
        }
        $fee = round($customsValue * config('customs.service_fee_rate') / 100, 2);

        return max($fee, (float) config('customs.service_fee_min'));
    }

    /** يعيد حساب كل أصناف البيان ومجاميعه بناءً على نسب التعريفة الحالية ويحفظها. */
    public function assess(Declaration $declaration): Declaration
    {
        $declaration->loadMissing('items.hsCode');
        $isExport = $declaration->type === 'export';
        $totals = ['customs_value' => 0, 'duty' => 0, 'excise' => 0, 'vat' => 0];

        foreach ($declaration->items as $item) {
            $calc = $this->calculateItem($item->hsCode, (float) $item->value_foreign, (float) $declaration->exchange_rate, $isExport);
            $item->update($calc);
            foreach ($totals as $k => $v) {
                $totals[$k] = round($v + $calc[$k], 2);
            }
        }

        $serviceFee = $this->serviceFee($totals['customs_value']);

        $declaration->update([
            'customs_value' => $totals['customs_value'],
            'duty_total'    => $totals['duty'],
            'excise_total'  => $totals['excise'],
            'vat_total'     => $totals['vat'],
            'service_fee'   => $serviceFee,
            'grand_total'   => round($totals['duty'] + $totals['excise'] + $totals['vat'] + $serviceFee, 2),
        ]);

        return $declaration;
    }
}
