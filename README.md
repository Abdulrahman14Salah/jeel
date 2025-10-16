# Jeel Pay for WooCommerce

Accept installment payments through Jeel Pay - Study Now Pay Later platform for educational institutions.

## Description

Jeel Pay is a "Study Now Pay Later" platform that allows educational entities to offer services in installments for parents and other beneficiaries. This plugin integrates Jeel Pay's payment gateway with WooCommerce, enabling schools and educational platforms to accept installment payments seamlessly.

### Features

- **OAuth 2.1 Authentication** - Secure API authentication using client credentials flow
- **Installment Payments** - Split payments into 4 easy installments
- **Cost Breakdown Display** - Show customers the installment plan before checkout
- **Webhook Support** - Automatic order status updates via webhooks with signature verification
- **Sandbox & Production Modes** - Test in sandbox before going live
- **Multiple Payment Statuses** - Handle all payment lifecycle statuses (SUBMITTED, CUSTOMER_APPROVED, SUCCEEDED, etc.)
- **WooCommerce Integration** - Seamless integration with WooCommerce checkout flow
- **HPOS Compatible** - Full compatibility with WooCommerce High-Performance Order Storage
- **Debug Logging** - Optional logging for troubleshooting

## Requirements

- WordPress 5.8 or higher
- WooCommerce 5.0 or higher
- PHP 7.4 or higher
- Jeel Pay merchant account with API credentials

## Installation

### From ZIP File

1. Download the plugin ZIP file
2. Go to WordPress Admin → Plugins → Add New
3. Click "Upload Plugin" and select the ZIP file
4. Click "Install Now" and then "Activate"

### Manual Installation

1. Upload the `jeel-pay-for-woocommerce` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to WooCommerce → Settings → Payments
4. Click on "Jeel Pay" to configure

## Configuration

### 1. Get API Credentials

1. Log in to your [Jeel Pay Dashboard](https://dashboard.jeel.co)
2. Navigate to Settings → API Credentials
3. Copy your **Client ID**, **Client Secret**, and **Entity ID**

### 2. Configure Plugin Settings

Go to **WooCommerce → Settings → Payments → Jeel Pay** and configure:

#### Basic Settings
- **Enable/Disable** - Enable Jeel Pay payment gateway
- **Title** - Payment method title (e.g., "Pay in Installments with Jeel")
- **Description** - Description shown to customers at checkout

#### API Credentials
- **Sandbox Mode** - Enable for testing (recommended initially)
- **Sandbox Client ID** - Your sandbox API Client ID
- **Sandbox Client Secret** - Your sandbox API Client Secret
- **Sandbox Entity ID** - Your sandbox Entity ID
- **Production Client ID** - Your production API Client ID (when ready to go live)
- **Production Client Secret** - Your production API Client Secret
- **Production Entity ID** - Your production Entity ID

#### Display Options
- **Show Cost Breakdown** - Display installment breakdown on checkout page
- **Debug Mode** - Enable logging for troubleshooting

#### Webhook Configuration
- **Webhook URL** - Copy this URL and configure it in your Jeel Pay dashboard

### 3. Configure Webhook in Jeel Pay Dashboard

1. Log in to [Jeel Pay Dashboard](https://dashboard.jeel.co)
2. Go to Settings → Webhooks
3. Add your webhook URL (shown in plugin settings)
4. Save the configuration

## Usage

### For Customers

1. Add products to cart and proceed to checkout
2. Select "Pay in Installments with Jeel" as payment method
3. Enter mobile number
4. Review installment breakdown (if enabled)
5. Complete checkout
6. Redirected to Jeel Pay to:
   - Complete KYC verification
   - Accept agreement
   - Pay down payment
7. Redirected back to your store with order confirmation

### For Merchants

Orders are automatically updated based on payment status:

- **SUBMITTED** - Initial request created
- **CUSTOMER_APPROVED** - Customer accepted agreement, awaiting down payment
- **SUCCEEDED** - Payment completed, order marked as processing
- **CUSTOMER_REJECTED** - Customer rejected agreement, order marked as failed
- **CUSTOMER_CANCELLED** - Customer cancelled checkout, order marked as failed
- **EXPIRED** - Request expired after 30 minutes, order marked as failed

## Payment Flow

```
Customer Checkout
      ↓
Enter Mobile Number
      ↓
Create Installment Request (API)
      ↓
Redirect to Jeel Pay Checkout
      ↓
Customer KYC & Agreement
      ↓
Pay Down Payment
      ↓
Redirect Back to Store
      ↓
Webhook Confirms Payment
      ↓
Order Completed
```

## API Integration

This plugin uses the following Jeel Pay API endpoints:

- **Authentication**: `POST /oauth2/token` - OAuth 2.1 client credentials
- **Cost Breakdown**: `POST /v1/installment/cost-breakdown` - Get installment details
- **Create Request**: `POST /v1/installment-requests` - Create checkout session
- **Get Request**: `GET /v1/installment-requests/{id}` - Retrieve request details
- **Webhooks**: Receive status updates with HMAC signature verification

## Testing

### Test Card Details

Use these card details in sandbox mode:

- **Card Number**: 4111 1111 1111 1111
- **Expiry**: 05/28
- **CVV**: 123

### Test Mobile Number

Use any valid Saudi mobile number format: `05XXXXXXXX`

## Troubleshooting

### Enable Debug Logging

1. Go to WooCommerce → Settings → Payments → Jeel Pay
2. Enable "Debug Mode"
3. Check logs at WooCommerce → Status → Logs
4. Select logs starting with `jeel-pay-`

### Common Issues

**Payment not completing**
- Verify webhook URL is configured in Jeel Pay dashboard
- Check webhook signature is valid
- Review debug logs for errors

**Authentication failed**
- Verify Client ID and Client Secret are correct
- Check if using correct credentials for sandbox/production mode
- Ensure credentials are active in Jeel Pay dashboard

**Webhook signature invalid**
- Ensure Client Secret matches in both plugin and Jeel Pay dashboard
- Check webhook URL is correctly configured
- Verify SSL certificate is valid (for production)

## Support

For technical support:

- **Jeel Pay Documentation**: [https://docs.jeel.co](https://docs.jeel.co)
- **Jeel Pay Support**: Contact through your dashboard
- **Plugin Issues**: Check debug logs and webhook configuration

## Changelog

### 1.0.0
- Initial release
- OAuth 2.1 authentication
- Create installment requests
- Webhook handling with signature verification
- Cost breakdown display
- Sandbox and production modes
- Debug logging

## License

This plugin is licensed under the GPL v2 or later.

## Credits

Developed for integration with [Jeel Pay](https://jeel.co) - Study Now Pay Later platform.
