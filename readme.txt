=== CloudCusp Mailer - CRM & Marketing Solution ===
Contributors: cloudcusp,nishantkg
Donate link: https://cloudcusp.com/mailer
Tags: email marketing, crm, automation, webhoos, push notifications
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Plugin URI: https://cloudcusp.com/mailer
Author: CLOUDCUSP
Author URI: https://cloudcusp.com
Text Domain: ccsp-mailer
Domain Path: /languages

A comprehensive CRM and marketing solution.

== Description ==

CloudCusp Mailer is an all-in-one CRM and email marketing platform for WordPress.

It helps you organize subscribers and leads, build campaigns, create automation workflows, track engagement, send push notifications, manage projects and tasks, integrate third-party applications, and view detailed marketing reports.

= Main Features =

**Email Marketing**

* Campaign creation and management
* Subscriber and audience management
* Lists and subscriber groups
* Email templates and visual template builder
* Bulk email sending
* Campaign scheduling
* Email queue processing
* Email open, link, and smart-link tracking
* Bounce and delivery handling
* Double opt-in confirmation
* Unsubscribe and preference management
* Email activity logs
* Welcome emails
* Drip and trigger-based sequences
* Sender and email provider settings
* Test email sending

**CRM and Subscriber Management**

* Subscriber profiles
* Lead and customer contact types
* Subscriber tags and segments
* Custom subscriber fields
* CRM engagement scoring
* Subscriber lifetime value
* CSV import and export
* Search and filtering
* Subscriber activity history
* Company and contact owner records
* Automatic WordPress user registration handling
* Role-based subscription settings

**Automation and Workflows**

* Visual automation workflow builder
* Trigger-based automation
* Scheduled automation
* Time-based workflows
* Event-based workflows
* Automation execution logs
* Welcome sequences
* WooCommerce-related automation integrations
* Automation templates
* Automation status monitoring

**Analytics and Reports**

* Real-time campaign statistics
* Open and click tracking
* Engagement reports
* Subscriber growth reports
* Central marketing reports
* Campaign-level reports
* Vue.js-powered dashboards
* Geographic and device analytics
* Email activity reporting
* CRM performance information
* Scheduled CRM digest emails

**Templates and AI**

* Pre-built email templates
* Custom template builder
* Template sections and reusable components
* Template import and export
* AI Writer module
* Generated marketing content

**Push Notifications**

* Firebase Cloud Messaging integration
* Push notification campaigns
* Device and audience management
* Tags and topics
* Push notification scheduling
* Push notification analytics
* Delivery and single-campaign reports
* Frontend subscription support
* Push notification templates
* Firebase service-account configuration

**WhatsApp**

* WhatsApp campaign management
* WhatsApp templates
* WhatsApp automation support
* Provider configuration
* WhatsApp delivery processing
* WhatsApp-related audience and campaign tools

**Email Inbox**

* Connected email inboxes
* Email mailbox settings
* IMAP email fetching
* Inbox folders
* Email viewing and management
* Inbox integration with CRM workflows

**Webhooks and Integrations**

* Incoming webhook endpoints
* Incoming webhook authentication
* CRM event processing
* Create-lead and subscriber actions
* Outgoing webhook events
* Webhook logs and retry handling
* Third-party integration system
* Integration processors
* REST API support
* Email provider webhooks
* WooCommerce integration

**Projects and Tasks**

* Project management
* Project details and settings
* Task management
* Task assignments
* Project activity logs
* Team and role controls
* CRM-related task workflows

**Smart Links and Tracking**

* Smart link creation and management
* Custom link destinations
* Link click tracking
* Campaign tracking
* Email open tracking
* Subscriber-level engagement tracking

**Security and Compliance**

* GDPR-oriented subscription handling
* Double opt-in confirmation
* Automatic unsubscribe links
* Subscriber preference management
* CAN-SPAM-friendly tools
* WordPress nonce verification
* Role-based administration
* Encrypted configuration support
* Restricted private and sensitive files
* Webhook authentication
* Activity and security logs

== Installation ==

= Automatic Installation =

