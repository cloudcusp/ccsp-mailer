<?php

if (!defined('ABSPATH')) {
exit;
}

class ccspmailer_TemplateBuilder {
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

protected $sectionGenerator;

public function __construct() {
$this->sectionGenerator = new CCSP_Mailer_EmailSectionGenerator();
}

private $social_icons = [
'facebook' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>',
'twitter' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/></svg>',
'linkedin' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>',
'instagram' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>',
'pinterest' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.174-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.402.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.357-.629-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24.009 12.017 24c6.624 0 11.99-5.367 11.99-12C24.007 5.367 18.641.001.012.001z"/></svg>',
'youtube' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>',
'tiktok' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>',
'whatsapp' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.029-.967-.272-.099-.471-.148-.67.15-.198.297-.767.967-.94 1.164-.173.198-.347.223-.644.074-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.149-.173.198-.297.298-.495.099-.198.05-.371-.025-.52-.075-.148-.67-1.611-.916-2.207-.242-.579-.487-.5-.67-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.262.489 1.694.626.712.227 1.36.195 1.872.118.571-.085 1.758-.718 2.006-1.411.248-.694.248-1.289.173-1.412-.074-.124-.272-.198-.57-.347m-5.421 6.403h-.003a8.65 8.65 0 01-4.396-1.204l-.315-.187-3.268.856.872-3.193-.205-.328a8.57 8.57 0 01-1.322-4.529c0-4.776 3.884-8.66 8.662-8.66 2.317 0 4.494.9 6.142 2.548a8.58 8.58 0 012.544 6.115c-.003 4.776-3.887 8.66-8.671 8.66m7.413-16.073A10.616 10.616 0 0012.05 1.5c-5.9 0-10.7 4.797-10.704 10.693 0 1.886.493 3.726 1.433 5.35L1.5 22.5l5.148-1.351a10.56 10.56 0 005.393 1.452h.005c5.896 0 10.696-4.797 10.699-10.693 0-2.856-1.111-5.541-3.122-7.553"/></svg>'
];

public function processEmailContent($content, $subscriber, $campaign, $campaign_settings, $social_links) {

if (is_string($content) && $this->isHtml($content) && !$this->looksLikeJson($content)) {
return $this->processHtmlContent($content, $subscriber, $campaign, $campaign_settings, $social_links);
}

$data = [];

if (is_string($content)) {
$cleanContent = trim($content);

$decoded = json_decode($cleanContent, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
$decoded = json_decode(stripslashes($cleanContent), true);
}

if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
$decoded_once = json_decode(stripslashes($cleanContent), true);
if (is_string($decoded_once)) {
$decoded = json_decode($decoded_once, true);
}
}

if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
$data = $decoded;
} else {
ccsp_log("processEmailContent: Invalid JSON content. Error: " . json_last_error_msg());

if ($this->isHtml($content)) {
return $this->processHtmlContent($content, $subscriber, $campaign, $campaign_settings, $social_links);
}
return $content;
}

} elseif (is_array($content)) {
$data = $content;
} else {
ccsp_log("processEmailContent: Unsupported content type " . gettype($content));
return $content;
}

$email_type = isset($data['template_type']) ? $data['template_type'] : 'newsletter';

$template_data = $this->prepareTemplateData($data, $subscriber, $campaign, $campaign_settings, $social_links);

switch ($email_type) {
case 'monthly_newsletter':
return $this->generateMonthlyNewsletterEmail($template_data);
case 'welcome':
return $this->generateWelcomeMailBody($template_data);
case 'newsletter_subscribe_welcome':
return $this->generateNewsletterSubscribeWelcomeEmail($template_data);
case 'all_sections':
return $this->generateAllSectionsEmail($template_data);

default:
return $this->generateMonthlyNewsletterEmail($template_data);
}
}

private function looksLikeJson($string) {
$string = trim($string);
return (
(strlen($string) > 1) &&
(($string[0] === '{' && substr($string, -1) === '}') ||
($string[0] === '[' && substr($string, -1) === ']'))
);
}

private function isHtml($string) {
return preg_match('/<[^>]+>/', $string);
}

