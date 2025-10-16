# Jeel Pay for WooCommerce - Installation Guide

## Quick Start Guide

Follow these steps to install and configure Jeel Pay for WooCommerce.

## Prerequisites

Before you begin, ensure you have:

- ✅ WordPress 5.8 or higher installed
- ✅ WooCommerce 5.0 or higher activated
- ✅ PHP 7.4 or higher
- ✅ SSL certificate installed (required for production)
- ✅ Jeel Pay merchant account

**Note:** This plugin is fully compatible with WooCommerce High-Performance Order Storage (HPOS).

## Step 1: Install the Plugin

### Option A: Upload ZIP File

1. Download the plugin ZIP file
2. Log in to your WordPress admin panel
3. Go to **Plugins → Add New**
4. Click **Upload Plugin**
5. Choose the downloaded ZIP file
6. Click **Install Now**
7. Click **Activate Plugin**

### Option B: Manual Installation

1. Extract the ZIP file
2. Upload the `jeel-pay-for-woocommerce` folder to `/wp-content/plugins/` via FTP
3. Log in to WordPress admin panel
4. Go to **Plugins → Installed Plugins**
5. Find "Jeel Pay for WooCommerce" and click **Activate**

## Step 2: Get API Credentials from Jeel Pay

1. Visit [Jeel Pay Dashboard](https://dashboard.jeel.co)
2. Log in with your merchant credentials
3. Navigate to **Settings → API Credentials**
4. You'll find two sets of credentials:
   - **Sandbox Credentials** (for testing)
   - **Production Credentials** (for live payments)
5. Copy and save:
   - **Client ID**
   - **Client Secret**
   - **Entity ID**

## Step 3: Configure Plugin Settings

1. In WordPress admin, go to **WooCommerce → Settings**
2. Click on the **Payments** tab
3. Find **Jeel Pay** in the list and click **Manage**

### Configure Basic Settings

- **Enable Jeel Pay**: ✅ Check this box
- **Title**: Enter the name customers will see (e.g., "Pay in Installments")
- **Description**: Add a description (e.g., "Study Now, Pay Later. Split into 4 installments")

### Configure Sandbox Settings (for Testing)

- **Sandbox Mode**: ✅ Check this box (for initial testing)
- **Sandbox Client ID**: Paste your sandbox Client ID
- **Sandbox Client Secret**: Paste your sandbox Client Secret
- **Sandbox Entity ID**: Paste your sandbox Entity ID

### Configure Production Settings (for Live Site)

- **Production Client ID**: Paste your production Client ID
- **Production Client Secret**: Paste your production Client Secret
- **Production Entity ID**: Paste your production Entity ID

### Configure Display Options

- **Show Cost Breakdown**: ✅ Check to show installment details at checkout
- **Debug Mode**: ✅ Check during testing (uncheck for production)

### Note the Webhook URL

- Copy the **Webhook URL** shown in the settings
- You'll need this in the next step

4. Click **Save changes**

## Step 4: Configure Webhook in Jeel Pay Dashboard

1. Go back to [Jeel Pay Dashboard](https://dashboard.jeel.co)
2. Navigate to **Settings → Webhooks**
3. Click **Add Webhook**
4. Paste your **Webhook URL** from the plugin settings
5. Make sure the webhook is **Active**
6. Click **Save**

## Step 5: Test the Integration

### Using Sandbox Mode

1. Ensure **Sandbox Mode** is enabled in plugin settings
2. Create a test order on your WooCommerce store
3. At checkout, select **Jeel Pay** as payment method
4. Use a test mobile number: `0512345678`
5. Complete the checkout

### Test Card Details

When redirected to Jeel Pay checkout, use:

- **Card Number**: `4111 1111 1111 1111`
- **Expiry Date**: `05/28`
- **CVV**: `123`

### Verify Test Results

1. Complete the test payment
2. You should be redirected back to your store
3. Check the order status in **WooCommerce → Orders**
4. Order should be marked as **Processing**
5. Check **WooCommerce → Status → Logs** for debug information

## Step 6: Go Live

Once testing is successful:

1. Go to **WooCommerce → Settings → Payments → Jeel Pay**
2. **Uncheck** Sandbox Mode
3. **Uncheck** Debug Mode
4. Verify Production credentials are entered
5. Click **Save changes**
6. Update webhook URL in Jeel Pay dashboard (if different for production)

## Troubleshooting

### Plugin Not Showing at Checkout

- Verify WooCommerce is installed and activated
- Check that Jeel Pay is **Enabled** in settings
- Clear WooCommerce cache

### Authentication Errors

- Double-check Client ID and Client Secret
- Ensure you're using correct credentials (sandbox vs production)
- Verify credentials are active in Jeel Pay dashboard

### Webhook Not Working

- Verify webhook URL is correctly configured in Jeel Pay dashboard
- Check that your site has a valid SSL certificate
- Enable Debug Mode and check logs
- Ensure your hosting provider doesn't block incoming webhooks

### Orders Not Updating

- Check webhook configuration
- Verify webhook signature validation
- Review logs at **WooCommerce → Status → Logs**
- Check firewall settings aren't blocking webhooks

## Advanced Configuration

### Permalink Settings

The plugin uses custom rewrite rules for webhooks. If webhooks aren't working:

1. Go to **Settings → Permalinks**
2. Click **Save Changes** (this flushes rewrite rules)
3. Test webhooks again

### Server Requirements

Ensure your server meets these requirements:

- PHP 7.4+ with cURL extension enabled
- WordPress permalinks enabled (not default)
- SSL certificate installed (for production)
- Outgoing HTTPS connections allowed
- Incoming webhook requests allowed

## Support

If you encounter issues:

1. Enable **Debug Mode** in plugin settings
2. Review logs at **WooCommerce → Status → Logs**
3. Check [Jeel Pay Documentation](https://docs.jeel.co)
4. Contact Jeel Pay support through your dashboard

## Next Steps

- Customize payment method title and description
- Test the complete checkout flow
- Monitor your first few transactions
- Review order notes for payment details

Congratulations! Your Jeel Pay integration is now ready to accept installment payments.