1. Log in to your WordPress administration area.
2. Open **Plugins > Add New**.
3. Search for “CloudCusp Mailer”.
4. Click **Install Now**.
5. Click **Activate**.
6. Open **CloudCusp Mailer** from the WordPress admin menu.

= Manual Installation =

1. Upload the `ccsp-mailer` folder to `/wp-content/plugins/`.
2. Log in to WordPress.
3. Open **Plugins**.
4. Locate **CloudCusp Mailer**.
5. Click **Activate**.

= Initial Setup =

1. Open **CloudCusp Mailer > Settings**.
2. Configure your company and sender details.
3. Add your email provider credentials.
4. Configure unsubscribe and confirmation settings.
5. Create a subscriber list.
6. Add the subscription form to a page or post.
7. Create and send your first campaign.

== Quick Start ==

= Create a Subscriber List =

1. Open **CloudCusp Mailer > Lists & Groups**.
2. Create a list or group.
3. Enter a name and description.
4. Save the list.
5. Add subscribers manually or import a CSV file.

= Add a Subscription Form =

Use the following shortcode:

`[ccspmailer_form]`

The shortcode supports these parameters:

* `form` - Form template name, for example `form1`
* `lists` - Comma-separated list IDs
* `title` - Form heading
* `button_text` - Subscription button text
* `show_name_fields` - Show or hide name fields
* `redirect_url` - Redirect URL after successful subscription
* `description` - Additional form description

Example:

`[ccspmailer_form form="form1" title="Join our newsletter" button_text="Subscribe" show_name_fields="true" lists="1,2" redirect_url="/thank-you/" description="Receive our latest updates."]`

Only form template names matching `form` followed by a number are accepted. For example:

* `form1`
* `form2`
* `form3`

Invalid or missing form templates display an error message.

= Create a Campaign =

1. Open **CloudCusp Mailer > Campaigns**.
2. Click **Create Campaign**.
3. Enter the campaign name and subject.
4. Select an email template or create a new design.
5. Select the target subscribers or lists.
6. Configure scheduling and delivery settings.
7. Preview and send or schedule the campaign.

= Create an Automation =

1. Open **CloudCusp Mailer > Automation**.
2. Create or select an automation workflow.
3. Choose a trigger.
4. Add email or integration actions.
5. Configure timing and conditions.
6. Activate the workflow.

== Admin Sections ==

CloudCusp Mailer includes the following WordPress administration areas:

* Dashboard
* Campaigns
* Subscribers
* Lists & Groups
* Templates
* AI Writer
* Automation
* Smart Links
* Integrations
* Reports
* Email Activities
* Inboxes
* Projects & Tasks
* Settings
* Push Notifications
* WhatsApp

Available sections can depend on the installed plugin tier and enabled modules.

== Email Provider Configuration ==

Configure email providers from:

**CloudCusp Mailer > Settings**

Supported provider integration areas include:

* WordPress email sending
* SendGrid
* Mailgun
* Amazon SES
* Custom email provider webhooks
* SMTP-related configuration

Always verify sender addresses and domain authentication before sending campaigns.

For improved email delivery:

1. Configure SPF.
2. Configure DKIM.
3. Configure DMARC.
4. Use a verified sender domain.
5. Use an appropriate dedicated sending provider.
6. Monitor bounces and complaints.
7. Remove inactive or invalid subscribers.

== Push Notification Setup ==

Push notification setup requires:

* HTTPS enabled on the WordPress website
* A valid Firebase project
* A Firebase service-account JSON file
* Browser notification permission
* Registered subscriber devices or tokens
* Push notification provider configuration

Configure and manage push notifications from:

**CloudCusp Mailer > Push Notifications**

== WhatsApp Setup ==

WhatsApp features require a supported provider configuration and valid account credentials.

Configure WhatsApp settings from:

**CloudCusp Mailer > WhatsApp**

Supported setup, templates, and delivery features depend on the active provider and plugin tier.

== Webhook System ==

= Incoming Webhooks =

Incoming webhooks can be used to:

* Receive external CRM data
* Create leads or subscribers
* Trigger automation workflows
* Map request data to subscriber fields
* Process external integration events
* Maintain incoming webhook logs

