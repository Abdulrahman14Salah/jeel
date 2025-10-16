# Jeel Pay - دليل حل المشاكل / Troubleshooting Guide

## مشكلة: Connection Test Failed ❌

إذا ظهرت رسالة "Connection test failed" عند اختبار الاتصال:

### 1️⃣ تحقق من البيانات المطلوبة

تأكد من إدخال **جميع** الحقول المطلوبة:

```
✅ Client ID
✅ Client Secret  
✅ Entity ID
```

**مثال على Entity ID الصحيح:**
```
e894fcf4-b25f-466e-9949-e13844f52cee
```

### 2️⃣ تحقق من البيئة الصحيحة

- إذا كنت تختبر في **Sandbox**:
  - استخدم **Sandbox Client ID**
  - استخدم **Sandbox Client Secret**
  - استخدم **Sandbox Entity ID**

- إذا كنت تختبر في **Production**:
  - استخدم **Production Client ID**
  - استخدم **Production Client Secret**
  - استخدم **Production Entity ID**

⚠️ **لا تخلط بين بيانات Sandbox و Production!**

### 3️⃣ افحص الـ Browser Console

1. افتح أدوات المطور (F12)
2. اذهب لتبويب **Console**
3. اضغط **Test Connection**
4. ابحث عن أي أخطاء JavaScript

**الأخطاء الشائعة:**
```javascript
// إذا ظهر هذا الخطأ:
"jeelPayAdmin is not defined"
// الحل: امسح الـ cache وأعد تحميل الصفحة
```

### 4️⃣ تحقق من صلاحيات WordPress

- يجب أن يكون لديك صلاحية **manage_woocommerce**
- حاول تسجيل الدخول كـ Administrator

### 5️⃣ تحقق من الـ Nonce

إذا ظهرت رسالة "nonce verification failed":

1. امسح الـ cache
2. أعد تحميل صفحة الإعدادات
3. حاول مرة أخرى

### 6️⃣ تفعيل Debug Mode

للحصول على معلومات أكثر تفصيلاً:

1. اذهب إلى **WooCommerce → Status → Logs**
2. اختر `jeel-pay-[date].log`
3. ابحث عن رسائل الخطأ

### 7️⃣ تحقق من API Credentials

في لوحة تحكم Jeel Pay:

1. اذهب إلى **Settings → API Credentials**
2. تأكد من نسخ البيانات **كاملة** بدون مسافات زائدة
3. تأكد من أن الـ credentials **فعّالة** وليست منتهية

### 8️⃣ اختبر الاتصال بـ API يدوياً

استخدم هذا الـ cURL للاختبار المباشر:

```bash
curl -X POST https://auth.sandbox.jeel.co/oauth2/token \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "client_id=YOUR_CLIENT_ID" \
  -d "client_secret=YOUR_CLIENT_SECRET" \
  -d "grant_type=client_credentials"
```

**إذا نجح:** المشكلة في البلاجن  
**إذا فشل:** المشكلة في البيانات

---

## مشاكل شائعة أخرى

### ❌ "Payment error: Unable to process payment"

**هذا الخطأ يظهر عند محاولة إتمام الدفع ويعني أن API لم يعيد رسالة خطأ واضحة.**

**خطوات التشخيص:**

1. **فعّل Debug Mode أولاً:**
   - اذهب إلى: WooCommerce → Settings → Payments → Jeel Pay
   - فعّل "Enable logging"
   - احفظ التغييرات

2. **حاول الدفع مرة أخرى**

3. **افحص الـ Logs:**
   - اذهب إلى: WooCommerce → Status → Logs
   - افتح ملف `jeel-pay-[date].log`
   - ابحث عن السطر الذي يحتوي على "Full Response"

4. **تحليل رسالة الخطأ:**

   **إذا وجدت:**
   ```
   HTTP 401 أو 403
   ```
   → **المشكلة:** بيانات الاعتماد خاطئة
   - تحقق من Client ID و Client Secret
   - تأكد أنك في البيئة الصحيحة (Sandbox/Production)

   **إذا وجدت:**
   ```
   HTTP 400
   ```
   → **المشكلة:** بيانات الطلب غير صحيحة
   - تحقق من Entity ID
   - تحقق من رقم الهاتف (يجب أن يكون بصيغة 05XXXXXXXX)
   - تحقق من أن المبلغ صحيح

   **إذا وجدت:**
   ```
   HTTP 500 أو أعلى
   ```
   → **المشكلة:** خطأ في خادم Jeel Pay
   - انتظر قليلاً وحاول مرة أخرى
   - تواصل مع دعم Jeel Pay

5. **استخدم أداة اختبار API:**
   - اذهب إلى: WooCommerce → Settings → Payments → Jeel Pay
   - انزل لقسم "API Connection"
   - اضغط "Test API Connection"
   - إذا فشل الاختبار، المشكلة في الإعدادات
   - إذا نجح الاختبار، المشكلة في بيانات الطلب

