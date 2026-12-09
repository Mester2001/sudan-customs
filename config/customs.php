<?php

// إعدادات الجمارك. القيم هنا افتراضية للتجربة ويجب مراجعتها مع اللوائح الرسمية قبل أي استخدام فعلي.
return [
    // رسوم الخدمات الجمركية كنسبة مئوية من القيمة الجمركية
    'service_fee_rate' => (float) env('CUSTOMS_SERVICE_FEE_RATE', 1),

    // الحد الأدنى لرسوم الخدمات بالجنيه
    'service_fee_min' => (float) env('CUSTOMS_SERVICE_FEE_MIN', 5000),

    // مهلة سداد فاتورة الرسوم بالأيام من تاريخ الإصدار
    'invoice_due_days' => (int) env('CUSTOMS_INVOICE_DUE_DAYS', 15),
];
