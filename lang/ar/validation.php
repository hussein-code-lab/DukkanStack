<?php

declare(strict_types=1);

return [
    'accepted' => 'يجب قبول :attribute.',
    'boolean' => 'يجب أن تكون قيمة :attribute صحيحة أو خاطئة.',
    'email' => 'يجب أن يكون :attribute عنوان بريد إلكتروني صحيحاً.',
    'gte' => [
        'numeric' => 'يجب أن تكون قيمة :attribute أكبر من أو تساوي :value.',
    ],
    'in' => 'القيمة المحددة في :attribute غير صالحة.',
    'integer' => 'يجب أن يكون :attribute عدداً صحيحاً.',
    'max' => [
        'numeric' => 'يجب ألا تتجاوز قيمة :attribute :max.',
        'string' => 'يجب ألا يتجاوز طول :attribute :max حرفاً.',
    ],
    'min' => [
        'numeric' => 'يجب ألا تقل قيمة :attribute عن :min.',
        'string' => 'يجب ألا يقل طول :attribute عن :min أحرف.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقماً.',
    'required' => 'حقل :attribute مطلوب.',
    'size' => [
        'string' => 'يجب أن يتكون :attribute من :size أحرف بالضبط.',
    ],
    'string' => 'يجب أن يكون :attribute نصاً.',
    'unique' => 'قيمة :attribute مستخدمة من قبل.',
    'url' => 'صيغة رابط :attribute غير صحيحة.',
    'uuid' => 'يجب أن يكون :attribute بمعرف UUID صالح.',

    'attributes' => [
        'sku' => 'رمز المنتج (SKU)',
        'quantity' => 'الكمية',
        'code' => 'كود الخصم',
        'category_slug' => 'القسم',
        'min_price' => 'الحد الأدنى للسعر',
        'max_price' => 'الحد الأقصى للسعر',
        'search' => 'كلمة البحث',
        'customer_email' => 'البريد الإلكتروني',
        'customer_phone' => 'رقم الهاتف',
        'recipient_name' => 'اسم المستلم',
        'line1' => 'العنوان التفصيلي',
        'line2' => 'الشقة / الدور',
        'city' => 'المدينة',
        'governorate' => 'المحافظة',
        'postal_code' => 'الرمز البريدي',
        'gateway' => 'وسيلة الدفع',
        'reason' => 'سبب الإلغاء',
        'order_id' => 'معرف الطلب',
        'provider' => 'شركة الشحن',
    ],
];