private function isJson($string) {
json_decode($string);
return (json_last_error() === JSON_ERROR_NONE);
}

protected function needsTemplateProcessing($content) {

if (!is_string($content) || trim($content) === '') {
return false;
}

$decoded = json_decode($content, true);

if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && isset($decoded['template_type'])) {
return true;
}

return false;
}

protected function prepareTemplateData($data, $subscriber, $campaign, $campaign_settings, $social_links) {
$defaults = [
'companyname' => $campaign_settings['company_name'] ?? get_option('ccspmailer_company_name', get_bloginfo('name')),
'company_name' => $campaign_settings['company_name'] ?? get_option('ccspmailer_company_name', get_bloginfo('name')),

'title' => $data['title'] ?? 'You are In! Lets Make Tech Work for You',
'subtitle' => $data['subtitle'] ?? 'Insights & Updates',
'sections' => $data['sections'] ?? [],
'first_name' => $subscriber->first_name ?? 'Valued Subscriber',
'last_name' => $subscriber->last_name ?? '',
'email' => $subscriber->email ?? '',
'company_address' => $parsed_data['company_address'] ?? get_option('ccspmailer_company_address', ''),
'website_url' => home_url(),
'contact_url' => $parsed_data['contact_url'] ?? home_url('/contact-us'),
'privacy_policy_url' => $parsed_data['privacy_policy_url'] ?? home_url('/privacy-policy'),
'unsubscribe_url' => $this->generate_unsubscribe_link($subscriber) ?? '#',
'preferences_url' => $this->generate_manage_preferences_link($subscriber) ?? '#',
'social_links' => $social_links,
'preheader' => $campaign_settings['preheader'] ?? 'Notifications from ' . $campaign_settings['company_name'],
'tracking_pixel_url' => !empty($campaign_settings['track_opens'])
? esc_url(home_url('/?ccspmopn=1&cid=' . $campaign->id . '&sid=' . $subscriber->id))
: '',
];

return array_merge($defaults, $data);
}

protected function generateMonthlyNewsletterEmail($data) {
$header = $this->generateHeader($data['companyname'], $data['title'], $data['subtitle']);
$footer = $this->generateFooter(
$data['companyname'],
$data['company_address'],
$data['social_links'],
$data['unsubscribe_url'],
$data['preferences_url'],
$data['privacy_policy_url'],
$data['contact_url']
);

$content = '';
if (!empty($data['sections'])) {
foreach ($data['sections'] as $section) {
if (empty($section['type'])) continue;
switch ($section['type']) {
case 'starting':
$content .= $this->sectionGenerator->generateStartingSection($section, $data);
break;
case 'lastly':
$content .= $this->sectionGenerator->generateLastlySection($section, $data);
break;
case 'welcome':
$content .= $this->sectionGenerator->generateWelcomeSection($section, $data);
break;
case 'paragraph':
$content .= $this->sectionGenerator->generateParagraphSection($section, $data);
break;
case 'blog':
$content .= $this->sectionGenerator->generateBlogSection($section, $data);
break;
case 'new_software':
$content .= $this->sectionGenerator->generateNewSoftwareSection($section, $data);
break;
case 'upcoming_event':
$content .= $this->sectionGenerator->generateUpcomingEventSection($section, $data);
break;
case 'marketplace_highlights':
$content .= $this->sectionGenerator->generateMarketplaceHighlightsSection($section, $data);
break;
case 'tips':
$content .= $this->sectionGenerator->generateTipsSection($section, $data);
break;
case 'promo':
$content .= $this->sectionGenerator->generatePromoSection($section, $data);
break;
case 'team_update':
$content .= $this->sectionGenerator->generateTeamUpdateSection($section, $data);
break;
case 'industry_news':
$content .= $this->sectionGenerator->generateIndustryNewsSection($section, $data);
break;
case 'endsection':
$content .= $this->sectionGenerator->generateEndSection($section, $data);
break;
default:

break;
}
}
}

return $this->wrapEmailTemplate($header, $content, $footer, $data);
}

