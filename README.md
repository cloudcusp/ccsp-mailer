# CloudCusp Mailer

**Contributors:** cloudcusp, nishantkg  
**Plugin URI:** https://cloudcusp.com/mailer  
**Author:** CLOUDCUSP  
**Author URI:** https://cloudcusp.com  
**License:** GPL v2 or later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html  
**Text Domain:** ccsp-mailer  
**Domain Path:** /languages  
**Requires at least:** 7.0.0  
**Tested up to:** 7.2  
**Requires PHP:** 8.0  
**Stable tag:** 2.2.1

A comprehensive CRM and marketing solution for WordPress.

## Description

CloudCusp Mailer is an all-in-one CRM and email marketing platform for WordPress.

It helps you organize subscribers and leads, build campaigns, create automation workflows, track engagement, send push notifications, manage projects and tasks, integrate third-party applications, and view detailed marketing reports.

## Main Features

### Email Marketing

- Campaign creation and management
- Subscriber and audience management
- Lists and subscriber groups
- Email templates and visual template builder
- Bulk email sending
- Campaign scheduling
- Email queue processing
- Email open, link, and smart-link tracking
- Bounce and delivery handling
- Double opt-in confirmation
- Unsubscribe and preference management
- Email activity logs
- Welcome emails
- Drip and trigger-based sequences
- Sender and email provider settings
- Test email sending

### CRM and Subscriber Management

- Subscriber profiles
- Lead and customer contact types
- Subscriber tags and segments
- Custom subscriber fields
- CRM engagement scoring
- Subscriber lifetime value
- CSV import and export
- Search and filtering
- Subscriber activity history
- Company and contact owner records
- Automatic WordPress user registration handling
- Role-based subscription settings

### Automation and Workflows

- Visual automation workflow builder
- Trigger-based automation
- Scheduled automation
- Time-based workflows
- Event-based workflows
- Automation execution logs
- Welcome sequences
- WooCommerce-related automation integrations
- Automation templates
- Automation status monitoring

### Analytics and Reports

- Real-time campaign statistics
- Open and click tracking
- Engagement reports
- Subscriber growth reports
- Central marketing reports
- Campaign-level reports
- Vue.js-powered dashboards
- Geographic and device analytics
- Email activity reporting
- CRM performance information
- Scheduled CRM digest emails

### Templates and AI

- Pre-built email templates
- Custom template builder
- Template sections and reusable components
- Template import and export
- AI Writer module
- Generated marketing content

### Push Notifications

- Firebase Cloud Messaging integration
- Push notification campaigns
- Device and audience management
- Tags and topics
- Push notification scheduling
- Push notification analytics
- Delivery and single-campaign reports
- Frontend subscription support
- Push notification templates
- Firebase service-account configuration

### WhatsApp

- WhatsApp campaign management
- WhatsApp templates
- WhatsApp automation support
- Provider configuration
- WhatsApp delivery processing
- WhatsApp-related audience and campaign tools

### Email Inbox

- Connected email inboxes
- Email mailbox settings
- IMAP email fetching
- Inbox folders
- Email viewing and management
- Inbox integration with CRM workflows

### Webhooks and Integrations

- Incoming webhook endpoints
- Incoming webhook authentication
- CRM event processing
- Create-lead and subscriber actions
- Outgoing webhook events
- Webhook logs and retry handling
- Third-party integration system
- Integration processors
- REST API support
- Email provider webhooks
- WooCommerce integration

### Projects and Tasks

- Project management
- Project details and settings
- Task management
- Task assignments
- Project activity logs
- Team and role controls
- CRM-related task workflows

### Smart Links and Tracking

- Smart link creation and management
- Custom link destinations
- Link click tracking
- Campaign tracking
- Email open tracking
- Subscriber-level engagement tracking

### Security and Compliance

- GDPR-oriented subscription handling
- Double opt-in confirmation
- Automatic unsubscribe links
- Subscriber preference management
- CAN-SPAM-friendly tools
- WordPress nonce verification
- Role-based administration
- Encrypted configuration support
- Restricted private and sensitive files
- Webhook authentication
- Activity and security logs

## Installation

### Automatic Installation

1. Log in to your WordPress administration area.
2. Open **Plugins > Add New**.
3. Search for “CloudCusp Mailer”.
4. Click **Install Now**.
5. Click **Activate**.
6. Open **CloudCusp Mailer** from the WordPress admin menu.

### Manual Installation

1. Upload the `ccsp-mailer` folder to `/wp-content/plugins/`.
2. Log in to WordPress.
3. Open **Plugins**.
4. Locate **CloudCusp Mailer**.
5. Click **Activate**.

### Initial Setup

1. Open **CloudCusp Mailer > Settings**.
2. Configure your company and sender details.
3. Add your email provider credentials.
4. Configure unsubscribe and confirmation settings.
5. Create a subscriber list.
6. Add the subscription form to a page or post.
7. Create and send your first campaign.

## Quick Start

