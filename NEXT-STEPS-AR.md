# الخطوات التالية - حل مشكلة HTTP 405

## 📌 الوضع الحالي

✓ **الـ Authentication يعمل** - Connection test successful  
✓ **الـ credentials صحيحة**  
❌ **الـ installment endpoint يرجع HTTP 405**

---

## 🎯 الحل التلقائي (تم تفعيله الآن!)

قمت بتحديث الكود ليحاول **4 endpoints بديلة** تلقائياً إذا فشل الـ endpoint الأساسي:

1. `/v1/installment-requests` (الأساسي)
2. `/v1/checkout` (بديل 1)
3. `/v1/installments/requests` (بديل 2)
4. `/v1/transactions` (بديل 3)
5. `/api/v1/installment-requests` (بديل 4)

---

## ✅ جرّب الآن

### 1. فعّل Debug Mode
```
WooCommerce → Settings → Payments → Jeel Pay
☑ Enable logging
```

### 2. حاول تأكيد الطلب مرة أخرى
- ضع رقم الموبايل: **0567339795**
- أكمل الدفع

### 3. افحص الـ Logs
```
WooCommerce → Status → Logs → jeel-pay-[date].log
```

**ابحث عن هذه الرسائل:**

```
✓ إذا وجدت: "Alternative endpoint worked: /v1/checkout"
  → معناها البلاجن وجد الـ endpoint الصحيح تلقائياً!

❌ إذا وجدت: "All alternative endpoints failed"
  → معناها كل الـ endpoints فشلت، المشكلة أكبر
```

---

## 📋 إذا نجح الحل التلقائي

سترى في الـ logs رسالة مثل:
```
Alternative endpoint worked: /v1/checkout (HTTP 200)
```

**الخطوة التالية:**
1. افتح الملف: `includes/class-jeel-pay-api.php`
2. اذهب للسطر **242**
3. غيّر الـ endpoint الأساسي للذي نجح:

```php
// من:
$response = $this->request('POST', '/v1/installment-requests', $order_data);

// إلى: (مثلاً إذا نجح /v1/checkout)
$response = $this->request('POST', '/v1/checkout', $order_data);
```

4. احذف كود الـ fallback (السطر 245-270) لأنه لن يكون ضروري

---

## 🔍 إذا فشل الحل التلقائي أيضاً

معناها المشكلة ليست في الـ endpoint path فقط. قد تكون:

### السبب 1: Base URL خاطئ
الـ Sandbox URL قد يكون:
```
❌ https://api.sandbox.jeel.co
✓ https://sandbox-api.jeel.co
✓ https://api-sandbox.jeel.co
```

**الحل:** اتصل بـ Jeel Pay Support وتأكد من الـ base URL الصحيح

### السبب 2: Entity ID غير صحيح
Entity ID قد يكون:
- منتهي الصلاحية
- خاص بـ Production بينما أنت في Sandbox
- غير مفعّل في Dashboard

**الحل:** 
1. اذهب لـ Jeel Pay Dashboard
2. تحقق من Entity ID الخاص بـ Sandbox
3. انسخه مرة أخرى في الإعدادات

### السبب 3: API Version مختلف
Jeel Pay قد يستخدم API version جديد

**الحل:** تواصل مع Jeel Pay Support

---

## 📞 معلومات للدعم الفني

إذا احتجت تتواصل مع Jeel Pay Support، أرسل لهم:

```
Subject: HTTP 405 Error - Need Correct Installment Endpoint

Environment: Sandbox
Entity ID: [your entity id]
Client ID: [first 10 chars]

Issue:
- Authentication works (OAuth2 successful)
- GET /v1/installment-requests/{id} works
- POST /v1/installment-requests returns HTTP 405

Tried endpoints:
1. /v1/installment-requests → HTTP 405
2. /v1/checkout → HTTP 405
3. /v1/installments/requests → HTTP 405
4. /v1/transactions → HTTP 405

Question: What is the correct endpoint to create a new installment request?

Log file attached.
```

---

## 🛠️ أدوات إضافية

### أداة اختبار الـ Endpoints
```
https://your-site.com/wp-content/plugins/jeel-pay/test-endpoints.php
```

هذه الأداة ستختبر كل الـ endpoints الممكنة وتعطيك جدول بالنتائج.

---

## ⏱️ Timeline المتوقع

- **5 دقائق:** جرّب الطلب مرة أخرى وافحص logs
- **10 دقائق:** إذا نجح endpoint بديل، حدّث الكود
- **24 ساعة:** إذا فشل كل شيء، انتظر رد Jeel Pay Support

---

## 💡 نصيحة

حتى لو فشل الحل التلقائي، الـ logs ستعطيك معلومات مهمة جداً:
- أي endpoint رجع HTTP 400 (معناه موجود لكن البيانات غلط)
- أي endpoint رجع HTTP 200 (معناه نجح!)
- كلهم رجعوا 404/405 (معناه المشكلة في Base URL أو API version)

---

**وقت الإنشاء:** أكتوبر 16, 2024  
**الحالة:** 🟢 جاهز للاختبار