protected function generateWelcomeMailBody($data) {
$header = $this->generateHeader($data['companyname'], $data['title'], $data['subtitle']);
$footer = $this->generateFooter(
$data['companyname'],
$data['company_address'],
$data['social_links'],
$data['unsubscribe_url'],
$data['preferences_url'],
$data['privacy_policy_url'],
$data['contact_url']
);

$content = '';
if (!empty($data['sections'])) {
foreach ($data['sections'] as $section) {
if (empty($section['type'])) continue;
switch ($section['type']) {
case 'starting':
$content .= $this->sectionGenerator->generateStartingSection($section, $data);
break;
case 'lastly':
$content .= $this->sectionGenerator->generateLastlySection($section, $data);
break;
case 'welcome':
$content .= $this->sectionGenerator->generateWelcomeSection($section, $data);
break;
case 'feature_highlight':
$content .= $this->sectionGenerator->generateFeatureHighlightSection($section, $data);
break;
case 'resource':
$content .= $this->sectionGenerator->generateResourceSection($section, $data);
break;
case 'community':
$content .= $this->sectionGenerator->generateCommunitySection($section, $data);
break;
case 'milestone':
$content .= $this->sectionGenerator->generateMilestoneSection($section, $data);
break;
case 'endsection':
$content .= $this->sectionGenerator->generateEndSection($section, $data);
break;
default:

break;
}
}
}

return $this->wrapEmailTemplate($header, $content, $footer, $data);
}

private function generateNewsletterSubscribeWelcomeEmail($data) {
$header = $this->generateHeader($data['companyname'], $data['title'], $data['subtitle']);
$footer = $this->generateFooter(
$data['companyname'],
$data['company_address'],
$data['social_links'],
$data['unsubscribe_url'],
$data['preferences_url'],
$data['privacy_policy_url'],
$data['contact_url']
);

$sections_html = '';
if (!empty($data['sections'])) {
foreach ($data['sections'] as $section) {
if (empty($section['type'])) continue;
switch ($section['type']) {
case 'starting':
$sections_html .= $this->sectionGenerator->generateStartingSection($section, $data);
break;
case 'paragraph':
$sections_html .= $this->sectionGenerator->generateParagraphSection($section, $data);
break;

case 'available_software':
$sections_html .= $this->sectionGenerator->generateAvailableSoftwareSection($section, $data);
break;
case 'tips':
$sections_html .= $this->sectionGenerator->generateTipsSection($section, $data);
break;
case 'blog':
$sections_html .= $this->sectionGenerator->generateBlogSection($section, $data);
break;
case 'lastly':
$sections_html .= $this->sectionGenerator->generateLastlySection($section, $data);
break;
default:

break;
}
}
}

return $this->wrapEmailTemplate($header, $sections_html, $footer, $data);
}