### Create a Subscriber List

1. Open **CloudCusp Mailer > Lists & Groups**.
2. Create a list or group.
3. Enter a name and description.
4. Save the list.
5. Add subscribers manually or import a CSV file.

### Add a Subscription Form

Use the following shortcode:

```text
[ccspmailer_form]
```

The shortcode supports these parameters:

- `form` - Form template name, for example `form1`
- `lists` - Comma-separated list IDs
- `title` - Form heading
- `button_text` - Subscription button text
- `show_name_fields` - Show or hide name fields
- `redirect_url` - Redirect URL after successful subscription
- `description` - Additional form description

Example:

```text
[ccspmailer_form form="form1" title="Join our newsletter" button_text="Subscribe" show_name_fields="true" lists="1,2" redirect_url="/thank-you/" description="Receive our latest updates."]
```

Only form template names matching `form` followed by a number are accepted:

- `form1`
- `form2`
- `form3`

Invalid or missing form templates display an error message.

### Create a Campaign

1. Open **CloudCusp Mailer > Campaigns**.
2. Click **Create Campaign**.
3. Enter the campaign name and subject.
4. Select an email template or create a new design.
5. Select the target subscribers or lists.
6. Configure scheduling and delivery settings.
7. Preview and send or schedule the campaign.

### Create an Automation

1. Open **CloudCusp Mailer > Automation**.
2. Create or select an automation workflow.
3. Choose a trigger.
4. Add email or integration actions.
5. Configure timing and conditions.
6. Activate the workflow.

## Admin Sections

CloudCusp Mailer includes the following WordPress administration areas:

- Dashboard
- Campaigns
- Subscribers
- Lists & Groups
- Templates
- AI Writer
- Automation
- Smart Links
- Integrations
- Reports
- Email Activities
- Inboxes
- Projects & Tasks
- Settings
- Push Notifications
- WhatsApp

Available sections can depend on the installed plugin tier and enabled modules.

## Email Provider Configuration

Configure email providers from:

**CloudCusp Mailer > Settings**

Supported provider integration areas include:

- WordPress email sending
- SendGrid
- Mailgun
- Amazon SES
- Custom email provider webhooks
- SMTP-related configuration

Always verify sender addresses and domain authentication before sending campaigns.

For improved email delivery:

1. Configure SPF.
2. Configure DKIM.
3. Configure DMARC.
4. Use a verified sender domain.
5. Use an appropriate dedicated sending provider.
6. Monitor bounces and complaints.
7. Remove inactive or invalid subscribers.

## Push Notification Setup

Push notification setup requires:

- HTTPS enabled on the WordPress website
- A valid Firebase project
- A Firebase service-account JSON file
- Browser notification permission
- Registered subscriber devices or tokens
- Push notification provider configuration

Configure and manage push notifications from:

**CloudCusp Mailer > Push Notifications**

## WhatsApp Setup

WhatsApp features require a supported provider configuration and valid account credentials.

Configure WhatsApp settings from:

**CloudCusp Mailer > WhatsApp**

Supported setup, templates, and delivery features depend on the active provider and plugin tier.

## Webhook System

### Incoming Webhooks

Incoming webhooks can be used to:

- Receive external CRM data
- Create leads or subscribers
- Trigger automation workflows
- Map request data to subscriber fields
- Process external integration events
- Maintain incoming webhook logs

Configure incoming webhooks from:

**CloudCusp Mailer > Integrations**

### Outgoing Webhooks

Outgoing webhooks can notify external systems when events occur.

Common event types include:

- Subscriber creation
- Subscriber confirmation
- Subscriber updates
- Subscriber unsubscribe events
- Campaign and email events
- Automation events
- CRM and integration events
- Project and task activity

Outgoing webhook delivery uses queued processing and retry handling.

## Cron and Scheduled Tasks

CloudCusp Mailer uses WordPress scheduled events for background processing.

Scheduled processing may include:

- Email queue processing
- Campaign processing
- Automation workflows
- Sequence processing
- Push notifications
- Webhook processing
- Incoming email fetching
- CRM score calculations
- CRM digest sending
- Log cleanup
- Campaign and analytics updates

For reliable operation:

- Keep WordPress cron enabled.
- Ensure the website is regularly accessed.
- Configure a server-level cron task for WordPress where possible.
- Add the following command to a server cron scheduler:

```text
*/5 * * * * wget -q -O - https://example.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```

Replace `example.com` with your website domain.

Server cron configuration should be handled by a WordPress administrator or hosting provider.

## Privacy and Data Storage

CloudCusp Mailer stores data in custom WordPress database tables and plugin settings.

Stored information may include:

- Subscriber profile details
- Email addresses
- Subscription status
- Tags and groups
- Campaign information
- Email queue entries
- Open and click tracking
- Automation records
- Activity logs
- Webhook records
- Push notification device information
- CRM fields
- Projects and tasks
- Inbox and integration information