Configure incoming webhooks from:

**CloudCusp Mailer > Integrations**

= Outgoing Webhooks =

Outgoing webhooks can notify external systems when events occur.

Common event types include:

* Subscriber creation
* Subscriber confirmation
* Subscriber updates
* Subscriber unsubscribe events
* Campaign and email events
* Automation events
* CRM and integration events
* Project and task activity

Outgoing webhook delivery uses queued processing and retry handling.

== Cron and Scheduled Tasks ==

CloudCusp Mailer uses WordPress scheduled events for background processing.

Scheduled processing may include:

* Email queue processing
* Campaign processing
* Automation workflows
* Sequence processing
* Push notifications
* Webhook processing
* Incoming email fetching
* CRM score calculations
* CRM digest sending
* Log cleanup
* Campaign and analytics updates

For reliable operation:

* Keep WordPress cron enabled.
* Ensure the website is regularly accessed.
* Configure a server-level cron task for WordPress where possible.
* Add the following command to a server cron scheduler:

`*/5 * * * * wget -q -O - https://example.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1`

Replace `example.com` with your website domain.

Server cron configuration should be handled by a WordPress administrator or hosting provider.

== Privacy and Data Storage ==

CloudCusp Mailer stores data in custom WordPress database tables and plugin settings.

Stored information may include:

* Subscriber profile details
* Email addresses
* Subscription status
* Tags and groups
* Campaign information
* Email queue entries
* Open and click tracking
* Automation records
* Activity logs
* Webhook records
* Push notification device information
* CRM fields
* Projects and tasks
* Inbox and integration information

You should include applicable privacy disclosures in your website privacy policy and collect consent where required.

== Frequently Asked Questions ==

= Does CloudCusp Mailer support WooCommerce? =

Yes. CloudCusp Mailer includes WooCommerce integration and related automation, subscriber, and event processing features.

= Can I import existing subscribers? =

Yes. Subscribers can be imported using CSV files from the subscriber management section.

= Does the plugin support automation? =

Yes. CloudCusp Mailer includes trigger, schedule, sequence, and event-based automation workflows.

= Does it support double opt-in? =

Yes. The plugin includes confirmation tokens, confirmation emails, and confirmation pages.

= Does it support push notifications? =

Yes. Push notification features are available with Firebase Cloud Messaging integration.

= Does it support WhatsApp? =

Yes. WhatsApp modules are included in the Pro-tier plugin and require provider configuration.

= Does it include analytics? =

Yes. The plugin includes open and click tracking, campaign reports, subscriber engagement information, and Vue.js dashboards.

= Does it support webhook integrations? =

Yes. The plugin includes incoming webhooks, outgoing webhooks, webhook logs, retries, and REST API endpoints.

= Which PHP version is required? =

PHP 8.0 or later is required.

= Where can I find settings? =

Open **CloudCusp Mailer > Settings** in the WordPress admin area.

== Troubleshooting ==

= Campaign emails are not sending =

1. Verify the email provider configuration.
2. Verify sender and recipient email addresses.
3. Test the email provider connection.
4. Check campaign and queue status.
5. Confirm WordPress cron is running.
6. Check server and application logs.
7. Verify that your domain has valid SPF and DKIM records.

= Subscription form is not working =

1. Confirm JavaScript is enabled.
2. Verify the shortcode is written correctly.
3. Confirm that the form template exists.
4. Verify that list IDs are valid.
5. Check browser console errors.
6. Test WordPress AJAX processing.
7. Clear website caching.

= Push notifications are not working =

1. Confirm the website uses HTTPS.
2. Verify the Firebase service-account JSON file.
3. Confirm browser notification permissions.
4. Verify push subscriber devices are saved.
5. Check push notification campaign status.
6. Review push notification logs.

= Webhooks are failing =

1. Verify the webhook URL.
2. Confirm authentication credentials.
3. Review webhook logs.
4. Verify that the external service is reachable.
5. Check the WordPress cron queue.
6. Confirm the event is enabled.

= Automation is not running =