protected function generateAllSectionsEmail($data) {

$header = $this->generateHeader($data['companyname'], $data['title'], $data['subtitle']);
$footer = $this->generateFooter(
$data['companyname'],
$data['company_address'],
$data['social_links'],
$data['unsubscribe_url'],
$data['preferences_url'],
$data['privacy_policy_url'],
$data['contact_url']
);
$sections_html = '';

if (!empty($data['sections']) && is_array($data['sections'])) {
foreach ($data['sections'] as $section) {
if (empty($section['type'])) continue;
$type = $section['type'];

switch ($type) {
case 'starting':
$sections_html .= $this->sectionGenerator->generateStartingSection($section, $data);
break;
case 'lastly':
$sections_html .= $this->sectionGenerator->generateLastlySection($section, $data);
break;
case 'welcome':
$sections_html .= $this->sectionGenerator->generateWelcomeSection($section, $data);
break;
case 'endsection':
$sections_html .= $this->sectionGenerator->generateEndSection($section, $data);
break;
case 'blog':
$sections_html .= $this->sectionGenerator->generateBlogSection($section, $data);
break;
case 'paragraph':
$sections_html .= $this->sectionGenerator->generateParagraphSection($section, $data);
break;
case 'new_software':
$sections_html .= $this->sectionGenerator->generateNewSoftwareSection($section, $data);
break;
case 'vote_feature':
$sections_html .= $this->sectionGenerator->generateVoteFeatureSection($section, $data);
break;
case 'poll_survey':
$sections_html .= $this->sectionGenerator->generatePollSurveySection($section, $data);
break;
case 'marketplace_highlights':
$sections_html .= $this->sectionGenerator->generateMarketplaceHighlightsSection($section, $data);
break;
case 'youtube_video':
$sections_html .= $this->sectionGenerator->generateYouTubeVideoSection($section, $data);
break;
case 'linkedin_publish':
$sections_html .= $this->sectionGenerator->generateLinkedInPublishSection($section, $data);
break;
case 'upcoming_event':
$sections_html .= $this->sectionGenerator->generateUpcomingEventSection($section, $data);
break;
case 'available_software':
$sections_html .= $this->sectionGenerator->generateAvailableSoftwareSection($section, $data);
break;
case 'feature_highlight':
$sections_html .= $this->sectionGenerator->generateFeatureHighlightSection($section, $data);
break;
case 'case_study':
$sections_html .= $this->sectionGenerator->generateCaseStudySection($section, $data);
break;
case 'tips':
$sections_html .= $this->sectionGenerator->generateTipsSection($section, $data);
break;
case 'promo':
$sections_html .= $this->sectionGenerator->generatePromoSection($section, $data);
break;
case 'team_update':
$sections_html .= $this->sectionGenerator->generateTeamUpdateSection($section, $data);
break;
case 'industry_news':
$sections_html .= $this->sectionGenerator->generateIndustryNewsSection($section, $data);
break;
case 'faq':
$sections_html .= $this->sectionGenerator->generateFAQSection($section, $data);
break;
case 'integration':
$sections_html .= $this->sectionGenerator->generateIntegrationSection($section, $data);
break;
case 'resource':
$sections_html .= $this->sectionGenerator->generateResourceSection($section, $data);
break;
case 'quote':
$sections_html .= $this->sectionGenerator->generateQuoteSection($section, $data);
break;
case 'job':
$sections_html .= $this->sectionGenerator->generateJobSection($section, $data);
break;
case 'community':
$sections_html .= $this->sectionGenerator->generateCommunitySection($section, $data);
break;
case 'comparison':
$sections_html .= $this->sectionGenerator->generateComparisonSection($section, $data);
break;
case 'milestone':
$sections_html .= $this->sectionGenerator->generateMilestoneSection($section, $data);
break;
default:

break;
}
}
} else {
ccsp_log('No sections found in data');
}

return $this->wrapEmailTemplate($header, $sections_html, $footer, $data);

}

private function generateHeader($companyname, $title = '', $subtitle = 'Weekly Insights & Updates') {

$title = $title ?: $companyname;

$logo_url = get_option('ccspmailer_top_right_icon_url', '');

return '
<!-- Header -->
<tr>
<td style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #ec4899 100%); padding: 30px; text-align: left; border-radius: 12px 12px 0 0; position: relative;">

<!-- Pattern overlay -->
<div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0;
background-image: radial-gradient(circle at 20% 50%, rgba(255,255,255,0.1) 1px, transparent 1px),
radial-gradient(circle at 80% 20%, rgba(255,255,255,0.1) 1px, transparent 1px),
radial-gradient(circle at 40% 80%, rgba(255,255,255,0.1) 1px, transparent 1px);
background-size: 50px 50px; border-radius: 12px 12px 0 0;">
</div>

<!-- Subtitle + Logo row -->
<table width="100%" cellpadding="0" cellspacing="0" style="position: relative; z-index: 1;">
<tr>
<td style="text-align: left; vertical-align: middle;">
<p style="color: #ffffff; font-size: 18px; margin: 0; opacity: 0.95; font-weight: 300;">
' . htmlspecialchars($subtitle) . '
</p>
</td>
<td style="text-align: right; vertical-align: middle;">
<img src="' . esc_url($logo_url) . '" alt="Logo" width="60" height="60" style="display: inline-block; max-width: 60px; border-radius: 8px;">
</td>
</tr>
</table>

<!-- Title row -->
<h1 style="color: #ffffff; font-size: 28px; font-weight: 700; margin: 0; text-transform: uppercase; letter-spacing: 1.5px; position: relative; z-index: 1; text-align: left;">
' . htmlspecialchars($title) . '
</h1>
</td>
</tr>';
}

