# حل مشكلة HTTP 405 - Jeel Pay

## 🔴 المشكلة

```
Payment error: Unable to process payment. Please check your credentials and try again. (HTTP 405)
```

**السبب:** HTTP 405 يعني أن الـ API endpoint غير صحيح أو لا يقبل POST method.

---

## ✅ الحل السريع

### الخطوة 1: تحقق من Logs لمعرفة الـ URL الكامل

1. اذهب إلى: **WooCommerce → Status → Logs**
2. افتح: `jeel-pay-[today].log`
3. ابحث عن السطر الذي يحتوي على: **"API Request: POST"**

**مثال:**
```
API Request: POST https://api.sandbox.jeel.co/v1/installment-requests
```

---

### الخطوة 2: اختبر الـ Endpoints المختلفة

قد يكون الـ endpoint الصحيح أحد هذه:

```
❓ /v1/installment-requests (الحالي)
❓ /v1/installments/requests
❓ /v1/checkout
❓ /v1/transactions
❓ /api/v1/installment-requests
```

---

### الخطوة 3: استخدم ملف الاختبار

1. افتح متصفح واذهب إلى:
```
https://your-site.com/wp-content/plugins/jeel-pay/test-endpoints.php
```

2. الملف سيختبر كل الـ endpoints الممكنة
3. ابحث عن الـ endpoint الذي يرجع **HTTP 200** أو **HTTP 400**
4. إذا وجدت endpoint يعمل، استبدله في الكود

---

### الخطوة 4: تحديث الـ Endpoint يدوياً

إذا وجدت الـ endpoint الصحيح، قم بتحديثه:

**الملف:** `includes/class-jeel-pay-api.php`
**السطر:** 236

**من:**
```php
public function create_installment_request($order_data) {
    return $this->request('POST', '/v1/installment-requests', $order_data);
}
```

**إلى:** (مثلاً)
```php
public function create_installment_request($order_data) {
    return $this->request('POST', '/v1/checkout', $order_data);
}
```

---

## 🔍 تشخيص متقدم

### اختبر الـ API يدوياً باستخدام cURL:

```bash
# احصل على Access Token أولاً
curl -X POST https://auth.sandbox.jeel.co/oauth2/token \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "client_id=YOUR_CLIENT_ID" \
  -d "client_secret=YOUR_CLIENT_SECRET" \
  -d "grant_type=client_credentials"

# استخدم الـ Token لاختبار endpoint
curl -X POST https://api.sandbox.jeel.co/v1/installment-requests \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "entityId": "YOUR_ENTITY_ID",
    "amount": 1000,
    "currency": "SAR",
    "mobileNumber": "0567339795",
    "customerName": "Test",
    "customerEmail": "test@test.com",
    "merchantReference": "TEST123",
    "successUrl": "https://yoursite.com/success",
    "cancelUrl": "https://yoursite.com/cancel",
    "webhookUrl": "https://yoursite.com/webhook",
    "items": [{"name": "Test", "quantity": 1, "unitPrice": 1000}]
  }'
```

**إذا رجع HTTP 405:**
- الـ endpoint خاطئ تماماً

**إذا رجع HTTP 404:**
- الـ URL path غير موجود

**إذا رجع HTTP 400:**
- الـ endpoint صحيح لكن البيانات غير صحيحة ✓

**إذا رجع HTTP 200:**
- كل شيء يعمل! ✓

---

## 📞 تواصل مع Jeel Pay Support

إذا كل الـ endpoints لا تعمل، تواصل مع Jeel Pay وأرسل لهم:

### المعلومات المطلوبة:

```
1. Environment: Sandbox
2. Entity ID: [your entity id]
3. Error: HTTP 405 Method Not Allowed
4. Endpoint tried: /v1/installment-requests
5. Question: ما هو الـ endpoint الصحيح لإنشاء installment request؟
```

### روابط الدعم:

- **Dashboard:** https://dashboard.jeel.co
- **Documentation:** https://docs.jeel.co
- **API Docs:** https://api.sandbox.jeel.co/docs

---

## 🎯 الاحتمالات المتوقعة

### احتمال 1: الـ Endpoint تغير (الأكثر احتمالاً)
Jeel Pay قد يكون غيّر structure الـ API. تحقق من documentation.

### احتمال 2: Base URL خاطئ
قد يكون الـ base URL يحتاج `/api` في البداية:
```
https://api.sandbox.jeel.co/api/v1/installment-requests
```

### احتمال 3: API Version مختلف
قد يكون استخدام `v2` بدلاً من `v1`:
```
/v2/installment-requests
```

### احتمال 4: Sandbox Configuration
تحقق من أن Entity ID صحيح لـ Sandbox environment.

---

## ⚡ حل سريع مؤقت

إذا محتاج تشغيل الموقع بسرعة:

1. تواصل مع Jeel Pay فوراً عبر Dashboard
2. اسألهم عن الـ endpoint الصحيح
3. عطّل Jeel Pay مؤقتاً واستخدم payment gateway بديل

---

## 📝 ملاحظات مهمة

- ✓ الـ authentication يعمل (Connection test successful)
- ✓ الـ credentials صحيحة
- ❌ الـ installment endpoint فقط هو المشكلة
- 🔧 المشكلة في configuration الـ API، ليس في الكود

---

**آخر تحديث:** أكتوبر 16, 2024
