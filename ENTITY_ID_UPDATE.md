# Entity ID Integration - Update Log

## التحديث: إضافة دعم Entity ID

تم تحديث البلاجن لدعم **Entity ID** كمعامل مطلوب في API Jeel Pay.

## 🔄 التعديلات المنفذة

### 1. **إعدادات الإدارة** (`class-jeel-pay-gateway.php`)
✅ إضافة حقول Entity ID للإعدادات:
- `sandbox_entity_id` - Entity ID للبيئة التجريبية
- `production_entity_id` - Entity ID للبيئة الإنتاجية

```php
$this->entity_id = $this->sandbox_mode 
    ? $this->get_option('sandbox_entity_id') 
    : $this->get_option('production_entity_id');
```

### 2. **API Client** (`class-jeel-pay-api.php`)
✅ تحديث Constructor لقبول Entity ID:

```php
public function __construct($client_id, $client_secret, $entity_id, $sandbox_mode = true)
```

✅ إضافة property جديد:
```php
private $entity_id;
```

### 3. **طلب التقسيط** (Installment Request)
✅ إضافة `entityId` للبيانات المرسلة:

```php
$installment_data = array(
    'entityId' => $this->entity_id,  // ← جديد
    'amount' => (float) $order->get_total(),
    'currency' => $order->get_currency(),
    // ... باقي البيانات
);
```

### 4. **معالج الـ Webhook** (`class-jeel-pay-webhook.php`)
✅ تحديث لقراءة Entity ID من الإعدادات:

```php
$entity_id = $sandbox_mode 
    ? $gateway_settings['sandbox_entity_id']
    : $gateway_settings['production_entity_id'];
```

✅ تمرير Entity ID لـ API Client:
```php
$api = new WC_Jeel_Pay_API($client_id, $client_secret, $entity_id, $sandbox_mode);
```

### 5. **اختبار الاتصال** (Test Connection)
✅ تحديث JavaScript (`admin.js`):
- نقل زر الاختبار بعد حقل Entity ID
- إضافة Entity ID للتحقق من الحقول المطلوبة
- إرسال Entity ID في AJAX request

✅ تحديث PHP Handler (`jeel-pay-for-woocommerce.php`):
- قراءة `entity_id` من POST request
- التحقق من وجود Entity ID
- تمرير Entity ID لـ API Client

### 6. **التوثيق** (Documentation)

✅ تحديث الملفات التالية:
- `README.md` - إضافة Entity ID للمتطلبات والإعدادات
- `INSTALLATION.md` - تحديث خطوات التثبيت
- `QUICKSTART.md` - إضافة Entity ID لدليل البداية السريعة

## 📋 الحقول المطلوبة الآن

عند التكوين، ستحتاج إلى:

### للبيئة التجريبية (Sandbox):
1. ✅ Sandbox Client ID
2. ✅ Sandbox Client Secret
3. ✅ **Sandbox Entity ID** ← جديد

### للبيئة الإنتاجية (Production):
1. ✅ Production Client ID
2. ✅ Production Client Secret
3. ✅ **Production Entity ID** ← جديد

## 🎯 مثال على Entity ID

```
e894fcf4-b25f-466e-9949-e13844f52cee
```

## 💻 استخدام Entity ID في الكود

### في الـ API Request:
```json
{
  "entityId": "e894fcf4-b25f-466e-9949-e13844f52cee",
  "amount": 5000.00,
  "currency": "SAR",
  "mobileNumber": "0512345678",
  "customerName": "John Doe",
  "customerEmail": "john@example.com",
  "merchantReference": "12345",
  "successUrl": "https://example.com/success",
  "cancelUrl": "https://example.com/cancel",
  "webhookUrl": "https://example.com/webhook",
  "items": [...]
}
```

### في الكود:
```php
// Initialize API with Entity ID
$api = new WC_Jeel_Pay_API(
    $client_id, 
    $client_secret, 
    $entity_id,      // ← Entity ID parameter
    $sandbox_mode
);

// Create installment request
$installment_data = array(
    'entityId' => $entity_id,  // ← يُرسل في الطلب
    'amount' => 5000.00,
    // ... rest of data
);
```

## 🔍 التحقق من التحديث

### 1. في لوحة الإدارة:
- انتقل إلى **WooCommerce → Settings → Payments → Jeel Pay**
- يجب أن ترى حقول جديدة:
  - Sandbox Entity ID
  - Production Entity ID

### 2. اختبار الاتصال:
- أدخل Client ID, Client Secret, و Entity ID
- اضغط **Test Connection**
- يجب أن يظهر: ✓ Connection successful!

### 3. اختبار الدفع:
- أنشئ طلب تجريبي
- اختر Jeel Pay كطريقة دفع
- تحقق من الـ logs أن `entityId` يُرسل في الطلب

## ⚠️ ملاحظات مهمة

1. **Entity ID مطلوب**: لن يعمل البلاجن بدون Entity ID
2. **Entity ID مختلف لكل بيئة**: Sandbox له Entity ID مختلف عن Production
3. **احصل على Entity ID من لوحة تحكم Jeel Pay**: Settings → API Credentials

## 🚀 ماذا بعد؟

1. **احصل على Entity ID** من لوحة تحكم Jeel Pay
2. **أدخل Entity ID** في إعدادات البلاجن
3. **اختبر الاتصال** للتأكد من صحة البيانات
4. **اختبر الدفع** في البيئة التجريبية

## 📝 API Reference

تم تحديث signature الـ API Client:

```php
// القديم (غير صحيح):
new WC_Jeel_Pay_API($client_id, $client_secret, $sandbox_mode);

// الجديد (صحيح):
new WC_Jeel_Pay_API($client_id, $client_secret, $entity_id, $sandbox_mode);
```

## ✅ الملفات المعدلة

1. ✅ `includes/class-jeel-pay-gateway.php`
2. ✅ `includes/class-jeel-pay-api.php`
3. ✅ `includes/class-jeel-pay-webhook.php`
4. ✅ `jeel-pay-for-woocommerce.php`
5. ✅ `assets/js/admin.js`
6. ✅ `README.md`
7. ✅ `INSTALLATION.md`
8. ✅ `QUICKSTART.md`

---

**تم التحديث**: أكتوبر 16, 2024  
**الإصدار**: 1.0.0 (مع دعم Entity ID)