private function generateSocialIcons($social_links) {
$icons_html = '';

$valid_links = array_filter((array) $social_links, function($url) {
return !empty($url) && $url !== '#';
});

if (empty($valid_links)) {
$fallback = [
'facebook' => get_option('ccspmailer_facebook', ''),
'twitter' => get_option('ccspmailer_twitter', ''),
'instagram' => get_option('ccspmailer_instagram', ''),
'linkedin' => get_option('ccspmailer_linkedin', ''),
'youtube' => get_option('ccspmailer_youtube', ''),
'whatsapp' => get_option('ccspmailer_whatsapp', ''),

'pinterest' => get_option('ccspmailer_pinterest', ''),
'tiktok' => get_option('ccspmailer_tiktok', '')
];
$valid_links = array_filter($fallback, function($url) {
return !empty($url) && $url !== '#';
});
}

if (!empty($valid_links)) {
$icons_html .= '<span style="font-weight: bold; color: #374151; margin-right: 8px;">Follow us:</span>';
foreach ($valid_links as $platform => $url) {
$icons_html .= '
<a href="' . esc_url($url) . '" style="display: inline-block; margin: 0 10px; text-decoration: none; color: #9ca3af;" target="_blank" rel="noopener noreferrer">
' . esc_html(ucfirst($platform)) . '
</a>';
}
}

return $icons_html;
}

private function generateFooter($companyname, $company_address, $social_links, $unsubscribe_url, $preferences_url, $privacy_policy_url = '', $contact_url = '') {
$social_icons = $this->generateSocialIcons($social_links);

$additional_links = '';
if (!empty($privacy_policy_url)) {
$additional_links .= ' | <a href="' . esc_url($privacy_policy_url) . '" style="color: #8b5cf6; text-decoration: none;">Privacy Policy</a>';
}
if (!empty($contact_url)) {
$additional_links .= ' | <a href="' . esc_url($contact_url) . '" style="color: #8b5cf6; text-decoration: none;">Contact Us</a>';
}

$from_email = sanitize_email(
(string) get_option('ccspmailer_from_email', '')
);

if (!is_email($from_email)) {
$site_host = wp_parse_url(home_url(), PHP_URL_HOST);
$fallback_email = is_string($site_host)
? sanitize_email('notification@' . $site_host)
: '';

$from_email = is_email($fallback_email) ? $fallback_email : '';
}

return '
<!-- Footer -->
<tr>
<td style="background-color: #1f2937; padding: 40px; text-align: center; border-radius: 0 0 12px 12px;">
<!-- Social Icons -->
<div style="margin-bottom: 25px;">
' . $social_icons . '
</div>

<div style="margin-bottom: 20px;">
<p style="color: #9ca3af; font-size: 16px; font-weight: 700; margin: 0 0 5px 0; text-transform: uppercase;">
' . htmlspecialchars($companyname) . '
</p>
<p style="color: #6b7280; font-size: 14px; line-height: 1.5; margin: 0;">
' . htmlspecialchars($company_address) . '
</p>
</div>

<div style="border-top: 1px solid #374151; padding-top: 20px;">
<p style="color: #6b7280; font-size: 12px; line-height: 1.4; margin: 0;">
You received this email because you are added in our mailing list.<br>
You can manage your email preferences anytime using the links below. <br>
<a href="' . esc_url($unsubscribe_url) . '" style="color: #8b5cf6; text-decoration: none;">Unsubscribe</a> |
<a href="' . esc_url($preferences_url) . '" style="color: #8b5cf6; text-decoration: none;">Update Preferences</a>' . $additional_links . '
</p>
</div>
</td>
</tr>';
}

