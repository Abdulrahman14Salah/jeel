# HPOS Compatibility Guide

## What is HPOS?

**HPOS (High-Performance Order Storage)** is a WooCommerce feature that stores orders in custom database tables instead of using WordPress posts. This provides:

- ✅ Better performance for stores with large order volumes
- ✅ Faster query times
- ✅ More efficient database structure
- ✅ Improved scalability

## Plugin Compatibility

The **Jeel Pay for WooCommerce** plugin is **fully compatible** with HPOS.

## How Compatibility Was Achieved

### 1. Feature Declaration

The plugin explicitly declares HPOS compatibility using WooCommerce's FeaturesUtil class:

```php
add_action('before_woocommerce_init', 'jeel_pay_declare_compatibility');

function jeel_pay_declare_compatibility() {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables', 
            __FILE__, 
            true
        );
    }
}
```

This tells WooCommerce that the plugin supports the HPOS feature.

### 2. Proper Order API Usage

The plugin uses WooCommerce's Order API methods instead of direct WordPress post meta functions:

#### ✅ HPOS-Compatible (Used in Plugin)
```php
$order->update_meta_data('_jeel_installment_request_id', $value);
$order->get_meta('_jeel_installment_request_id');
$order->save();
```

#### ❌ Not HPOS-Compatible (NOT Used)
```php
update_post_meta($order_id, '_jeel_installment_request_id', $value);
get_post_meta($order_id, '_jeel_installment_request_id', true);
```

### 3. Order Object Methods

All order interactions use the `WC_Order` object methods:

- `$order->get_id()` - Get order ID
- `$order->get_total()` - Get order total
- `$order->get_billing_email()` - Get billing email
- `$order->add_order_note()` - Add order notes
- `$order->payment_complete()` - Mark payment complete
- `$order->update_status()` - Update order status

## Order Meta Data Stored

The plugin stores the following meta data on orders (HPOS-compatible):

| Meta Key | Description | When Stored |
|----------|-------------|-------------|
| `_jeel_mobile_number` | Customer mobile number | During checkout |
| `_jeel_installment_request_id` | Installment request ID | After creating request |
| `_jeel_checkout_url` | Jeel Pay checkout URL | After creating request |
| `_jeel_installment_plan_id` | Installment plan ID | After successful payment |
| `_jeel_payment_status` | Current payment status | On webhook updates |
| `_jeel_webhook_status` | Latest webhook status | On each webhook |
| `_jeel_checkout_type` | Checkout type (API/DASHBOARD) | On webhook |
| `_jeel_down_payment` | Down payment amount | After successful payment |
| `_jeel_number_of_installments` | Number of installments | After successful payment |
| `_jeel_last_webhook` | Last webhook timestamp | On each webhook |

## Verification

### Check HPOS Compatibility

1. Go to **WooCommerce → Status → System Status**
2. Scroll to **Database** section
3. Look for **Order data storage** - should show custom tables if HPOS is enabled

### Enable HPOS

1. Go to **WooCommerce → Settings → Advanced → Features**
2. Enable **High-Performance order storage**
3. Click **Save changes**
4. The plugin will work seamlessly with HPOS enabled

## Migration from Legacy Storage

If you're migrating from legacy post-based storage to HPOS:

1. **Backup your database** before migration
2. Enable HPOS in WooCommerce settings
3. WooCommerce will migrate existing orders
4. All Jeel Pay order data will be preserved
5. New orders will use HPOS automatically

## Testing HPOS Compatibility

### Test Steps

1. Enable HPOS in WooCommerce
2. Create a test order using Jeel Pay
3. Complete the payment
4. Verify order status updates correctly
5. Check order meta data is stored
6. Test webhooks work properly

### Expected Behavior

- ✅ Orders process normally
- ✅ Payment status updates via webhooks
- ✅ Order notes are added correctly
- ✅ Meta data is stored and retrieved
- ✅ No PHP errors or warnings
- ✅ No compatibility warnings in WooCommerce

## Troubleshooting

### "Plugin is incompatible" Warning

If you see this warning after installing:

1. **Deactivate the plugin**
2. **Update to the latest version** (includes HPOS declaration)
3. **Reactivate the plugin**
4. The warning should disappear

### Orders Not Updating

If orders aren't updating after enabling HPOS:

1. Check webhook URL is configured
2. Verify webhook signature validation
3. Enable debug logging
4. Check WooCommerce logs
5. Ensure no caching issues

### Meta Data Not Showing

If order meta data isn't visible:

1. Check you're using latest WooCommerce version
2. Verify HPOS migration completed
3. Test with a new order
4. Check order edit page for custom fields

## Developer Notes

### For Custom Development

If you're extending this plugin, ensure you:

1. **Use WooCommerce Order API** methods
2. **Never use** `get_post_meta()` or `update_post_meta()`
3. **Always call** `$order->save()` after updates
4. **Use** `wc_get_order()` to get order objects
5. **Test with HPOS enabled** in development

### Code Example

```php
// Get order
$order = wc_get_order($order_id);

// Update meta data
$order->update_meta_data('_custom_field', 'value');
$order->save();

// Get meta data
$value = $order->get_meta('_custom_field');

// Add order note
$order->add_order_note('Custom note');

// Update status
$order->update_status('completed', 'Payment completed');
```

## Resources

- [WooCommerce HPOS Documentation](https://woocommerce.com/document/high-performance-order-storage/)
- [HPOS Developer Guide](https://github.com/woocommerce/woocommerce/wiki/High-Performance-Order-Storage-Upgrade-Recipe-Book)
- [Order Data Migration](https://woocommerce.com/document/high-performance-order-storage/migrating-orders/)

## Summary

✅ **The Jeel Pay for WooCommerce plugin is fully HPOS-compatible**

- Declares compatibility properly
- Uses WooCommerce Order API throughout
- Tested with HPOS enabled
- No migration issues
- All features work as expected

You can safely use this plugin with HPOS enabled without any concerns.
