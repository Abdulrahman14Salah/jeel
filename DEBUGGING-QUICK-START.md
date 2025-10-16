# Jeel Pay - Quick Debugging Guide

## 🚨 "Payment error: Unable to process payment"

### Immediate Actions (5 minutes):

#### 1️⃣ Enable Debug Logging
```
WooCommerce → Settings → Payments → Jeel Pay
☑ Enable logging
[Save Changes]
```

#### 2️⃣ Test API Connection
```
WooCommerce → Settings → Payments → Jeel Pay
Scroll to "API Connection" section
[Test API Connection] button
```

**If test FAILS:**
- Problem: Credentials are incorrect
- Fix: Verify Client ID, Client Secret, Entity ID

**If test SUCCEEDS:**
- Problem: Payment request data issue
- Continue to step 3

#### 3️⃣ Check Logs
```
WooCommerce → Status → Logs
Open: jeel-pay-[today's date].log
```

**Search for:** `Failed to create installment request`

**Look for HTTP Status Code:**

| Code | Meaning | Solution |
|------|---------|----------|
| 401/403 | Authentication failed | Fix credentials |
| 400 | Bad request data | Check Entity ID, mobile format, amount |
| 500+ | Server error | Wait & retry, contact Jeel Pay |

---

## 📋 Common Issues Checklist

### Issue: Missing Credentials Warning
```
□ Client ID filled?
□ Client Secret filled?
□ Entity ID filled?
□ Correct mode selected (Sandbox/Production)?
□ Using credentials from correct environment?
```

### Issue: Payment Fails at Checkout
```
□ Mobile number format: 05XXXXXXXX
□ Amount within limits?
□ Gateway enabled in WooCommerce?
□ Customer eligible for installments?
```

### Issue: Orders Not Updating
```
□ Webhook URL configured in Jeel Pay dashboard?
□ Site has SSL certificate (for production)?
□ Check: jeel-pay-webhook-*.log
```

---

## 🔍 Log File Analysis

### What to look for in logs:

**1. Authentication Issues:**
```
Authentication failed: [reason]
```
→ Check credentials

**2. API Errors:**
```
Failed to create installment request: [error] | Full Response: {...}
```
→ Check the Full Response JSON for details

**3. Missing Data:**
```
Payment failed: Missing credentials (Sandbox)
```
→ Configure credentials

---

## 🛠️ Quick Fixes

### Fix #1: Clear Everything and Start Fresh
```bash
1. WooCommerce → Settings → Payments → Jeel Pay
2. Copy your credentials somewhere safe
3. Clear all credential fields
4. Save
5. Re-enter credentials carefully
6. Save
7. Test API Connection
```

### Fix #2: Check Credentials Format
```
✓ Client ID: No spaces before/after
✓ Client Secret: Complete string, no truncation
✓ Entity ID: Valid UUID format (e.g., e894fcf4-b25f-466e-9949-e13844f52cee)
```

### Fix #3: Verify Mode Match
```
Sandbox Mode: YES
  ↓
Use: Sandbox Client ID
     Sandbox Client Secret  
     Sandbox Entity ID

Sandbox Mode: NO
  ↓
Use: Production Client ID
     Production Client Secret
     Production Entity ID
```

---

## 📞 Getting Help

### Before contacting support, collect:

1. **Error message** (exact text)
2. **Log file content** (last 50 lines from jeel-pay-*.log)
3. **Test connection result** (screenshot)
4. **System info:**
   - WordPress version
   - WooCommerce version
   - PHP version
5. **Credentials mode** (Sandbox or Production)

### Where to get help:

- **Jeel Pay Dashboard:** https://dashboard.jeel.co
- **API Documentation:** https://api.sandbox.jeel.co/docs

---

## 💡 Pro Tips

1. **Always test in Sandbox first** before going to Production
2. **Enable Debug Mode** during testing to see detailed logs
3. **Use Test API Connection** button after any credential changes
4. **Check logs immediately** after each failed payment
5. **Copy credentials carefully** - one wrong character breaks everything

---

## 🎯 Most Common Root Causes

1. **Wrong Entity ID** (80% of cases)
   - Using Production Entity ID in Sandbox mode
   - Using expired or invalid Entity ID
   - Typo when copying

2. **Incomplete Client Secret** (15% of cases)
   - Copy/paste error
   - Trailing spaces

3. **Wrong Mode** (5% of cases)
   - Testing with Production credentials while in Sandbox mode

---

**Last Updated:** October 16, 2024