private function wrapEmailTemplate($header, $content, $footer, $data) {
$tracking_pixel = '';
if (!empty($data['tracking_pixel_url'])) {
$tracking_pixel = '<img src="' . esc_url($data['tracking_pixel_url']) . '" width="1" height="1" style="display:none;" alt="">';
}

$padding = 0;
if (isset($data['usepadding']) && is_numeric($data['usepadding'])) {
$padding_value = intval($data['usepadding']);
if ($padding_value <= 0) {
$padding = 0;
} elseif ($padding_value > 50) {
$padding = 50;
} else {
$padding = $padding_value;
}
}

$left_right_padding = $padding . 'px';
$companyname = isset($data['companyname']) ? $data['companyname'] : 'Newsletter';

$use_global_header = isset($data['keep_global_header']) ? (bool) $data['keep_global_header'] : get_option('ccspmailer_keep_global_header', true);
$use_global_footer = isset($data['keep_global_footer']) ? (bool) $data['keep_global_footer'] : get_option('ccspmailer_keep_global_footer', true);

$final_header = $use_global_header ? $header : '';
$final_footer = $use_global_footer ? $footer : '';

return '<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no,address=no,email=no,date=no,url=no">
<title>' . htmlspecialchars($companyname) . '</title>

</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Oxygen, Ubuntu, Cantarell, \'Helvetica Neue\', Arial, sans-serif; background-color: #f0f2f5; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%;">
' . $tracking_pixel . '

<!-- Preheader text (hidden but shows in email preview) -->
<div style="display: none; font-size: 1px; color: #f0f2f5; line-height: 1px; max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden; mso-hide: all; font-family: sans-serif;">
' . htmlspecialchars($companyname) . '
</div>

<!-- Main Outer Container -->
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f0f2f5; margin: 0; padding: 0;" class="outlook-group-fix">
<tr>
<td align="center" style="padding: 30px 0;" class="email-outer-container">

<!-- Email Container -->
<!--[if mso]>
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" align="center">
<tr>
<td>
<![endif]-->

<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="background-color: #ffffff; border-radius: 12px; max-width: 600px; width: 100%; box-shadow: 0 8px 32px rgba(0,0,0,0.1); margin: 0 auto;" class="email-container">

<!-- Header Section -->
' . $final_header . '

<!-- Main Content Section -->
<tr>
<td style="padding: 0 !important; background-color: #ffffff;" class="mobile-padding">
<!-- Content Wrapper for Perfect Containment -->
<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="width: 100%; max-width: 100%;">
<tr>
<td style="padding: 0; width: 100%;">
' . $content . '
</td>
</tr>
</table>
</td>
</tr>

<!-- Footer Section -->
' . $final_footer . '

</table>

<!--[if mso]>
</td>
</tr>
</table>
<![endif]-->

</td>
</tr>
</table>

</body>
</html>';
}

private function generate_unsubscribe_link($subscriber) {
$unique_id = $subscriber->unique_id;

global $wpdb;
$table_name = $wpdb->prefix . 'ccspmailer_subscribers';
$token = $wpdb->get_var($wpdb->prepare("SELECT unsubscribe_token FROM $table_name WHERE unique_id = %s", $unique_id));

return add_query_arg(array(
'action' => 'ccspmailer_unsubscribe',
'uid' => $unique_id,
'token' => $token,
'utm_source' => 'email',
'utm_medium' => 'unsubscribe',
'utm_campaign' => 'mailer'
), home_url('/'));
}

private function generate_manage_preferences_link($subscriber) {
$unique_id = $subscriber->unique_id;

global $wpdb;
$table_name = $wpdb->prefix . 'ccspmailer_subscribers';
$token = $wpdb->get_var($wpdb->prepare("SELECT manage_preferences_token FROM $table_name WHERE unique_id = %s", $unique_id));

return add_query_arg(array(
'action' => 'ccspmailer_manage_preferences',
'uid' => $unique_id,
'token' => $token,
'utm_source' => 'email',
'utm_medium' => 'preferences',
'utm_campaign' => 'mailer'
), home_url('/'));
}

