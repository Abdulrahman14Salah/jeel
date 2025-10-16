# Quick Start Guide - Jeel Pay for WooCommerce

Get up and running with Jeel Pay in 5 minutes!

## ⚡ Fast Setup (5 Steps)

### Step 1: Install Plugin
- Upload and activate the plugin in WordPress
- WooCommerce must be installed first

### Step 2: Get Credentials
Visit [Jeel Pay Dashboard](https://dashboard.jeel.co) and get:
- Sandbox Client ID
- Sandbox Client Secret
- Sandbox Entity ID

### Step 3: Configure Settings
Go to **WooCommerce → Settings → Payments → Jeel Pay**:
```
✅ Enable Jeel Pay
✅ Enable Sandbox Mode
📝 Paste Sandbox Client ID
📝 Paste Sandbox Client Secret
📝 Paste Sandbox Entity ID
💾 Save Changes
```

### Step 4: Configure Webhook
1. Copy the **Webhook URL** from plugin settings
2. Go to [Jeel Pay Dashboard](https://dashboard.jeel.co) → Settings → Webhooks
3. Paste and save the webhook URL

### Step 5: Test Payment
1. Add a product to cart
2. Go to checkout
3. Select "Pay in Installments with Jeel"
4. Enter mobile: `0512345678`
5. Complete checkout

**Test Card**: 4111 1111 1111 1111 | Expiry: 05/28 | CVV: 123

## 🎯 Typical Configuration

### For Testing (Sandbox)
```
Enable Jeel Pay: ✅
Sandbox Mode: ✅
Sandbox Client ID: [Your ID]
Sandbox Client Secret: [Your Secret]
Sandbox Entity ID: [Your Entity ID]
Show Cost Breakdown: ✅
Debug Mode: ✅
```

### For Production (Live)
```
Enable Jeel Pay: ✅
Sandbox Mode: ❌
Production Client ID: [Your ID]
Production Client Secret: [Your Secret]
Production Entity ID: [Your Entity ID]
Show Cost Breakdown: ✅
Debug Mode: ❌
```

## 🔍 Verify Installation

### Check Plugin Status
- Go to **Plugins** → Find "Jeel Pay for WooCommerce" → Should say "Active"

### Check Payment Gateway
- Go to **WooCommerce → Settings → Payments**
- Find "Jeel Pay" in the list
- Status should be "Enabled"

### Test Connection
- Go to **WooCommerce → Settings → Payments → Jeel Pay**
- Click **Test Sandbox Connection** button
- Should show "✓ Connection successful!"

### Check Webhook
- Place a test order
- Check **WooCommerce → Orders**
- Order should update automatically to "Processing"

## 📊 Monitor Transactions

### View Order Details
**WooCommerce → Orders → [Select Order]**

You'll see Jeel Pay information:
- Installment Request ID
- Installment Plan ID
- Payment Status
- Number of Installments
- Down Payment Amount

### View Logs
**WooCommerce → Status → Logs**

Look for logs named:
- `jeel-pay-[date].log`
- `jeel-pay-webhook-[date].log`

## ⚠️ Common Issues

### "Payment method not available"
- Check WooCommerce is active
- Verify Jeel Pay is enabled
- Check credentials are correct

### "Authentication failed"
- Verify Client ID and Secret
- Check correct mode (sandbox/production)
- Test connection in settings

### "Order not updating"
- Check webhook URL in Jeel dashboard
- Verify webhook signature
- Check debug logs

## 🚀 Go Live Checklist

Before going live:

- [ ] Test at least 3 successful payments in sandbox
- [ ] Test a cancelled payment
- [ ] Verify webhooks work correctly
- [ ] Check orders update automatically
- [ ] Switch to production credentials
- [ ] Disable sandbox mode
- [ ] Disable debug mode
- [ ] Update webhook URL in Jeel dashboard
- [ ] Test one production payment
- [ ] Monitor first few real transactions

## 📞 Need Help?

- **Documentation**: [docs.jeel.co](https://docs.jeel.co)
- **Support**: Through Jeel Pay dashboard
- **Logs**: Enable debug mode for detailed logs

## 🎉 You're Ready!

Your Jeel Pay integration is complete. Start accepting installment payments!