You should include applicable privacy disclosures in your website privacy policy and collect consent where required.

## Frequently Asked Questions

### Does CloudCusp Mailer support WooCommerce?

Yes. CloudCusp Mailer includes WooCommerce integration and related automation, subscriber, and event processing features.

### Can I import existing subscribers?

Yes. Subscribers can be imported using CSV files from the subscriber management section.

### Does the plugin support automation?

Yes. CloudCusp Mailer includes trigger, schedule, sequence, and event-based automation workflows.

### Does it support double opt-in?

Yes. The plugin includes confirmation tokens, confirmation emails, and confirmation pages.

### Does it support push notifications?

Yes. Push notification features are available with Firebase Cloud Messaging integration.

### Does it support WhatsApp?

Yes. WhatsApp modules are included in the Pro-tier plugin and require provider configuration.

### Does it include analytics?

Yes. The plugin includes open and click tracking, campaign reports, subscriber engagement information, and Vue.js dashboards.

### Does it support webhook integrations?

Yes. The plugin includes incoming webhooks, outgoing webhooks, webhook logs, retries, and REST API endpoints.

### Which PHP version is required?

PHP 8.0 or later is required.

### Where can I find settings?

Open **CloudCusp Mailer > Settings** in the WordPress admin area.

## Troubleshooting

### Campaign Emails Are Not Sending

1. Verify the email provider configuration.
2. Verify sender and recipient email addresses.
3. Test the email provider connection.
4. Check campaign and queue status.
5. Confirm WordPress cron is running.
6. Check server and application logs.
7. Verify that your domain has valid SPF and DKIM records.

### Subscription Form Is Not Working

1. Confirm JavaScript is enabled.
2. Verify the shortcode is written correctly.
3. Confirm that the form template exists.
4. Verify that list IDs are valid.
5. Check browser console errors.
6. Test WordPress AJAX processing.
7. Clear website caching.

### Push Notifications Are Not Working

1. Confirm the website uses HTTPS.
2. Verify the Firebase service-account JSON file.
3. Confirm browser notification permissions.
4. Verify push subscriber devices are saved.
5. Check push notification campaign status.
6. Review push notification logs.

### Webhooks Are Failing

1. Verify the webhook URL.
2. Confirm authentication credentials.
3. Review webhook logs.
4. Verify that the external service is reachable.
5. Check the WordPress cron queue.
6. Confirm the event is enabled.

### Automation Is Not Running

1. Confirm the automation is active.
2. Verify trigger conditions.
3. Check automation logs.
4. Confirm WordPress cron is running.
5. Verify that required integrations are configured.

## Hooks and Filters

CloudCusp Mailer may expose WordPress actions and filters for custom integrations. Use only hooks documented for your plugin version and verify behavior before production use.

Avoid overriding internal database or tracking processes unless you understand the implementation.

## Changelog

### 2.2.1

- Updated CRM and marketing modules
- Email campaign and automation improvements
- Subscriber and CRM profile support
- Push notification improvements
- WhatsApp module
- Email inbox module
- Project and task management
- Incoming and outgoing webhooks
- Smart-link tracking
- Vue.js reporting dashboard
- AI Writer support
- Improved event, cron, and queue processing
- Enhanced security and logging

### Earlier Versions

Earlier releases included subscriber management, email campaigns, templates, tracking, automation, provider integrations, analytics, webhooks, push notifications, and CRM functionality.

## Upgrade Notice

### 2.2.1

Back up your WordPress files and database before upgrading. Review plugin settings and provider credentials after the upgrade.

## Screenshots

1. CloudCusp Mailer dashboard
2. Campaign management
3. Visual email template builder
4. Subscriber and CRM management
5. Automation workflows
6. Marketing analytics
7. Push notification campaigns
8. WhatsApp management
9. Integrations and webhooks
10. Plugin settings

## Support

- Website: https://cloudcusp.com
- Product page: https://cloudcusp.com/mailer
- Email: support@cloudcusp.com
- Documentation: https://docs.cloudcusp.com

## License

CloudCusp Mailer is released under the GPL v2 or later.

This plugin is distributed without warranty. Always test the plugin in a staging environment before deploying it to production.

## Security Notice

- Keep WordPress and PHP updated.
- Use strong administrator passwords.
- Restrict plugin administration roles.
- Protect API keys and Firebase credentials.
- Enable HTTPS.
- Review webhook authentication.
- Maintain regular database and file backups.
- Monitor subscriber activity and delivery logs.
- Remove unused integrations and private credentials.

## Credits

**Developed by:** [CloudCusp](https://cloudcusp.com)

**Built with:**

- [Vue.js](https://vuejs.org) - UI framework
- [ECharts](https://echarts.apache.org) - Analytics charts
- [DataTables](https://datatables.net) - Data tables
- [Font Awesome](https://fontawesome.com) - Icons

## Disclaimer

This plugin requires regular WordPress updates and PHP version compatibility. Always back up your WordPress site before installing or updating plugins.