public function processHtmlContent($html, $subscriber, $campaign, $campaign_settings, $social_links) {

$override = array();
if (!empty($campaign_settings['email_title'])) {
$override['title'] = $campaign_settings['email_title'];
}
if (!empty($campaign_settings['email_subtitle'])) {
$override['subtitle'] = $campaign_settings['email_subtitle'];
}
$template_data = $this->prepareTemplateData($override, $subscriber, $campaign, $campaign_settings, $social_links);

$processed_html = $this->replaceTemplateVariables($html, $template_data);

$use_global_header = isset($campaign_settings['keep_global_header']) ? (bool) $campaign_settings['keep_global_header'] : get_option('ccspmailer_keep_global_header', false);
$use_global_footer = isset($campaign_settings['keep_global_footer']) ? (bool) $campaign_settings['keep_global_footer'] : get_option('ccspmailer_keep_global_footer', false);

$header = '';
$footer = '';

if ($use_global_header) {
$header = $this->generateHeader($template_data['companyname'], $template_data['title'] ?? '', $template_data['subtitle'] ?? '');
}

if ($use_global_footer) {
$footer = $this->generateFooter(
$template_data['companyname'],
$template_data['company_address'],
$template_data['social_links'],
$template_data['unsubscribe_url'],
$template_data['preferences_url'],
$template_data['privacy_policy_url'] ?? '',
$template_data['contact_url'] ?? ''
);
}

ccsp_log('Header before wrapping : ' . substr($header, 0, 500));
ccsp_log('Footer before wrapping : ' . substr($footer, 0, 500));

return $this->wrapEmailTemplate($header, $processed_html, $footer, $template_data);
}

private function replaceTemplateVariables($html, $data) {

return preg_replace_callback('/{{\s*([a-zA-Z0-9_]+)\s*}}/', function($matches) use ($data) {
$key = $matches[1];
return isset($data[$key]) ? htmlspecialchars($data[$key]) : '';
}, $html);
}

}

function ccspmailer_get_social_links() {
$links = array();

$locations = get_nav_menu_locations();
if (isset($locations['social-menu'])) {
$menu = wp_get_nav_menu_object($locations['social-menu']);
if ($menu) {
$menu_items = wp_get_nav_menu_items($menu->term_id);

if ($menu_items) {
foreach ($menu_items as $item) {
$platform = ccspmailer_detect_social_platform($item->url);
if ($platform) {
$links[$platform] = $item->url;
}
}
}
}
}

if (empty($links)) {
$links = [
'facebook' => get_option('ccspmailer_facebook_url', ''),
'twitter' => get_option('ccspmailer_twitter_url', ''),
'linkedin' => get_option('ccspmailer_linkedin_url', ''),
'instagram' => get_option('ccspmailer_instagram_url', ''),
'pinterest' => get_option('ccspmailer_pinterest_url', ''),
'youtube' => get_option('ccspmailer_youtube_url', ''),
];
}

return array_filter($links);
}

function ccspmailer_detect_social_platform($url) {
$platforms = [
'facebook.com' => 'facebook',
'twitter.com' => 'twitter',
'x.com' => 'twitter',
'linkedin.com' => 'linkedin',
'instagram.com' => 'instagram',
'pinterest.com' => 'pinterest',
'youtube.com' => 'youtube',
'tiktok.com' => 'tiktok',
'whatsapp.com' => 'whatsapp',
'telegram.org' => 'telegram',
'snapchat.com' => 'snapchat',
'reddit.com' => 'reddit',
'tumblr.com' => 'tumblr',
'flickr.com' => 'flickr',
'medium.com' => 'medium',
'github.com' => 'github',
'dribbble.com' => 'dribbble',
'behance.net' => 'behance',
'vimeo.com' => 'vimeo',
'soundcloud.com' => 'soundcloud',
'twitch.tv' => 'twitch',
'discord.com' => 'discord',
'slack.com' => 'slack',
'clubhouse.com' => 'clubhouse',
'rss' => 'rss'

];

foreach ($platforms as $domain => $platform) {
if (strpos($url, $domain) !== false) {
return $platform;
}
}

return null;
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter