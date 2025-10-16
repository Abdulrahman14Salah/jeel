# Jeel Pay API Reference

Technical reference for developers working with the Jeel Pay for WooCommerce plugin.

## Table of Contents

- [Authentication](#authentication)
- [API Endpoints](#api-endpoints)
- [Webhook Events](#webhook-events)
- [Plugin Hooks](#plugin-hooks)
- [Class Reference](#class-reference)
- [Order Meta Data](#order-meta-data)

## Authentication

### OAuth 2.1 Client Credentials Flow

```
POST /oauth2/token
Host: auth.sandbox.jeel.co (sandbox) or auth.jeel.co (production)
Content-Type: application/x-www-form-urlencoded

client_id={CLIENT_ID}
&client_secret={CLIENT_SECRET}
&grant_type=client_credentials
```

**Response:**
```json
{
  "access_token": "eyJraWQiOiJkMW...",
  "token_type": "Bearer",
  "expires_in": 299
}
```

**Token Caching:**
The plugin automatically caches access tokens using WordPress transients with a 60-second buffer before expiry.

## API Endpoints

### 1. Check Eligibility

Check if a customer is eligible for Jeel Pay installments.

```php
$api = new WC_Jeel_Pay_API($client_id, $client_secret, $sandbox_mode);
$response = $api->check_eligibility($mobile_number, $amount);
```

**Endpoint:** `POST /v1/eligibility/check`

**Request:**
```json
{
  "mobileNumber": "0512345678",
  "amount": 5000.00
}
```

### 2. Get Cost Breakdown

Get the installment cost breakdown for an amount.

```php
$response = $api->get_cost_breakdown($amount, $down_payment);
```

**Endpoint:** `POST /v1/installment/cost-breakdown`

**Request:**
```json
{
  "amount": 5000.00,
  "downPayment": 1250.00
}
```

**Response:**
```json
{
  "downPayment": 1250.00,
  "numberOfInstallments": 4,
  "installmentAmount": 937.50,
  "totalAmount": 5000.00
}
```

### 3. Create Installment Request

Create a new checkout session.

```php
$order_data = array(
    'amount' => 5000.00,
    'currency' => 'SAR',
    'mobileNumber' => '0512345678',
    'customerName' => 'John Doe',
    'customerEmail' => 'john@example.com',
    'merchantReference' => '12345',
    'successUrl' => 'https://example.com/success',
    'cancelUrl' => 'https://example.com/cancel',
    'webhookUrl' => 'https://example.com/webhook',
    'items' => array(
        array(
            'name' => 'Product Name',
            'quantity' => 1,
            'unitPrice' => 5000.00
        )
    )
);

$response = $api->create_installment_request($order_data);
```

**Endpoint:** `POST /v1/installment-requests`

**Response:**
```json
{
  "id": "req_abc123",
  "status": "SUBMITTED",
  "checkoutUrl": "https://checkout.jeel.co/abc123",
  "amount": 5000.00,
  "merchantReference": "12345"
}
```

### 4. Get Installment Request

Retrieve details of an installment request.

```php
$response = $api->get_installment_request($request_id);
```

**Endpoint:** `GET /v1/installment-requests/{id}`

## Webhook Events

### Webhook Signature Verification

All webhooks include an `X-Jeel-Signature` header with HMAC-SHA256 signature.

```php
$api = new WC_Jeel_Pay_API($client_id, $client_secret, $sandbox_mode);
$is_valid = $api->verify_webhook_signature($payload, $signature);
```

**Signature Calculation:**
```
signature = base64_encode(hmac_sha256(client_secret, webhook_body))
```

### Webhook Statuses

#### SUBMITTED
Initial status when installment request is created.

```json
{
  "id": "req_abc123",
  "status": "SUBMITTED",
  "merchantReference": "12345",
  "checkoutType": "API"
}
```

#### CUSTOMER_APPROVED
Customer accepted the agreement, awaiting down payment.

```json
{
  "id": "req_abc123",
  "status": "CUSTOMER_APPROVED",
  "merchantReference": "12345"
}
```

#### SUCCEEDED
Payment completed successfully.

```json
{
  "id": "req_abc123",
  "status": "SUCCEEDED",
  "merchantReference": "12345",
  "installmentPlanId": "plan_xyz789",
  "downPayment": 1250.00,
  "numberOfInstallments": 4
}
```

#### CUSTOMER_REJECTED
Customer rejected the agreement.

#### CUSTOMER_CANCELLED
Customer cancelled the checkout.

#### EXPIRED
Request expired after 30 minutes.

## Plugin Hooks

### Filters

#### `woocommerce_jeel_pay_process_payment_data`
Modify payment data before sending to Jeel Pay.

```php
add_filter('woocommerce_jeel_pay_process_payment_data', function($data, $order) {
    // Modify $data
    return $data;
}, 10, 2);
```

#### `woocommerce_jeel_pay_webhook_valid`
Override webhook validation.

```php
add_filter('woocommerce_jeel_pay_webhook_valid', function($is_valid, $payload, $signature) {
    // Custom validation
    return $is_valid;
}, 10, 3);
```

### Actions

#### `woocommerce_jeel_pay_payment_complete`
Fired when payment is completed.

```php
add_action('woocommerce_jeel_pay_payment_complete', function($order, $payload) {
    // Custom logic
}, 10, 2);
```

#### `woocommerce_jeel_pay_payment_failed`
Fired when payment fails.

```php
add_action('woocommerce_jeel_pay_payment_failed', function($order, $status) {
    // Custom logic
}, 10, 2);
```

## Class Reference

### WC_Jeel_Pay_API

Main API client class.

**Constructor:**
```php
__construct($client_id, $client_secret, $sandbox_mode = true)
```

**Methods:**

- `authenticate()` - Authenticate and get access token
- `check_eligibility($mobile_number, $amount)` - Check customer eligibility
- `get_cost_breakdown($amount, $down_payment = null)` - Get installment breakdown
- `create_installment_request($order_data)` - Create checkout session
- `get_installment_request($request_id)` - Get request details
- `verify_webhook_signature($payload, $signature)` - Verify webhook signature

### WC_Jeel_Pay_Gateway

WooCommerce payment gateway class.

**Extends:** `WC_Payment_Gateway`

**Key Methods:**

- `process_payment($order_id)` - Process the payment
- `validate_fields()` - Validate checkout fields
- `payment_fields()` - Display payment fields on checkout

### WC_Jeel_Pay_Webhook

Webhook handler class.

**Methods:**

- `handle()` - Process incoming webhook
- `process_webhook($payload)` - Process webhook payload
- `process_success($order, $payload)` - Handle successful payment
- `process_failure($order, $payload, $status)` - Handle failed payment

## Order Meta Data

The plugin stores the following meta data on orders:

| Meta Key | Description |
|----------|-------------|
| `_jeel_mobile_number` | Customer's mobile number |
| `_jeel_installment_request_id` | Installment request ID |
| `_jeel_installment_plan_id` | Installment plan ID (after success) |
| `_jeel_checkout_url` | Jeel Pay checkout URL |
| `_jeel_webhook_status` | Latest webhook status |
| `_jeel_checkout_type` | Checkout type (API/DASHBOARD) |
| `_jeel_payment_status` | Current payment status |
| `_jeel_down_payment` | Down payment amount |
| `_jeel_number_of_installments` | Number of installments |
| `_jeel_last_webhook` | Timestamp of last webhook |

**Accessing Meta Data:**

```php
$order = wc_get_order($order_id);
$installment_plan_id = $order->get_meta('_jeel_installment_plan_id');
$payment_status = $order->get_meta('_jeel_payment_status');
```

## Custom Integration Examples

### Custom Payment Validation

```php
add_filter('woocommerce_checkout_process', function() {
    if ($_POST['payment_method'] === 'jeel_pay') {
        $mobile = $_POST['jeel_mobile_number'];
        
        // Custom validation
        if (!my_custom_validation($mobile)) {
            wc_add_notice('Custom error message', 'error');
        }
    }
});
```

### Add Custom Order Notes

```php
add_action('woocommerce_jeel_pay_payment_complete', function($order, $payload) {
    $order->add_order_note('Custom note: Payment completed via Jeel Pay');
}, 10, 2);
```

### Send Custom Emails

```php
add_action('woocommerce_jeel_pay_payment_complete', function($order, $payload) {
    $mailer = WC()->mailer();
    $mailer->send($order->get_billing_email(), 'Payment Confirmed', 'Your payment was successful!');
}, 10, 2);
```

### Log Custom Events

```php
add_action('woocommerce_jeel_pay_payment_failed', function($order, $status) {
    error_log('Jeel Pay payment failed for order #' . $order->get_id() . ' with status: ' . $status);
}, 10, 2);
```

## Environment URLs

### Sandbox
- **Auth:** `https://auth.sandbox.jeel.co`
- **API:** `https://api.sandbox.jeel.co`
- **Checkout:** `https://checkout.sandbox.jeel.co`

### Production
- **Auth:** `https://auth.jeel.co`
- **API:** `https://api.jeel.co`
- **Checkout:** `https://checkout.jeel.co`

## Error Handling

All API methods return a response array:

```php
array(
    'success' => true|false,
    'code' => 200,
    'data' => array(...) | null,
    'error' => 'Error message' | null
)
```

**Example:**

```php
$response = $api->create_installment_request($data);

if (!$response['success']) {
    $error = $response['error'] ?? 'Unknown error';
    // Handle error
}
```

## Testing

### Test Card Details
- **Card Number:** 4111 1111 1111 1111
- **Expiry:** 05/28
- **CVV:** 123

### Test Mobile Numbers
Use any valid Saudi mobile format: `05XXXXXXXX`

## Support

For technical support and API documentation:
- **API Docs:** https://api.sandbox.jeel.co/docs
- **Developer Center:** https://docs.jeel.co
- **Dashboard:** https://dashboard.jeel.co
