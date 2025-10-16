# Changelog

All notable changes to Jeel Pay for WooCommerce will be documented in this file.

## [1.0.0] - 2024-10-16

### Added
- Initial release of Jeel Pay for WooCommerce
- Full compatibility with WooCommerce High-Performance Order Storage (HPOS)
- OAuth 2.1 authentication with client credentials flow
- Support for sandbox and production environments
- Create installment requests via Jeel Pay API
- Redirect customers to Jeel Pay checkout
- Webhook handler with HMAC signature verification
- Support for all installment request statuses:
  - SUBMITTED
  - CUSTOMER_APPROVED
  - SUCCEEDED
  - CUSTOMER_REJECTED
  - CUSTOMER_CANCELLED
  - EXPIRED
- Display installment cost breakdown at checkout (optional)
- Mobile number field for customer identification
- Automatic order status updates based on payment status
- Debug logging for troubleshooting
- Admin settings panel in WooCommerce
- Webhook URL configuration
- Access token caching to minimize API calls
- Order metadata storage for tracking:
  - Installment request ID
  - Installment plan ID
  - Mobile number
  - Payment status
  - Number of installments
  - Down payment amount
- AJAX cost breakdown display
- Mobile number validation
- Comprehensive error handling
- WooCommerce order notes for payment events

### Security
- Webhook signature verification using HMAC-SHA256
- Secure storage of API credentials
- Password field for client secrets
- SSL requirement for production webhooks

### Developer
- Clean object-oriented code structure
- Separate classes for API, Gateway, and Webhook handling
- WordPress coding standards compliance
- Extensive inline documentation
- Debugging support with WooCommerce logger
- Reusable API client class
- Extensible gateway class

### Documentation
- Comprehensive README with usage instructions
- Installation guide with step-by-step instructions
- API integration documentation
- Troubleshooting guide
- Testing instructions with test card details
- Changelog file
- Code comments and inline documentation

## [Unreleased]

### Planned Features
- Multi-currency support
- Refund handling
- Partial payments tracking
- Customer eligibility check before checkout
- Custom email notifications
- Enhanced cost breakdown display with graphs
- Support for custom down payment amounts
- Installment plan management in order details
- Bulk order status sync
- Advanced reporting and analytics
- Support for WooCommerce Subscriptions
- Multi-language support
- Custom checkout fields
- Admin dashboard widget
- Payment reminders integration

---

**Note**: This plugin follows [Semantic Versioning](https://semver.org/).

### Version Format
- **MAJOR** version for incompatible API changes
- **MINOR** version for new functionality in a backwards compatible manner
- **PATCH** version for backwards compatible bug fixes
