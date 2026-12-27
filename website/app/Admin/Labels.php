<?php

declare(strict_types=1);

namespace App\Admin;

/** Arabic names for the codes stored in the database. */
final class Labels
{
    public const TIERS = [
        'standard' => 'قياسية', 'normal' => 'عادي', 'vip' => 'VIP', 'super_vip' => 'Super VIP',
        'families' => 'عائلات', 'youth' => 'شباب', 'private' => 'خاصة',
    ];
    public const AUDIENCES = ['all' => 'الجميع', 'egyptian' => 'مصريون', 'foreign_arab' => 'أجانب وعرب'];
    public const TRANSFERS = ['with' => 'بالنقل', 'without' => 'بدون نقل', 'same' => 'السعر واحد بالنقل أو بدونه', 'unspecified' => 'غير محدد'];
    public const UNITS = ['person' => 'للفرد', 'group' => 'للمجموعة', 'unconfirmed' => 'غير مؤكد'];
    public const CURRENCIES = ['EGP' => 'جنيه مصري (EGP)', 'USD' => 'دولار (USD)', 'EUR' => 'يورو (EUR)'];
    public const CONDITIONS = ['single_traveler' => 'مسافر واحد فقط'];
    public const WEEKDAYS = ['sat' => 'السبت', 'sun' => 'الأحد', 'mon' => 'الاثنين', 'tue' => 'الثلاثاء', 'wed' => 'الأربعاء', 'thu' => 'الخميس', 'fri' => 'الجمعة'];
    public const ZONE_RULES = [
        'surcharge' => 'رسوم المنطقة العادية', 'included_free' => 'مشمولة بدون رسوم',
        'unavailable' => 'غير متاحة', 'manual_quote' => 'بعرض سعر',
    ];
    public const BOOKING_STATUS = ['pending' => 'قيد المراجعة', 'confirmed' => 'مؤكد', 'cancelled' => 'ملغي'];
    public const REQUEST_STATUS = ['new' => 'جديد', 'contacted' => 'تم التواصل', 'quoted' => 'أُرسل العرض', 'closed' => 'مغلق'];
    public const REQUEST_TYPES = [
        'trip_quote' => 'سعر رحلة', 'hotel' => 'فندق', 'airport_transfer' => 'نقل المطار',
        'private_transfer' => 'نقل خاص', 'city_experience' => 'تجربة في المدينة', 'general' => 'استفسار عام',
    ];
    /** Names and values of the answers kept in quote_requests.details_json. */
    public const REQUEST_DETAILS = [
        'experience' => 'التجربة', 'hotel' => 'الفندق', 'direction' => 'الاتجاه', 'airport' => 'المطار', 'scope' => 'نوع النقل',
        'date_to' => 'تاريخ المغادرة', 'time' => 'الوقت', 'rooms' => 'عدد الغرف',
    ];
    public const REQUEST_VALUES = [
        'direction' => ['arrival' => 'من المطار إلى الفندق', 'departure' => 'من الفندق إلى المطار', 'both' => 'ذهاب وعودة'],
        'airport' => ['hrg' => 'مطار الغردقة', 'other' => 'مطار آخر'],
        'scope' => ['city' => 'داخل الغردقة', 'intercity' => 'بين المدن'],
        'vehicle' => ['any' => 'غير محدد', 'car' => 'سيارة', 'minivan' => 'ميني فان', 'minibus' => 'ميني باص', 'bus' => 'أتوبيس'],
    ];
    public const ROLES = ['staff' => 'موظف: الحجوزات والعملاء والطلبات فقط', 'admin' => 'مدير: كل الصلاحيات'];
    public const PRICE_FIELDS = [
        'net_price' => 'التكلفة', 'fixed_net_price' => 'التكلفة', 'multiplier' => 'المُضاعف', 'manual_sale_price' => 'سعر بيع ثابت',
        'min_sale' => 'أقل سعر بيع', 'percent' => 'النسبة', 'currency' => 'العملة', 'is_active' => 'مفعّل',
        'price_status' => 'حالة السعر', 'global_price_multiplier' => 'مُضاعف الموقع',
    ];
    public const PRICE_ENTITIES = [
        'trip_option' => 'باقة', 'trip_extra' => 'إضافة', 'child_rule' => 'سعر طفل',
        'transfer_zone' => 'رسوم منطقة', 'trip' => 'رحلة', 'setting' => 'إعداد',
    ];
}