**أسباب شائعة:**
- ✗ Entity ID غير صحيح أو منتهي
- ✗ رقم الهاتف بصيغة خاطئة
- ✗ المبلغ أقل من الحد الأدنى أو أكثر من الحد الأقصى
- ✗ العميل غير مؤهل للتقسيط
- ✗ مشكلة اتصال بالإنترنت

---

### ❌ "Missing credentials"

**السبب:** لم يتم إدخال أحد الحقول المطلوبة

**الحل:**
1. تأكد من ملء Client ID
2. تأكد من ملء Client Secret
3. تأكد من ملء Entity ID

---

### ❌ "Authentication failed"

**الأسباب المحتملة:**

1. **Client ID خاطئ**
   - انسخه مرة أخرى من لوحة التحكم
   
2. **Client Secret خاطئ**
   - تأكد من نسخه كاملاً
   - لا تترك مسافات في البداية أو النهاية

3. **استخدام بيانات خاطئة للبيئة**
   - لا تستخدم Production credentials في Sandbox mode
   - لا تستخدم Sandbox credentials في Production mode

4. **الـ credentials منتهية أو معطلة**
   - تحقق من حالتها في لوحة تحكم Jeel Pay

---

### ❌ Plugin لا يظهر في قائمة Payment Methods

**الحل:**

1. تأكد من تفعيل WooCommerce
2. تأكد من تفعيل البلاجن
3. امسح الـ cache
4. اذهب إلى **WooCommerce → Settings → Payments**
5. ابحث عن "Jeel Pay"

---

### ❌ الطلبات لا تتحدث تلقائياً

**الحل:**

1. تحقق من إعداد Webhook URL في لوحة تحكم Jeel Pay
2. تأكد من أن موقعك يملك SSL certificate
3. تحقق من أن الـ webhook URL صحيح:
   ```
   https://yoursite.com/jeel-pay-webhook
   ```

4. فعّل Debug Mode وافحص الـ logs:
   - `jeel-pay-webhook-[date].log`

---

### ❌ "This plugin is incompatible with HPOS"

**الحل:** قم بتحديث البلاجن لأحدث نسخة (تم إصلاح هذه المشكلة)

---

## اختبار شامل للبلاجن

### ✅ Checklist للتحقق

```
□ WooCommerce مفعّل
□ Jeel Pay plugin مفعّل
□ تم إدخال Client ID
□ تم إدخال Client Secret
□ تم إدخال Entity ID
□ تم اختيار الـ mode الصحيح (Sandbox/Production)
□ تم تفعيل البلاجن من WooCommerce → Settings → Payments
□ تم إعداد Webhook URL في لوحة تحكم Jeel Pay
□ الموقع يملك SSL certificate (للـ Production)
```

---

## أدوات التشخيص

### 1. Browser Developer Tools
```
F12 → Console tab
```

### 2. WooCommerce Logs
```
WooCommerce → Status → Logs → jeel-pay-*.log
```

### 3. WordPress Debug
أضف هذا في `wp-config.php`:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

### 4. Network Tab
```
F12 → Network tab → اضغط Test Connection → افحص الـ request/response
```

---

## معلومات الاتصال للدعم

### Jeel Pay Support
- **Dashboard:** https://dashboard.jeel.co
- **Documentation:** https://docs.jeel.co
- **API Docs:** https://api.sandbox.jeel.co/docs

### معلومات ترسلها للدعم

إذا احتجت للتواصل مع الدعم، جهّز:

1. ✅ رسالة الخطأ كاملة
2. ✅ لقطة شاشة من صفحة الإعدادات
3. ✅ محتوى الـ logs من WooCommerce
4. ✅ معلومات الـ Browser Console
5. ✅ WordPress version
6. ✅ WooCommerce version
7. ✅ PHP version

---

## Quick Fixes

### امسح الـ Cache وأعد المحاولة

```bash
# إذا كنت تستخدم WordPress cache plugin:
1. اذهب إلى Plugins → [Cache Plugin] → Clear Cache
2. أعد تحميل صفحة الإعدادات
3. حاول الاتصال مرة أخرى
```

### أعد تفعيل البلاجن

```
1. Deactivate Jeel Pay plugin
2. Activate Jeel Pay plugin
3. أعد إدخال الإعدادات
4. حاول الاتصال
```

### تحقق من الـ Permalinks

```
1. اذهب إلى Settings → Permalinks
2. اضغط "Save Changes"
3. حاول الاتصال مرة أخرى
```

---

## FAQ - الأسئلة الشائعة

### هل Entity ID اختياري؟
**لا!** Entity ID **مطلوب** ولن يعمل البلاجن بدونه.

### هل يمكن استخدام نفس Entity ID لـ Sandbox و Production؟
**لا!** لكل بيئة Entity ID خاص بها.

### كم مدة صلاحية الـ access token؟
**299 ثانية (حوالي 5 دقائق)**. البلاجن يقوم بتجديده تلقائياً.

### هل أحتاج SSL للـ Sandbox؟
**لا** للـ sandbox، لكن **نعم** للـ production.

---

**آخر تحديث:** أكتوبر 16, 2024  
**الإصدار:** 1.0.0