1. Confirm the automation is active.
2. Verify trigger conditions.
3. Check automation logs.
4. Confirm WordPress cron is running.
5. Verify that required integrations are configured.

== Hooks and Filters ==

CloudCusp Mailer may expose WordPress actions and filters for custom integrations. Use only hooks documented for your plugin version and verify behavior before production use.

Avoid overriding internal database or tracking processes unless you understand the implementation.

== Changelog ==

= 2.2.1 =

* Updated CRM and marketing modules
* Email campaign and automation improvements
* Subscriber and CRM profile support
* Push notification improvements
* WhatsApp module
* Email inbox module
* Project and task management
* Incoming and outgoing webhooks
* Smart-link tracking
* Vue.js reporting dashboard
* AI Writer support
* Improved event, cron, and queue processing
* Enhanced security and logging

= Earlier Versions =

Earlier releases included subscriber management, email campaigns, templates,provider integrations, analytics,  and CRM functionality.

== Upgrade Notice ==

= 2.2.1 =

Back up your WordPress files and database before upgrading. Review plugin settings and provider credentials after the upgrade.

== Screenshots ==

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

== Support ==

* Website: https://cloudcusp.com
* Product page: https://cloudcusp.com/mailer
* Email: contact@cloudcusp.com
* Documentation: https://docs.cloudcusp.com


== License ==

CloudCusp Mailer is released under the GPL v2 or later.

This plugin is distributed without warranty. Always test the plugin in a staging environment before deploying it to production.


== External services ==

CloudCusp Mailer can connect to third-party services when an administrator configures and uses the corresponding feature. The plugin does not send data to every service listed below on every page load. Data is sent only under the conditions described for that service. The external provider processes data under its own terms and privacy policy; site owners should review those policies and inform their users as appropriate.

= Email delivery (Free and Pro; optional) =

The email provider is selected and configured by the site administrator in CloudCusp Mailer settings. When an email is sent—or when an administrator runs a provider test—the selected provider receives the message data needed to deliver or test it. Depending on the provider and message, this can include recipient and sender email addresses and names, subject, HTML and plain-text body, reply-to address, CC/BCC, attachments, and delivery or tracking metadata. The provider may also receive connection information such as the sending server's IP address.

* **SendGrid** — Endpoint: https://api.sendgrid.com/v3 · Terms: https://www.twilio.com/en-us/legal/tos · Privacy: https://www.twilio.com/en-us/legal/privacy
* **Mailgun** — Endpoint: https://api.mailgun.net/v3 or https://api.eu.mailgun.net/v3, depending on the configured region · Terms: https://www.mailgun.com/legal/terms/ · Privacy: https://www.mailgun.com/legal/privacy-policy/
* **Emailit** — Endpoint: https://api.emailit.com/v2 · Terms: https://emailit.com/terms-of-service/ · Privacy: https://emailit.com/privacy-policy/
* **Amazon Simple Email Service (SES)** — Endpoint: an AWS regional endpoint, for example https://email.us-east-1.amazonaws.com · Terms: https://aws.amazon.com/service-terms/ · Privacy: https://aws.amazon.com/privacy/

CloudCusp Mailer also supports WordPress's wp_mail() and administrator-configured SMTP or other mail transports. The destination and applicable terms for those transports depend on the site's WordPress hosting, mail configuration, and any other installed mail plugins; they are not fixed by CloudCusp Mailer. Review the selected mail provider's terms and privacy policy.

= Google reCAPTCHA (Free and Pro; optional) =

If an administrator enables Google reCAPTCHA for a subscription form and configures its keys, the visitor's browser loads Google's reCAPTCHA script when the form is displayed and submits a response token when the visitor submits the form. CloudCusp Mailer sends that token, the configured secret key, and the visitor's IP address to Google's verification endpoint to check the submission. Google also receives the ordinary connection data associated with loading and using its script, such as the visitor's IP address and browser/device information.

Endpoint: https://www.google.com/recaptcha/api.js and https://www.google.com/recaptcha/api/siteverify
Terms: https://policies.google.com/terms
Privacy: https://policies.google.com/privacy

= AI Writer (Pro; optional) =

