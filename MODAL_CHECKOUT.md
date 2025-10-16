# Modal Checkout - تكامل صفحة الدفع داخل الموقع

## نظرة عامة

تم إضافة ميزة **Modal Checkout** التي تتيح عرض صفحة دفع Jeel Pay داخل نافذة منبثقة (Modal) مع Iframe بدلاً من تحويل المستخدم إلى صفحة خارجية.

## المميزات ✨

- ✅ **تجربة مستخدم محسّنة**: المستخدم يبقى على موقعك طوال عملية الدفع
- ✅ **تصميم عصري**: Modal بتصميم احترافي مع تأثيرات انتقالية سلسة
- ✅ **استجابة كاملة**: يعمل على جميع الأجهزة (Desktop, Tablet, Mobile)
- ✅ **اتصال آمن**: استخدام postMessage API للتواصل بين الـ iframe والصفحة الرئيسية
- ✅ **تحكم كامل**: إمكانية تفعيل/تعطيل الميزة من إعدادات البوابة
- ✅ **دعم RTL**: دعم كامل للغة العربية
- ✅ **Dark Mode**: دعم الوضع الداكن

## الملفات المضافة 📁

```
assets/
├── css/
│   └── modal.css          # تنسيقات Modal
└── js/
    └── modal.js           # JavaScript لإدارة Modal
```

## كيفية الاستخدام 🚀

### 1. تفعيل الميزة

من لوحة تحكم WordPress:
1. اذهب إلى **WooCommerce > الإعدادات > المدفوعات**
2. اضغط على **Jeel Pay**
3. فعّل خيار **Modal Checkout** ✅
4. احفظ التغييرات

### 2. تعطيل الميزة (Redirect التقليدي)

إذا أردت العودة للطريقة التقليدية (التحويل المباشر):
- قم بإلغاء تفعيل خيار **Modal Checkout**

## سير العمل 🔄

```
1. العميل يختار Jeel Pay كطريقة دفع
   ↓
2. يتم إنشاء طلب دفع عبر Jeel Pay API
   ↓
3. بدلاً من التحويل المباشر:
   - يتم توجيه العميل لـ receipt page
   - تظهر شاشة Loading
   ↓
4. يتم فتح Modal مع Iframe
   - الـ iframe يحمل صفحة Jeel Pay
   - العميل يكمل عملية الدفع داخل Modal
   ↓
5. عند إتمام/إلغاء الدفع:
   - يتم استقبال رسالة من Jeel Pay (postMessage)
   - يتم إغلاق Modal تلقائياً
   - يتم توجيه العميل للصفحة المناسبة
```

## التواصل بين Iframe والصفحة الرئيسية 📡

### الرسائل المدعومة:

```javascript
// نجاح الدفع
{
  type: 'PAYMENT_SUCCESS',
  data: { ... }
}

// فشل/إلغاء الدفع
{
  type: 'PAYMENT_CANCELLED',
  data: { ... }
}

// تحميل الصفحة
{
  type: 'CHECKOUT_LOADED'
}

// خطأ
{
  type: 'CHECKOUT_ERROR',
  message: 'Error description'
}
```

## التخصيص 🎨

### تغيير ألوان Header

في ملف `modal.css`:

```css
.jeel-modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
```

### تغيير شعار Jeel Pay

في ملف `class-jeel-pay-gateway.php` (دالة `receipt_page`):

```php
<div class="jeel-modal-logo">
    <img src="URL_TO_YOUR_LOGO" alt="Jeel Pay">
</div>
```

### تخصيص حجم Modal

في ملف `modal.css`:

```css
.jeel-modal-container {
    max-width: 480px;  /* غير الحجم هنا */
}
```

## الأمان 🔒

- ✅ التحقق من Origin قبل استقبال الرسائل
- ✅ فقط الرسائل من Jeel Pay domains يتم قبولها:
  - `checkout.jeel.co`
  - `checkout.sandbox.jeel.co`
- ✅ استخدام `esc_url()` و `esc_js()` لجميع المخرجات

## المتصفحات المدعومة 🌐

- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Edge 90+
- ✅ Mobile Browsers (iOS Safari, Chrome Mobile)

## استكشاف الأخطاء 🔧

### Modal لا يظهر

1. تحقق من تفعيل الخيار في الإعدادات
2. تحقق من تحميل ملفات CSS/JS:
   ```
   wp-content/plugins/jeel/assets/css/modal.css
   wp-content/plugins/jeel/assets/js/modal.js
   ```

### Iframe فارغ

1. تحقق من وجود `checkout_url` في بيانات الطلب
2. تحقق من Console في المتصفح للأخطاء

### Enable Debug Mode

أضف في `modal.js`:

```javascript
window.jeelPayDebug = true;
```

أو في المتصفح Console:

```javascript
localStorage.setItem('jeelPayDebug', 'true');
```

## الكود التقني 💻

### PHP - Gateway Class

الدالة الرئيسية: `receipt_page($order_id)`

```php
public function receipt_page($order_id) {
    $order = wc_get_order($order_id);
    $checkout_url = $order->get_meta('_jeel_checkout_url');
    
    // Enqueue modal assets
    wp_enqueue_script('jeel-pay-modal');
    wp_enqueue_style('jeel-pay-modal');
    
    // Display modal HTML
}
```

### JavaScript - Modal Handler

```javascript
window.JeelPayModal = {
    init: function(config) { ... },
    show: function() { ... },
    hide: function() { ... },
    handleSuccess: function(data) { ... },
    handleCancel: function(data) { ... }
}
```

## Hooks للمطورين 🔌

يمكن تخصيص السلوك باستخدام WordPress Hooks:

```php
// تعديل إعدادات Modal
add_filter('jeel_pay_modal_config', function($config) {
    $config['autoOpen'] = false;
    return $config;
});

// بعد فتح Modal
add_action('jeel_pay_modal_opened', function($order_id) {
    // Custom logic
});

// قبل إغلاق Modal
add_action('jeel_pay_modal_closing', function($order_id, $success) {
    // Custom logic
}, 10, 2);
```

## الأداء ⚡

- Modal assets يتم تحميلها فقط عند الحاجة (`wp_register_*`)
- استخدام CSS animations بدلاً من JavaScript
- Lazy loading للـ iframe
- Optimized CSS (< 10KB)
- Optimized JS (< 15KB)

## التوافق 🔄

- ✅ WordPress 5.8+
- ✅ WooCommerce 5.0+
- ✅ PHP 7.4+
- ✅ جميع WordPress themes
- ✅ متوافق مع Page Builders (Elementor, WPBakery, etc.)

## الترقيات المستقبلية 🚀

- [ ] دعم Multiple payment windows
- [ ] Custom animations
- [ ] Progress bar
- [ ] Custom messages
- [ ] Analytics integration
- [ ] A/B testing support

## الدعم 📞

للمساعدة أو الإبلاغ عن مشاكل:
- **API Docs:** https://api.jeel.co/docs
- **Dashboard:** https://dashboard.jeel.co
- **Email:** support@jeel.co

---

تم التطوير بواسطة Jeel Pay Development Team 🎉