AI Writer is disabled until an administrator enables and configures it. When a user requests AI generation, CloudCusp Mailer sends the submitted prompt and the content or context selected for that generation to the configured provider. The provider returns generated text. Depending on the chosen task, the content may include email copy, subject lines, template text, or other text entered into the AI Writer. Do not include information in prompts unless you are authorized to share it with the configured provider.

* **OpenAI API** — Endpoint: https://api.openai.com/v1 · Terms: https://openai.com/policies/business-terms/ · Privacy: https://openai.com/policies/privacy-policy/
* **Google Gemini API** — Endpoint: https://generativelanguage.googleapis.com/v1beta · Terms: https://ai.google.dev/gemini-api/terms · Privacy: https://policies.google.com/privacy
* **Anthropic API** — Endpoint: https://api.anthropic.com/v1 · Terms: https://www.anthropic.com/legal/commercial-terms · Privacy: https://www.anthropic.com/legal/privacy

AI Writer also supports the WordPress AI Client when available. That option may send prompts and related content to the AI provider configured through WordPress. The destination and applicable terms and privacy policy depend on that provider; review them in WordPress's AI provider configuration before enabling or using it.

= Firebase Cloud Messaging (Pro; optional) =

When an administrator configures push notifications and sends or tests a notification, the configured Firebase/Google messaging service is used to deliver it to registered devices. Depending on the operation, the data sent can include device registration tokens, notification title and body, notification options or custom data, and Firebase project credentials or authorization data. Google also receives ordinary connection data needed to process the request.

Terms: https://firebase.google.com/terms
Privacy: https://policies.google.com/privacy

= Gravatar (Free and Pro; fallback avatar) =

When a user has no custom avatar, the plugin uses WordPress's get_avatar_url() fallback, which may request an avatar from Gravatar. The request URL contains a hash derived from the user's email address and an image-size parameter. When the browser requests that image, Gravatar receives the requester's IP address and normal browser request information. Users who do not want that request can upload a custom avatar or configure a different WordPress avatar provider.

Terms: https://automattic.com/tos/
Privacy: https://automattic.com/privacy/


= Disabling or changing external services =

To stop using an optional provider, disable the related feature or remove its credentials in CloudCusp Mailer settings. For webhooks, remove or disable the configured webhook or automation. WordPress mail, SMTP, and WordPress AI Client destinations are controlled by the site's own configuration and other installed plugins. Disabling a feature stops future requests but does not delete data already received by an external provider.


== Security Notice ==

* Keep WordPress and PHP updated.
* Use strong administrator passwords.
* Restrict plugin administration roles.
* Protect API keys and Firebase credentials.
* Enable HTTPS.
* Review webhook authentication.
* Maintain regular database and file backups.
* Monitor subscriber activity and delivery logs.
* Remove unused integrations and private credentials.

== Credits ==

**Developed by:** CloudCusp - https://cloudcusp.com

**Built with:**
* Vue.js - https://vuejs.org
* ECharts - https://echarts.apache.org
* Font Awesome - https://fontawesome.com

== Third-party libraries ==

Some bundled third-party libraries do not include complete package metadata in their distributed JavaScript files. Their documentation is provided below:

* **lab2view Vue Email Editor** — Repository: https://github.com/lab2view/vue-email-editor
* **MJML** — v4.18.0 — MIT License — https://github.com/mjmlio/mjml
* **Vue Flow** — v1.48.2 — MIT License — https://github.com/bcakmakoglu/vue-flow
* **WordPress I18n** — GPL-2.0-or-later — https://github.com/WordPress/gutenberg/tree/trunk/packages/i18n
* **Marked** — v18.1.2 — MIT License — https://github.com/markedjs/marked
* **DOMPurify** — v3.4.17 — Apache License 2.0 and Mozilla Public License 2.0 — https://github.com/cure53/DOMPurify
* **Highlight.js** — v11.12.0 — BSD 3-Clause License — https://github.com/highlightjs/highlight.js


== Disclaimer ==

This plugin requires regular WordPress updates and PHP version compatibility. Always backup your WordPress site before installing or updating plugins.
