<?php

if (!defined('ABSPATH')) {
exit;
}
class CCSP_Mailer_EmailSectionGenerator {

public function generateStartingSection($section_data, $data) {
$first_name = isset($data['first_name']) ? $data['first_name'] : 'Friend';
$greeting_word = isset($section_data['greeting_word']) ? $section_data['greeting_word'] : 'Hello';
$message_title = isset($section_data['message_title']) ? $section_data['message_title'] : 'Welcome to Our Community!';
$message_description = isset($section_data['message_description']) ? $section_data['message_description'] : 'We’re thrilled to have you here. Explore, connect, and enjoy everything we’ve built for you.';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#e6f2ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#003366';

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';color:' . esc_attr($text_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;text-align:center;">
<h1 style="margin:0;font-size:32px;font-weight:bold;color:' . esc_attr($text_color) . ';line-height:1.3;">
' . esc_html($greeting_word) . ', ' . esc_html($first_name) . '! 👋
</h1>
<h2 style="margin:15px 0 10px 0;font-size:22px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($message_title) . '
</h2>
<p style="margin:0 auto;max-width:500px;font-size:16px;line-height:1.6;color:' . esc_attr($text_color) . ';">
' . esc_html($message_description) . '
</p>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h1 { font-size:26px !important; }
table td h2 { font-size:18px !important; }
table td p { font-size:14px !important; }
}
</style>';

return $html;
}

public function generatelastlySection($section_data, $data) {
$company_name = isset($data['company_name']) ? $data['company_name'] : 'Our Company';
$title = isset($section_data['title']) ? $section_data['title'] : 'Stay Connected';
$subtitle = isset($section_data['subtitle']) ? $section_data['subtitle'] : 'Keep in touch with us for the latest updates and insights.';
$closing_text = isset($section_data['closing_text']) ? $section_data['closing_text'] : 'The ' . $company_name . ' Team';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f3e6ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#3d0066';

$social_html = '';
if (!empty($social_links)) {
$social_html .= '<div style="margin-top:15px;">';
foreach ($social_links as $platform => $link) {
$social_html .= '<a href="' . esc_url($link) . '" style="margin:0 8px;color:' . esc_attr($text_color) . ';text-decoration:none;font-size:16px;">' . ucfirst($platform) . '</a>';
}
$social_html .= '</div>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';color:' . esc_attr($text_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;text-align:center;">
<h2 style="margin:0;font-size:26px;font-weight:bold;color:' . esc_attr($text_color) . ';">' . esc_html($title) . '</h2>
<p style="margin:10px 0 20px 0;font-size:16px;line-height:1.6;color:' . esc_attr($text_color) . ';">' . esc_html($subtitle) . '</p>
' . $social_html . '
<p style="margin-top:25px;font-size:15px;font-weight:600;color:' . esc_attr($text_color) . ';">' . esc_html($closing_text) . '</p>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:22px !important; }
table td p { font-size:14px !important; }
table td a { font-size:14px !important; }
}
</style>';

return $html;
}

public function generateWelcomeSection($section_data, $data) {
$welcome_title = isset($section_data['welcome_title']) ? $section_data['welcome_title'] : 'Welcome to Our Community!';
$welcome_message = isset($section_data['welcome_message']) ? $section_data['welcome_message'] : 'We\'re thrilled to have you join us on this exciting journey.';
$user_name = isset($section_data['user_name']) ? $section_data['user_name'] : 'Valued Member';
$welcome_steps = isset($section_data['welcome_steps']) ? $section_data['welcome_steps'] : [];
$cta_text = isset($section_data['cta_text']) ? $section_data['cta_text'] : 'Get Started';
$cta_link = isset($section_data['cta_link']) ? $section_data['cta_link'] : '#';
$welcome_image = isset($section_data['welcome_image']) ? $section_data['welcome_image'] : '';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f0f8ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#4a90e2';

$steps_html = '';
foreach ($welcome_steps as $index => $step) {
$step_title = isset($step['title']) ? $step['title'] : 'Step ' . ($index + 1);
$step_description = isset($step['description']) ? $step['description'] : 'Step description';
$step_icon = isset($step['icon']) ? $step['icon'] : '✨';

$steps_html .= '
<tr>
<td style="padding:15px 0;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
<tr>
<td style="padding:20px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:60px;vertical-align:top;padding-right:15px;">
<table width="50" height="50" border="0" cellspacing="0" cellpadding="0" style="background:' . esc_attr($accent_color) . ';border-radius:50%;text-align:center;">
<tr>
<td align="center" valign="middle" style="color:#ffffff;font-size:20px;font-weight:bold;">
' . ($index + 1) . '
</td>
</tr>
</table>
</td>
<td style="vertical-align:top;">
<h3 style="margin:0 0 8px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($step_icon) . ' ' . esc_html($step_title) . '
</h3>
<p style="margin:0;font-size:14px;color:#6c757d;line-height:1.6;">
' . esc_html($step_description) . '
</p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>';

}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background:linear-gradient(135deg, ' . esc_attr($bg_color) . ' 0%, #e3f2fd 100%);font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="font-size:64px;margin-bottom:20px;">🎉</div>
<h1 style="margin:0 0 15px 0;font-size:32px;font-weight:bold;color:' . esc_attr($text_color) . ';text-shadow:0 2px 4px rgba(0,0,0,0.1);">
' . esc_html($welcome_title) . '
</h1>
<p style="margin:0 0 10px 0;font-size:18px;color:' . esc_attr($accent_color) . ';font-weight:600;">
Hello ' . esc_html($user_name) . '! 👋
</p>
<p style="margin:0 0 30px 0;font-size:16px;color:#6c757d;line-height:1.6;">
' . esc_html($welcome_message) . '
</p>

' . ($welcome_image ? '
<div style="margin:20px 0;">
<img src="' . esc_url($welcome_image) . '" alt="Welcome" style="max-width:100%;height:auto;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,0.2);">
</div>' : '') . '
</td></tr>

' . ($steps_html ? '
<tr><td style="padding-bottom:20px;">
<h2 style="text-align:center;margin:0 0 25px 0;font-size:24px;font-weight:600;color:' . esc_attr($text_color) . ';">
🚀 Let\'s Get You Started
</h2>
<table width="100%" cellpadding="0" cellspacing="0">
' . $steps_html . '
</table>
</td></tr>' : '') . '

<tr><td style="text-align:center;padding-top:20px;">
<a href="' . esc_url($cta_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:16px 32px;text-decoration:none;border-radius:8px;font-weight:bold;font-size:18px;box-shadow:0 4px 15px rgba(74,144,226,0.3);transition:transform 0.2s;">
' . esc_html($cta_text) . ' →
</a>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h1 { font-size:28px !important; }
table td h2 { font-size:22px !important; }
table td h3 { font-size:16px !important; }
table td p { font-size:14px !important; }
table td a { padding:14px 28px !important; font-size:16px !important; }
}
</style>';

return $html;
}

public function generateEndSection($section_data, $data) {
$closing_message = isset($section_data['closing_message']) ? $section_data['closing_message'] : 'Thank you for being part of our community!';
$signature_name = isset($section_data['signature_name']) ? $section_data['signature_name'] : 'The Team';
$signature_title = isset($section_data['signature_title']) ? $section_data['signature_title'] : 'Your Friends';
$signature_image = isset($section_data['signature_image']) ? $section_data['signature_image'] : '';
$social_links = isset($section_data['social_links']) ? $section_data['social_links'] : [];
$contact_info = isset($section_data['contact_info']) ? $section_data['contact_info'] : '';
$unsubscribe_link = isset($section_data['unsubscribe_link']) ? $section_data['unsubscribe_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f8f9fa';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#6c757d';

$social_html = '';
foreach ($social_links as $social) {
$platform = isset($social['platform']) ? $social['platform'] : 'Social';
$link = isset($social['link']) ? $social['link'] : '#';
$icon = isset($social['icon']) ? $social['icon'] : '🔗';

$social_html .= '
<td style="padding:0 8px;">
<a href="' . esc_url($link) . '" style="display:inline-block;width:40px;height:40px;background:' . esc_attr($accent_color) . ';border-radius:50%;text-align:center;line-height:40px;color:white;text-decoration:none;font-size:18px;">
' . esc_html($icon) . '
</a>
</td>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:40px 30px;text-align:center;">
<div style="margin-bottom:25px;">
<div style="font-size:48px;margin-bottom:15px;">💙</div>
<p style="margin:0 0 25px 0;font-size:18px;color:' . esc_attr($text_color) . ';line-height:1.6;font-style:italic;">
' . esc_html($closing_message) . '
</p>
</div>

<div style="border-top:1px solid #e9ecef;padding-top:25px;margin-bottom:25px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:80px;vertical-align:top;padding-right:20px;text-align:center;">
' . ($signature_image ?
'<img src="' . esc_url($signature_image) . '" alt="' . esc_attr($signature_name) . '" style="width:60px;height:60px;border-radius:50%;object-fit:cover;">' :
'<div style="width:60px;height:60px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:24px;margin:0 auto;">✨</div>'
) . '
</td>
<td style="vertical-align:top;text-align:left;">
<p style="margin:0 0 5px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($signature_name) . '
</p>
<p style="margin:0;font-size:14px;color:#6c757d;">
' . esc_html($signature_title) . '
</p>
</td>
</tr>
</table>
</div>

' . ($social_html ? '
<div style="margin:25px 0;">
<p style="margin:0 0 15px 0;font-size:14px;color:#6c757d;">
Follow us on social media:
</p>
<table cellpadding="0" cellspacing="0" style="margin:0 auto;">
<tr>' . $social_html . '</tr>
</table>
</div>' : '') . '

' . ($contact_info ? '
<div style="margin:20px 0;padding:15px;background:#f8f9fa;border-radius:8px;">
<p style="margin:0;font-size:12px;color:#6c757d;line-height:1.5;">
' . esc_html($contact_info) . '
</p>
</div>' : '') . '

<div style="margin-top:25px;padding-top:20px;border-top:1px solid #e9ecef;">
<p style="margin:0;font-size:11px;color:#adb5bd;">
Don\'t want to receive these emails?
<a href="' . esc_url($unsubscribe_link) . '" style="color:' . esc_attr($accent_color) . ';text-decoration:none;">
Unsubscribe here
</a>
</p>
</div>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td p { font-size:14px !important; }
table td div { font-size:36px !important; }
table tr td { width:100% !important; text-align:center !important; padding-bottom:15px !important; }
}
</style>';

return $html;
}

public function generateBlogSection($section_data, $data) {
$section_title = isset($section_data['section_title']) ? $section_data['section_title'] : 'Latest from Our Blog';
$section_subtitle = isset($section_data['section_subtitle']) ? $section_data['section_subtitle'] : 'Insights, tips, and stories from our team';
$blog_links = isset($section_data['blog_links']) ? $section_data['blog_links'] : [];
$view_all_link = isset($section_data['view_all_link']) ? $section_data['view_all_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#ffffff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#e74c3c';

$blog_posts = $this->fetchBlogPostsFromDatabase($blog_links);

$blog_html = '';
$post_count = 0;
$total_posts = count($blog_posts);

while ($post_count < $total_posts) {

if ($post_count < $total_posts) {
$blog_html .= '<tr>';

for ($i = 0; $i < 3 && $post_count < $total_posts; $i++) {
$post = $blog_posts[$post_count];

$truncated_title = strlen($post['title']) > 45 ? substr($post['title'], 0, 45) . '...' : $post['title'];
$truncated_excerpt = strlen($post['excerpt']) > 85 ? substr($post['excerpt'], 0, 85) . '...' : $post['excerpt'];

$blog_html .= '
<td style="width:33.33%;vertical-align:top;padding:8px;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 6px 20px rgba(0,0,0,0.08);border:1px solid #f1f3f4;height:380px;">
<tr>
<td style="padding:0;height:160px;">
' . ($post['featured_image'] ? '
<a href="' . esc_url($post['permalink']) . '" style="display:block;text-decoration:none;">
<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
<tr>
<td align="center" valign="middle" style="background:#f9f9f9;">
<img src="' . esc_url($post['featured_image']) . '" alt="' . esc_attr($post['title']) . '" width="100%" style="display:block;border:0;outline:none;text-decoration:none;height:auto;max-height:160px;">
</td>
</tr>
</table>
</a>' : '
<table width="100%" cellpadding="0" cellspacing="0" style="height:160px;background:linear-gradient(135deg, ' . esc_attr($accent_color) . ' 0%, #ff6b9d 100%);border-radius:12px;">
<tr>
<td align="center" valign="middle">
<div style="color:white;font-size:32px;opacity:0.8;">📝</div>
</td>
</tr>
</table>') . '
<table cellpadding="0" cellspacing="0" style="position:relative;margin-top:-148px;margin-left:12px;">
<tr>
<td>
<span style="background:' . esc_attr($accent_color) . ';color:white;padding:4px 10px;border-radius:12px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;box-shadow:0 2px 8px rgba(0,0,0,0.2);display:inline-block;">
' . esc_html($post['category']) . '
</span>
</td>
</tr>
</table>
</td>
</tr>
<tr>
<td style="padding:18px;height:220px;vertical-align:top;">
<table width="100%" cellpadding="0" cellspacing="0" style="height:100%;border-collapse:collapse;">
<tr>
<td valign="top" style="font-family:Arial,sans-serif;">
<h3 style="margin:0 0 10px 0;font-size:15px;font-weight:700;color:' . esc_attr($text_color) . ';line-height:1.3;height:40px;overflow:hidden;">
<a href="' . esc_url($post['permalink']) . '" style="color:' . esc_attr($text_color) . ';text-decoration:none;">
' . esc_html($truncated_title) . '
</a>
</h3>
<p style="margin:0 0 15px 0;font-size:12px;color:#6c757d;line-height:1.5;height:54px;overflow:hidden;">
' . esc_html($truncated_excerpt) . '
</p>
</td>
</tr>
<tr>
<td valign="bottom" style="border-top:1px solid #f1f3f4;padding-top:12px;">
<table width="100%" cellpadding="0" cellspacing="0" style="font-size:10px;color:#adb5bd;">
<tr>
<td align="right" style="font-family:Arial,sans-serif;">
📅 ' . esc_html($post['date']) . ' &nbsp; ⏱️ ' . esc_html($post['read_time']) . '
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>';

$post_count++;
}

while ($i < 3) {
$blog_html .= '<td style="width:33.33%;"></td>';
$i++;
}

$blog_html .= '</tr>';
}

if ($post_count < $total_posts) {
$post = $blog_posts[$post_count];

$tags_html = '';
foreach (array_slice($post['tags'], 0, 3) as $tag) {
$tags_html .= '<span style="background:#f8f9fa;color:#6c757d;padding:3px 8px;border-radius:8px;font-size:9px;font-weight:600;margin-right:6px;text-transform:uppercase;">' . esc_html($tag) . '</span>';
}

$blog_html .= '
<tr>
<td colspan="3" style="padding:15px 8px;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:16px;border:1px solid #f1f3f4;box-shadow:0 8px 32px rgba(0,0,0,0.12);">

<!-- Row 1: Featured image + Title -->
<tr>
' . ($post['featured_image'] ? '
<td style="width:280px;vertical-align:middle;padding:0;">
<a href="' . esc_url($post['permalink']) . '" style="text-decoration:none;display:block;">
<img src="' . esc_url($post['featured_image']) . '" alt="' . esc_attr($post['title']) . '" width="280" height="200" style="display:block;border:0;outline:none;text-decoration:none;height:auto;max-height:200px;border-top-left-radius:16px;border-bottom-left-radius:0;">
</a>
</td>' : '') . '
<td style="vertical-align:middle;padding:20px 24px;">
' . (!$post['featured_image'] ? '
<div style="margin-bottom:10px;">
<span style="background:' . esc_attr($accent_color) . ';color:white;padding:6px 14px;border-radius:16px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;display:inline-block;">
✨ ' . esc_html($post['category']) . '
</span>
</div>' : '
<div style="margin-bottom:10px;">
<span style="background:' . esc_attr($accent_color) . ';color:white;padding:6px 14px;border-radius:16px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;display:inline-block;">
✨ ' . esc_html($post['category']) . '
</span>
</div>') . '
<h3 style="margin:0;font-size:22px;font-weight:700;color:' . esc_attr($text_color) . ';line-height:1.3;">
<a href="' . esc_url($post['permalink']) . '" style="color:' . esc_attr($text_color) . ';text-decoration:none;">
' . esc_html($post['title']) . '
</a>
</h3>
</td>
</tr>

<!-- Row 2: Excerpt + Tags + Meta + Button -->
<tr>
<td colspan="2" style="vertical-align:top;padding:20px 30px;">
<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
<tr>
<td valign="top" style="font-family:Arial,sans-serif;">
<p style="margin:0 0 16px 0;font-size:14px;color:#6c757d;line-height:1.6;">
' . esc_html($post['excerpt']) . '
</p>
' . ($tags_html ? '
<div style="margin:12px 0;">
' . $tags_html . '
</div>' : '') . '
</td>
</tr>
<tr>
<td valign="bottom" style="border-top:1px solid #f1f3f4;padding-top:16px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td valign="middle" align="left" style="font-family:Arial,sans-serif;">
<div style="font-size:12px;color:#6c757d;margin-bottom:4px;">
<span style="font-weight:600;color:' . esc_attr($text_color) . ';">👤 ' . esc_html($post['author']) . '</span>
</div>
<div style="font-size:11px;color:#adb5bd;">
📅 ' . esc_html($post['date']) . ' • ⏱️ ' . esc_html($post['read_time']) . '
</div>
</td>
<td valign="middle" align="right">
<a href="' . esc_url($post['permalink']) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:10px 20px;text-decoration:none;border-radius:8px;font-weight:600;font-size:12px;box-shadow:0 4px 12px rgba(231,76,60,0.3);">
Read More →
</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>

</table>
</td>
</tr>';

$post_count++;
}
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background:linear-gradient(135deg, ' . esc_attr($bg_color) . ' 0%, #f8f9fa 100%);font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Oxygen,Ubuntu,Cantarell,sans-serif;">
<tr><td style="padding:50px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:650px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:40px;">
<div style="display:inline-block;background:linear-gradient(135deg, ' . esc_attr($accent_color) . ' 0%, #ff6b9d 100%);color:white;padding:10px 20px;border-radius:25px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:20px;box-shadow:0 6px 20px rgba(231,76,60,0.3);">
📝 Latest Articles
</div>
<h2 style="margin:0 0 12px 0;font-size:32px;font-weight:800;color:' . esc_attr($text_color) . ';letter-spacing:-0.5px;">
' . esc_html($section_title) . '
</h2>
<p style="margin:0;font-size:16px;color:#6c757d;font-weight:400;line-height:1.5;">
' . esc_html($section_subtitle) . '
</p>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="border-spacing:0;">
' . $blog_html . '
</table>
</td></tr>

<tr><td style="text-align:center;padding-top:35px;">
<a href="' . esc_url($view_all_link) . '" style="display:inline-block;background:linear-gradient(135deg, ' . esc_attr($accent_color) . ' 0%, #ff6b9d 100%);color:white;padding:16px 32px;text-decoration:none;border-radius:12px;font-weight:700;font-size:15px;box-shadow:0 8px 25px rgba(231,76,60,0.4);transition:all 0.3s ease;text-transform:uppercase;letter-spacing:0.5px;">
View All Posts →
</a>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:650px) {
table td h2 { font-size:26px !important; }
table td h3 { font-size:18px !important; }
table td p { font-size:13px !important; }
table tr td { width:100% !important; display:block !important; margin-bottom:20px !important; }
table tr td img { width:100% !important; height:200px !important; }
table td[colspan="3"] table tr td { display:table-cell !important; width:auto !important; }
table td[colspan="3"] table tr td:first-child { width:100% !important; display:block !important; }
table td[colspan="3"] table tr td:last-child { width:100% !important; display:block !important; padding-top:0 !important; }
}

@media only screen and (max-width:480px) {
table td { padding:30px 15px !important; }
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table tr td { margin-bottom:15px !important; }
}
</style>';

return $html;
}

private function fetchBlogPostsFromDatabase($blog_links) {
global $wpdb;

$blog_posts = [];

foreach ($blog_links as $link) {

$post_id = $this->extractPostIdFromUrl($link);

if (!$post_id) {
continue;
}

$post = get_post($post_id);

if (!$post || $post->post_status !== 'publish') {
continue;
}

$author_id = $post->post_author;
$author_data = get_userdata($author_id);

$featured_image_id = get_post_thumbnail_id($post_id);
$featured_image = $featured_image_id ? wp_get_attachment_image_url($featured_image_id, 'large') : '';

$categories = get_the_category($post_id);
$primary_category = !empty($categories) ? $categories[0]->name : 'Uncategorized';

$tags = get_the_tags($post_id);
$tag_names = [];
if ($tags) {
foreach ($tags as $tag) {
$tag_names[] = $tag->name;
}
}

$word_count = str_word_count( wp_strip_all_tags( $post->post_content ) );
$read_time = max(1, ceil($word_count / 200)) . ' min read';

$excerpt = $post->post_excerpt;
if (empty($excerpt)) {
$excerpt = wp_trim_words( wp_strip_all_tags( $post->post_content ), 30, '...' );
}

$formatted_date = gmdate('M j, Y', strtotime($post->post_date));

$blog_posts[] = [
'title' => $post->post_title,
'excerpt' => $excerpt,
'author' => $author_data ? $author_data->display_name : 'Unknown Author',
'date' => $formatted_date,
'featured_image' => $featured_image,
'permalink' => get_permalink($post_id),
'category' => $primary_category,
'read_time' => $read_time,
'tags' => $tag_names,
'post_id' => $post_id,
'word_count' => $word_count
];
}

return $blog_posts;
}

private function extractPostIdFromUrl($url) {

if (preg_match('/[?&]p=(\d+)/', $url, $matches)) {
return intval($matches[1]);
}

$post_id = url_to_postid($url);
if ($post_id) {
return $post_id;
}

$parsed_url = wp_parse_url($url);
if (isset($parsed_url['path'])) {
$path = trim($parsed_url['path'], '/');
$path_parts = explode('/', $path);

$slug = end($path_parts);

if ($slug) {
$post = get_page_by_path($slug, OBJECT, 'post');
if ($post) {
return $post->ID;
}
}
}

if (isset($parsed_url['path'])) {
global $wpdb;

$path = trim($parsed_url['path'], '/');
$slug = basename($path);

$post_id = $wpdb->get_var($wpdb->prepare(
"SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_status = 'publish' AND post_type = 'post'",
$slug
));

if ($post_id) {
return intval($post_id);
}
}

return false;
}

public function generateParagraphSection($section_data, $data) {
$paragraph_title = isset($section_data['paragraph_title']) ? $section_data['paragraph_title'] : '';
$paragraph_content = isset($section_data['paragraph_content']) ? $section_data['paragraph_content'] : 'Your paragraph content goes here.';
$text_align = isset($section_data['text_align']) ? $section_data['text_align'] : 'left';
$font_size = isset($section_data['font_size']) ? $section_data['font_size'] : '16px';
$line_height = isset($section_data['line_height']) ? $section_data['line_height'] : '1.6';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#ffffff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#6c757d';

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:30px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td>
<div style="background:white;border-radius:8px;padding:30px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
' . ($paragraph_title ? '
<h2 style="margin:0 0 20px 0;font-size:24px;font-weight:600;color:' . esc_attr($text_color) . ';text-align:' . esc_attr($text_align) . ';">
' . esc_html($paragraph_title) . '
</h2>' : '') . '
<div style="font-size:' . esc_attr($font_size) . ';color:' . esc_attr($text_color) . ';line-height:' . esc_attr($line_height) . ';text-align:' . esc_attr($text_align) . ';">
' . nl2br(esc_html($paragraph_content)) . '
</div>
</div>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:20px !important; }
table td div { font-size:14px !important; }
}
</style>';

return $html;
}

public function generateNewSoftwareSection($section_data, $data) {
$software_name = isset($section_data['software_name']) ? $section_data['software_name'] : 'New Software Release';
$software_description = isset($section_data['software_description']) ? $section_data['software_description'] : 'Introducing our latest software solution.';
$version = isset($section_data['version']) ? $section_data['version'] : 'v1.0';
$release_date = isset($section_data['release_date']) ? $section_data['release_date'] : 'Available Now';
$key_features = isset($section_data['key_features']) ? $section_data['key_features'] : [];
$software_image = isset($section_data['software_image']) ? $section_data['software_image'] : '';
$download_link = isset($section_data['download_link']) ? $section_data['download_link'] : '#';
$learn_more_link = isset($section_data['learn_more_link']) ? $section_data['learn_more_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f0f8ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#007bff';

$features_html = '';
foreach ($key_features as $feature) {
$features_html .= '
<tr>
<td style="padding:8px 0;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:25px;vertical-align:top;padding-right:10px;">
<table width="16" height="16" border="0" cellspacing="0" cellpadding="0" style="background:' . esc_attr($accent_color) . ';border-radius:50%;text-align:center;">
<tr>
<td align="center" valign="middle" style="color:#ffffff;font-size:10px;line-height:1;">✓</td>
</tr>
</table>
</td>
<td style="vertical-align:top;">
<p style="margin:0;font-size:14px;color:' . esc_attr($text_color) . ';line-height:1.5;">
' . esc_html($feature) . '
</p>
</td>
</tr>
</table>
</td>
</tr>';

}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
🚀 New Release
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($software_name) . '
</h2>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:30px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
' . ($software_image ? '
<td style="width:150px;vertical-align:top;padding-right:20px;text-align:center;">
<img src="' . esc_url($software_image) . '" alt="' . esc_attr($software_name) . '" style="width:120px;height:120px;border-radius:12px;object-fit:cover;box-shadow:0 4px 12px rgba(0,0,0,0.2);">
<div style="margin-top:10px;">
<span style="background:' . esc_attr($accent_color) . ';color:white;padding:4px 8px;border-radius:12px;font-size:11px;font-weight:600;">
' . esc_html($version) . '
</span>
</div>
</td>' : '') . '
<td style="vertical-align:top;">
<div style="margin-bottom:15px;">
<span style="background:#28a745;color:white;padding:4px 8px;border-radius:12px;font-size:11px;font-weight:600;text-transform:uppercase;">
' . esc_html($release_date) . '
</span>
</div>
<h3 style="margin:0 0 15px 0;font-size:22px;font-weight:600;color:' . esc_attr($text_color) . ';line-height:1.3;">
' . esc_html($software_name) . '
</h3>
<p style="margin:0 0 20px 0;font-size:15px;color:#6c757d;line-height:1.6;">
' . esc_html($software_description) . '
</p>

' . ($features_html ? '
<div style="margin:15px 0;">
<h4 style="margin:0 0 10px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">
Key Features:
</h4>
<table width="100%" cellpadding="0" cellspacing="0">
' . $features_html . '
</table>
</div>' : '') . '

<div style="margin-top:20px;">
<a href="' . esc_url($download_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;margin-right:10px;">
📥 Download Now
</a>
<a href="' . esc_url($learn_more_link) . '" style="display:inline-block;background:transparent;color:' . esc_attr($accent_color) . ';padding:12px 24px;text-decoration:none;border:2px solid ' . esc_attr($accent_color) . ';border-radius:6px;font-weight:600;font-size:14px;">
Learn More
</a>
</div>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:20px !important; }
table td h4 { font-size:14px !important; }
table td p { font-size:13px !important; }
table tr td { width:100% !important; text-align:center !important; padding-bottom:20px !important; }
table td a { display:block !important; margin:5px 0 !important; }
}
</style>';

return $html;
}

public function generateVoteFeatureSection($section_data, $data) {
$vote_title = isset($section_data['vote_title']) ? $section_data['vote_title'] : 'Help Us Decide: What Feature Should We Build Next?';
$vote_description = isset($section_data['vote_description']) ? $section_data['vote_description'] : 'Your voice matters! Vote for the feature you\'d like to see next.';
$vote_options = isset($section_data['vote_options']) ? $section_data['vote_options'] : [];
$vote_deadline = isset($section_data['vote_deadline']) ? $section_data['vote_deadline'] : '';
$vote_link = isset($section_data['vote_link']) ? $section_data['vote_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#fff8f0';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#ff6b35';

$options_html = '';
foreach ($vote_options as $index => $option) {
$option_title = isset($option['title']) ? $option['title'] : 'Feature Option';
$option_description = isset($option['description']) ? $option['description'] : 'Feature description';
$current_votes = isset($option['current_votes']) ? $option['current_votes'] : 0;
$vote_percentage = isset($option['vote_percentage']) ? $option['vote_percentage'] : 0;

$options_html .= '
<tr>
<td style="padding:12px 0;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid ' . esc_attr($accent_color) . ';">
<tr>
<td style="padding:20px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:60px;vertical-align:top;padding-right:15px;">
<table width="50" height="50" border="0" cellspacing="0" cellpadding="0" style="background:' . esc_attr($accent_color) . ';border-radius:50%;text-align:center;">
<tr>
<td align="center" valign="middle" style="color:#ffffff;font-size:18px;font-weight:bold;line-height:1;">
' . chr(65 + $index) . '
</td>
</tr>
</table>
</td>
<td style="vertical-align:top;">
<h3 style="margin:0 0 8px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($option_title) . '
</h3>
<p style="margin:0 0 12px 0;font-size:14px;color:#6c757d;line-height:1.5;">
' . esc_html($option_description) . '
</p>
<div style="background:#f8f9fa;border-radius:10px;padding:8px;margin-bottom:8px;">
<div style="background:' . esc_attr($accent_color) . ';height:6px;border-radius:3px;width:' . esc_attr($vote_percentage) . '%;"></div>
</div>
<div style="font-size:12px;color:#6c757d;">
🗳️ ' . esc_html($current_votes) . ' votes (' . esc_html($vote_percentage) . '%)
</div>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>';

}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
🗳️ Community Vote
</div>
<h2 style="margin:0 0 15px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($vote_title) . '
</h2>
<p style="margin:0 0 20px 0;font-size:16px;color:#6c757d;line-height:1.6;">
' . esc_html($vote_description) . '
</p>
' . ($vote_deadline ? '
<div style="background:white;border-radius:8px;padding:12px;display:inline-block;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
<span style="font-size:14px;color:' . esc_attr($accent_color) . ';font-weight:600;">
⏰ Voting ends: ' . esc_html($vote_deadline) . '
</span>
</div>' : '') . '
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0">
' . $options_html . '
</table>
</td></tr>

<tr><td style="text-align:center;padding-top:25px;">
<a href="' . esc_url($vote_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:16px 32px;text-decoration:none;border-radius:8px;font-weight:bold;font-size:18px;box-shadow:0 4px 15px rgba(255,107,53,0.3);">
Cast Your Vote →
</a>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table td p { font-size:13px !important; }
table td a { padding:14px 28px !important; font-size:16px !important; }
}
</style>';

return $html;
}

public function generatePollSurveySection($section_data, $data) {
$poll_title = isset($section_data['poll_title']) ? $section_data['poll_title'] : 'Quick Survey: Help Us Improve';
$poll_description = isset($section_data['poll_description']) ? $section_data['poll_description'] : 'Your feedback helps us build better products for you.';
$poll_questions = isset($section_data['poll_questions']) ? $section_data['poll_questions'] : [];
$survey_link = isset($section_data['survey_link']) ? $section_data['survey_link'] : '#';
$estimated_time = isset($section_data['estimated_time']) ? $section_data['estimated_time'] : '2 minutes';
$incentive = isset($section_data['incentive']) ? $section_data['incentive'] : '';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f8f0ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#8b5cf6';

$questions_html = '';
foreach ($poll_questions as $index => $question) {
$question_text = isset($question['question']) ? $question['question'] : 'Survey question';
$question_type = isset($question['type']) ? $question['type'] : 'multiple_choice';

$type_icon = '📝';
if ($question_type === 'rating') $type_icon = '⭐';
if ($question_type === 'yes_no') $type_icon = '✅';
if ($question_type === 'scale') $type_icon = '📊';

$questions_html .= '
<tr>
<td style="padding:10px 0;">
<div style="background:white;border-radius:8px;padding:15px;box-shadow:0 2px 8px rgba(0,0,0,0.1);border-left:3px solid ' . esc_attr($accent_color) . ';">
<div style="font-size:14px;color:' . esc_attr($text_color) . ';font-weight:500;">
' . $type_icon . ' ' . esc_html($question_text) . '
</div>
</div>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
📊 Survey
</div>
<h2 style="margin:0 0 15px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($poll_title) . '
</h2>
<p style="margin:0 0 20px 0;font-size:16px;color:#6c757d;line-height:1.6;">
' . esc_html($poll_description) . '
</p>
<div style="background:white;border-radius:8px;padding:15px;display:inline-block;box-shadow:0 2px 8px rgba(0,0,0,0.1);margin-bottom:20px;">
<span style="font-size:14px;color:' . esc_attr($accent_color) . ';font-weight:600;">
⏱️ Takes only ' . esc_html($estimated_time) . '
</span>
' . ($incentive ? '
<br><span style="font-size:12px;color:#28a745;font-weight:500;">
🎁 ' . esc_html($incentive) . '
</span>' : '') . '
</div>
</td></tr>

' . ($questions_html ? '
<tr><td style="padding-bottom:20px;">
<h3 style="text-align:center;margin:0 0 20px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
Preview Questions:
</h3>
<table width="100%" cellpadding="0" cellspacing="0">
' . $questions_html . '
</table>
</td></tr>' : '') . '

<tr><td style="text-align:center;padding-top:20px;">
<a href="' . esc_url($survey_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:16px 32px;text-decoration:none;border-radius:8px;font-weight:bold;font-size:18px;box-shadow:0 4px 15px rgba(139,92,246,0.3);">
Start Survey →
</a>
<p style="margin:15px 0 0 0;font-size:12px;color:#6c757d;">
Your responses are anonymous and secure
</p>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table td p { font-size:13px !important; }
table td a { padding:14px 28px !important; font-size:16px !important; }
}
</style>';

return $html;
}

public function generateMarketplaceHighlightsSection($section_data, $data) {
$section_title = isset($section_data['section_title']) ? $section_data['section_title'] : 'Marketplace Highlights';
$section_subtitle = isset($section_data['section_subtitle']) ? $section_data['section_subtitle'] : 'Discover trending products and services';
$featured_items = isset($section_data['featured_items']) ? $section_data['featured_items'] : [];
$marketplace_link = isset($section_data['marketplace_link']) ? $section_data['marketplace_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#fff5f8';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#e91e63';

$items_html = '';
foreach ($featured_items as $item) {
$item_name = isset($item['name']) ? $item['name'] : 'Product Name';
$item_description = isset($item['description']) ? $item['description'] : 'Product description';
$item_price = isset($item['price']) ? $item['price'] : '$0';
$item_rating = isset($item['rating']) ? $item['rating'] : '5.0';
$item_image = isset($item['image']) ? $item['image'] : '';
$item_link = isset($item['link']) ? $item['link'] : '#';
$seller_name = isset($item['seller']) ? $item['seller'] : 'Seller';
$badge = isset($item['badge']) ? $item['badge'] : '';

$items_html .= '
<tr>
<td style="padding:15px 0;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
<tr>
<td style="padding:20px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:100px;vertical-align:top;padding-right:15px;">
' . ($item_image ?
'<img src="' . esc_url($item_image) . '" alt="' . esc_attr($item_name) . '" style="width:80px;height:80px;border-radius:8px;object-fit:cover;">' :
'<div style="width:80px;height:80px;background:' . esc_attr($accent_color) . ';border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:24px;">🛍️</div>'
) . '
</td>
<td style="vertical-align:top;">
<div style="margin-bottom:8px;">
' . ($badge ? '
<span style="background:' . esc_attr($accent_color) . ';color:white;padding:3px 8px;border-radius:10px;font-size:10px;font-weight:600;text-transform:uppercase;">
' . esc_html($badge) . '
</span>' : '') . '
</div>
<h3 style="margin:0 0 8px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">
<a href="' . esc_url($item_link) . '" style="color:' . esc_attr($text_color) . ';text-decoration:none;">
' . esc_html($item_name) . '
</a>
</h3>
<p style="margin:0 0 10px 0;font-size:13px;color:#6c757d;line-height:1.4;">
' . esc_html($item_description) . '
</p>
<div style="display:flex;align-items:center;justify-content:space-between;margin-top:10px;">
<div>
<span style="font-size:18px;font-weight:bold;color:' . esc_attr($accent_color) . ';">
' . esc_html($item_price) . '
</span>
<div style="font-size:11px;color:#6c757d;margin-top:2px;">
by ' . esc_html($seller_name) . '
</div>
</div>
<div style="text-align:right;">
<div style="font-size:12px;color:#ffc107;">
⭐ ' . esc_html($item_rating) . '
</div>
</div>
</div>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
🛍️ Marketplace
</div>
<h2 style="margin:0 0 10px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($section_title) . '
</h2>
<p style="margin:0;font-size:16px;color:#6c757d;">
' . esc_html($section_subtitle) . '
</p>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0">
' . $items_html . '
</table>
</td></tr>

<tr><td style="text-align:center;padding-top:25px;">
<a href="' . esc_url($marketplace_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:14px 28px;text-decoration:none;border-radius:8px;font-weight:600;font-size:16px;">
Explore Marketplace →
</a>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:15px !important; }
table td p { font-size:12px !important; }
table td span { font-size:16px !important; }
}
</style>';

return $html;
}

public function generateYouTubeVideoSection($section_data, $data) {
$video_title = isset($section_data['video_title']) ? $section_data['video_title'] : 'Watch Our Latest Video';
$video_description = isset($section_data['video_description']) ? $section_data['video_description'] : 'Check out our newest content on YouTube.';
$video_thumbnail = isset($section_data['video_thumbnail']) ? $section_data['video_thumbnail'] : '';
$video_link = isset($section_data['video_link']) ? $section_data['video_link'] : '#';
$channel_name = isset($section_data['channel_name']) ? $section_data['channel_name'] : 'Our Channel';
$video_duration = isset($section_data['video_duration']) ? $section_data['video_duration'] : '';
$view_count = isset($section_data['view_count']) ? $section_data['view_count'] : '';
$publish_date = isset($section_data['publish_date']) ? $section_data['publish_date'] : '';
$subscribe_link = isset($section_data['subscribe_link']) ? $section_data['subscribe_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#fff0f0';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#ff0000';

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
📺 YouTube
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($video_title) . '
</h2>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:0;position:relative;">
<a href="' . esc_url($video_link) . '" style="display:block;position:relative;">
' . ($video_thumbnail ?
'<img src="' . esc_url($video_thumbnail) . '" alt="' . esc_attr($video_title) . '" style="width:100%;height:300px;object-fit:cover;display:block;">' :
'<div style="width:100%;height:300px;background:linear-gradient(135deg, #ff0000 0%, #cc0000 100%);display:flex;align-items:center;justify-content:center;color:white;font-size:64px;">▶️</div>'
) . '
<div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:80px;height:80px;background:rgba(255,0,0,0.9);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:32px;">
▶️
</div>
' . ($video_duration ? '
<div style="position:absolute;bottom:10px;right:10px;background:rgba(0,0,0,0.8);color:white;padding:4px 8px;border-radius:4px;font-size:12px;font-weight:600;">
' . esc_html($video_duration) . '
</div>' : '') . '
</a>
</td>
</tr>
<tr>
<td style="padding:25px;">
<h3 style="margin:0 0 10px 0;font-size:20px;font-weight:600;color:' . esc_attr($text_color) . ';line-height:1.3;">
' . esc_html($video_title) . '
</h3>
<p style="margin:0 0 15px 0;font-size:15px;color:#6c757d;line-height:1.6;">
' . esc_html($video_description) . '
</p>

<div style="border-top:1px solid #e9ecef;padding-top:15px;margin-top:15px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="vertical-align:middle;">
<div style="font-size:14px;color:' . esc_attr($text_color) . ';font-weight:600;margin-bottom:5px;">
📺 ' . esc_html($channel_name) . '
</div>
<div style="font-size:12px;color:#6c757d;">
' . ($view_count ? '👁️ ' . esc_html($view_count) . ' views' : '') . '
' . ($publish_date ? ' • 📅 ' . esc_html($publish_date) : '') . '
</div>
</td>
<td style="text-align:right;vertical-align:middle;">
<a href="' . esc_url($subscribe_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;text-decoration:none;border-radius:20px;font-weight:600;font-size:12px;">
🔔 Subscribe
</a>
</td>
</tr>
</table>
</div>

<div style="text-align:center;margin-top:20px;">
<a href="' . esc_url($video_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">
▶️ Watch Now
</a>
</div>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:18px !important; }
table td p { font-size:13px !important; }
table td img, table td div { height:200px !important; }
}
</style>';

return $html;
}

public function generateLinkedInPublishSection($section_data, $data) {
$post_title = isset($section_data['post_title']) ? $section_data['post_title'] : 'Latest LinkedIn Update';
$post_content = isset($section_data['post_content']) ? $section_data['post_content'] : 'Check out our latest thoughts and insights on LinkedIn.';
$author_name = isset($section_data['author_name']) ? $section_data['author_name'] : 'Team Member';
$author_title = isset($section_data['author_title']) ? $section_data['author_title'] : 'Position';
$author_image = isset($section_data['author_image']) ? $section_data['author_image'] : '';
$post_link = isset($section_data['post_link']) ? $section_data['post_link'] : '#';
$company_page = isset($section_data['company_page']) ? $section_data['company_page'] : '#';
$post_date = isset($section_data['post_date']) ? $section_data['post_date'] : '';
$engagement_stats = isset($section_data['engagement_stats']) ? $section_data['engagement_stats'] : [];
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f0f8ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#0077b5';

$stats_html = '';
if (!empty($engagement_stats)) {
$likes = isset($engagement_stats['likes']) ? $engagement_stats['likes'] : 0;
$comments = isset($engagement_stats['comments']) ? $engagement_stats['comments'] : 0;
$shares = isset($engagement_stats['shares']) ? $engagement_stats['shares'] : 0;

$stats_html = '
<div style="border-top:1px solid #e9ecef;padding-top:12px;margin-top:15px;">
<div style="font-size:12px;color:#6c757d;">
👍 ' . esc_html($likes) . ' likes • 💬 ' . esc_html($comments) . ' comments • 🔄 ' . esc_html($shares) . ' shares
</div>
</div>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
💼 LinkedIn
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($post_title) . '
</h2>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);border:1px solid #e9ecef;">
<tr>
<td style="padding:25px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:70px;vertical-align:top;padding-right:15px;">
' . ($author_image ?
'<img src="' . esc_url($author_image) . '" alt="' . esc_attr($author_name) . '" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">' :
'<div style="width:50px;height:50px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:20px;">👤</div>'
) . '
</td>
<td style="vertical-align:top;">
<div style="margin-bottom:15px;">
<h3 style="margin:0 0 3px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($author_name) . '
</h3>
<p style="margin:0 0 3px 0;font-size:13px;color:#6c757d;">
' . esc_html($author_title) . '
</p>
' . ($post_date ? '
<p style="margin:0;font-size:11px;color:#adb5bd;">
📅 ' . esc_html($post_date) . '
</p>' : '') . '
</div>
</td>
</tr>
</table>

<div style="margin:20px 0;">
<p style="margin:0;font-size:15px;color:' . esc_attr($text_color) . ';line-height:1.6;">
' . nl2br(esc_html($post_content)) . '
</p>
</div>

' . $stats_html . '

<div style="text-align:center;margin-top:20px;">
<a href="' . esc_url($post_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:10px 20px;text-decoration:none;border-radius:6px;font-weight:600;font-size:13px;margin-right:10px;">
View Post
</a>
<a href="' . esc_url($company_page) . '" style="display:inline-block;background:transparent;color:' . esc_attr($accent_color) . ';padding:10px 20px;text-decoration:none;border:2px solid ' . esc_attr($accent_color) . ';border-radius:6px;font-weight:600;font-size:13px;">
Follow Us
</a>
</div>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:15px !important; }
table td p { font-size:13px !important; }
table td a { display:block !important; margin:5px 0 !important; }
}
</style>';

return $html;
}

public function generateUpcomingEventSection($section_data, $data) {
$event_title = isset($section_data['event_title']) ? $section_data['event_title'] : 'Upcoming Event';
$event_description = isset($section_data['event_description']) ? $section_data['event_description'] : 'Join us for an exciting event.';
$event_date = isset($section_data['event_date']) ? $section_data['event_date'] : 'Date TBD';
$event_time = isset($section_data['event_time']) ? $section_data['event_time'] : 'Time TBD';
$event_location = isset($section_data['event_location']) ? $section_data['event_location'] : 'Location TBD';
$event_type = isset($section_data['event_type']) ? $section_data['event_type'] : 'Event';
$speakers = isset($section_data['speakers']) ? $section_data['speakers'] : [];
$agenda_items = isset($section_data['agenda_items']) ? $section_data['agenda_items'] : [];
$register_link = isset($section_data['register_link']) ? $section_data['register_link'] : '#';
$event_image = isset($section_data['event_image']) ? $section_data['event_image'] : '';
$price = isset($section_data['price']) ? $section_data['price'] : 'Free';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f0fff4';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#28a745';

$speakers_html = '';
foreach ($speakers as $speaker) {
$speaker_name = isset($speaker['name']) ? $speaker['name'] : 'Speaker';
$speaker_title = isset($speaker['title']) ? $speaker['title'] : 'Title';
$speaker_image = isset($speaker['image']) ? $speaker['image'] : '';

$speakers_html .= '
<td style="width:33.33%;text-align:center;padding:10px;">
' . ($speaker_image ?
'<img src="' . esc_url($speaker_image) . '" alt="' . esc_attr($speaker_name) . '" style="width:60px;height:60px;border-radius:50%;object-fit:cover;margin-bottom:8px;">' :
'<div style="width:60px;height:60px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:24px;margin:0 auto 8px;">👤</div>'
) . '
<div style="font-size:13px;font-weight:600;color:' . esc_attr($text_color) . ';margin-bottom:3px;">
' . esc_html($speaker_name) . '
</div>
<div style="font-size:11px;color:#6c757d;">
' . esc_html($speaker_title) . '
</div>
</td>';
}

$agenda_html = '';
foreach ($agenda_items as $item) {
$time = isset($item['time']) ? $item['time'] : 'Time';
$topic = isset($item['topic']) ? $item['topic'] : 'Topic';

$agenda_html .= '
<tr>
<td style="padding:8px 0;border-bottom:1px solid #f1f3f4;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:80px;vertical-align:top;padding-right:15px;">
<div style="background:' . esc_attr($accent_color) . ';color:white;padding:4px 8px;border-radius:12px;font-size:11px;font-weight:600;text-align:center;">
' . esc_html($time) . '
</div>
</td>
<td style="vertical-align:top;">
<div style="font-size:14px;color:' . esc_attr($text_color) . ';font-weight:500;">
' . esc_html($topic) . '
</div>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
📅 ' . esc_html($event_type) . '
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($event_title) . '
</h2>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
' . ($event_image ? '
<tr>
<td style="padding:0;">
<img src="' . esc_url($event_image) . '" alt="' . esc_attr($event_title) . '" style="width:100%;height:200px;object-fit:cover;display:block;">
</td>
</tr>' : '') . '
<tr>
<td style="padding:30px;">
<div style="text-align:center;margin-bottom:25px;">
<h3 style="margin:0 0 15px 0;font-size:22px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($event_title) . '
</h3>
<p style="margin:0 0 20px 0;font-size:15px;color:#6c757d;line-height:1.6;">
' . esc_html($event_description) . '
</p>
</div>

<div style="background:#f8f9fa;border-radius:8px;padding:20px;margin:20px 0;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:50%;vertical-align:top;padding-right:10px;">
<div style="margin-bottom:12px;">
<div style="font-size:12px;color:#6c757d;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;">Date</div>
<div style="font-size:14px;font-weight:600;color:' . esc_attr($text_color) . ';">📅 ' . esc_html($event_date) . '</div>
</div>
<div style="margin-bottom:12px;">
<div style="font-size:12px;color:#6c757d;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;">Time</div>
<div style="font-size:14px;font-weight:600;color:' . esc_attr($text_color) . ';">🕒 ' . esc_html($event_time) . '</div>
</div>
</td>
<td style="width:50%;vertical-align:top;padding-left:10px;">
<div style="margin-bottom:12px;">
<div style="font-size:12px;color:#6c757d;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;">Location</div>
<div style="font-size:14px;font-weight:600;color:' . esc_attr($text_color) . ';">📍 ' . esc_html($event_location) . '</div>
</div>
<div style="margin-bottom:12px;">
<div style="font-size:12px;color:#6c757d;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;">Price</div>
<div style="font-size:14px;font-weight:600;color:' . esc_attr($accent_color) . ';">💰 ' . esc_html($price) . '</div>
</div>
</td>
</tr>
</table>
</div>

' . ($speakers_html ? '
<div style="margin:25px 0;">
<h4 style="margin:0 0 15px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';text-align:center;">
Featured Speakers
</h4>
<table width="100%" cellpadding="0" cellspacing="0">
<tr>' . $speakers_html . '</tr>
</table>
</div>' : '') . '

' . ($agenda_html ? '
<div style="margin:25px 0;">
<h4 style="margin:0 0 15px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">
Event Agenda
</h4>
<table width="100%" cellpadding="0" cellspacing="0">
' . $agenda_html . '
</table>
</div>' : '') . '

<div style="text-align:center;margin-top:30px;">
<a href="' . esc_url($register_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:16px 32px;text-decoration:none;border-radius:8px;font-weight:bold;font-size:18px;box-shadow:0 4px 15px rgba(40,167,69,0.3);">
Register Now →
</a>
</div>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:20px !important; }
table td h4 { font-size:14px !important; }
table td p { font-size:13px !important; }
table td a { padding:14px 28px !important; font-size:16px !important; }
table tr td { width:100% !important; padding:5px 0 !important; }
}
</style>';

return $html;
}

public function generateAvailableSoftwareSection($section_data, $data) {
$section_title = isset($section_data['section_title']) ? $section_data['section_title'] : 'Available Software Solutions';
$section_subtitle = isset($section_data['section_subtitle']) ? $section_data['section_subtitle'] : 'Discover our complete software portfolio';
$software_list = isset($section_data['software_list']) ? $section_data['software_list'] : [];
$view_all_link = isset($section_data['view_all_link']) ? $section_data['view_all_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f8f9fa';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#6f42c1';

$software_html = '';
foreach ($software_list as $software) {
$name = isset($software['name']) ? $software['name'] : 'Software Name';
$description = isset($software['description']) ? $software['description'] : 'Software description';
$category = isset($software['category']) ? $software['category'] : 'General';
$version = isset($software['version']) ? $software['version'] : 'v1.0';
$price = isset($software['price']) ? $software['price'] : 'Free';
$download_link = isset($software['download_link']) ? $software['download_link'] : '#';
$demo_link = isset($software['demo_link']) ? $software['demo_link'] : '#';
$icon = isset($software['icon']) ? $software['icon'] : '💻';
$rating = isset($software['rating']) ? $software['rating'] : '5.0';
$downloads = isset($software['downloads']) ? $software['downloads'] : '1K+';

$software_html .= '
<tr>
<td style="padding:15px 0;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
<tr>
<td style="padding:25px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:80px;vertical-align:middle;padding-right:20px;">
<table width="60" height="60" align="center" cellpadding="0" cellspacing="0" style="background:' . esc_attr($accent_color) . ';border-radius:12px;">
<tr>
<td align="center" valign="middle" style="color:white;font-size:28px;line-height:1;">
' . esc_html($icon) . '
</td>
</tr>
</table>
</td>
<td style="vertical-align:top;">
<div style="margin-bottom:8px;">
<span style="background:' . esc_attr($accent_color) . ';color:white;padding:3px 8px;border-radius:10px;font-size:10px;font-weight:600;text-transform:uppercase;">
' . esc_html($category) . '
</span>
<span style="background:#28a745;color:white;padding:3px 8px;border-radius:10px;font-size:10px;font-weight:600;margin-left:5px;">
' . esc_html($version) . '
</span>
</div>
<h3 style="margin:0 0 8px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($name) . '
</h3>
<p style="margin:0 0 12px 0;font-size:14px;color:#6c757d;line-height:1.5;">
' . esc_html($description) . '
</p>
<div style="margin:12px 0;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:50%;">
<div style="font-size:12px;color:#6c757d;margin-bottom:3px;">Price</div>
<div style="font-size:16px;font-weight:bold;color:' . esc_attr($accent_color) . ';">
' . esc_html($price) . '
</div>
</td>
<td style="width:50%;text-align:right;">
<div style="font-size:12px;color:#6c757d;">
⭐ ' . esc_html($rating) . ' • 📥 ' . esc_html($downloads) . '
</div>
</td>
</tr>
</table>
</div>
<div style="margin-top:15px;">
<a href="' . esc_url($download_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;text-decoration:none;border-radius:6px;font-weight:600;font-size:12px;margin-right:8px;">
📥 Download
</a>
<a href="' . esc_url($demo_link) . '" style="display:inline-block;background:transparent;color:' . esc_attr($accent_color) . ';padding:8px 16px;text-decoration:none;border:1px solid ' . esc_attr($accent_color) . ';border-radius:6px;font-weight:600;font-size:12px;">
👁️ Demo
</a>
</div>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>';

}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
💻 Software
</div>
<h2 style="margin:0 0 10px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($section_title) . '
</h2>
<p style="margin:0;font-size:16px;color:#6c757d;">
' . esc_html($section_subtitle) . '
</p>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0">
' . $software_html . '
</table>
</td></tr>

<tr><td style="text-align:center;padding-top:25px;">
<a href="' . esc_url($view_all_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:14px 28px;text-decoration:none;border-radius:8px;font-weight:600;font-size:16px;">
View All Software →
</a>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table td p { font-size:13px !important; }
table td a { display:block !important; margin:5px 0 !important; text-align:center !important; }
}
</style>';

return $html;
}

public function generateFeatureHighlightSection($section_data, $data) {
$feature_title = isset($section_data['feature_title']) ? $section_data['feature_title'] : 'Amazing New Feature';
$feature_description = isset($section_data['feature_description']) ? $section_data['feature_description'] : 'Discover how this feature can transform your workflow.';
$feature_benefits = isset($section_data['feature_benefits']) ? $section_data['feature_benefits'] : [];
$cta_text = isset($section_data['cta_text']) ? $section_data['cta_text'] : 'Try It Now';
$cta_link = isset($section_data['cta_link']) ? $section_data['cta_link'] : '#';
$feature_image = isset($section_data['feature_image']) ? $section_data['feature_image'] : '';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f8f9ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#6c5ce7';

$benefits_html = '';
foreach ($feature_benefits as $benefit) {
$benefits_html .= '
<tr>
<td style="padding:8px 0;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:30px;vertical-align:top;padding-right:10px;">
<div style="width:20px;height:20px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:12px;">✓</div>
</td>
<td style="vertical-align:top;">
<p style="margin:0;font-size:15px;color:' . esc_attr($text_color) . ';line-height:1.5;">
' . esc_html($benefit) . '
</p>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
' . ($feature_image ? '
<tr>
<td style="padding:0;">
<img src="' . esc_url($feature_image) . '" alt="' . esc_attr($feature_title) . '" style="width:100%;height:auto;display:block;">
</td>
</tr>' : '') . '
<tr>
<td style="padding:30px;">
<div style="text-align:center;margin-bottom:25px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
✨ New Feature
</div>
<h2 style="margin:0 0 15px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';line-height:1.3;">
' . esc_html($feature_title) . '
</h2>
<p style="margin:0 0 25px 0;font-size:16px;color:#6c757d;line-height:1.6;">
' . esc_html($feature_description) . '
</p>
</div>

' . ($benefits_html ? '
<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:25px;">
' . $benefits_html . '
</table>' : '') . '

<div style="text-align:center;">
<a href="' . esc_url($cta_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:14px 28px;text-decoration:none;border-radius:8px;font-weight:600;font-size:16px;box-shadow:0 4px 12px rgba(108,92,231,0.3);">
' . esc_html($cta_text) . ' →
</a>
</div>
</td>
</tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td p { font-size:14px !important; }
table td a { padding:12px 24px !important; font-size:14px !important; }
}
</style>';

return $html;
}

public function generateCaseStudySection($section_data, $data) {
$customer_name = isset($section_data['customer_name']) ? $section_data['customer_name'] : 'Success Story';
$customer_company = isset($section_data['customer_company']) ? $section_data['customer_company'] : 'Company Name';
$customer_image = isset($section_data['customer_image']) ? $section_data['customer_image'] : '';
$challenge = isset($section_data['challenge']) ? $section_data['challenge'] : 'The challenge they faced';
$solution = isset($section_data['solution']) ? $section_data['solution'] : 'How we helped solve it';
$results = isset($section_data['results']) ? $section_data['results'] : [];
$quote = isset($section_data['quote']) ? $section_data['quote'] : 'This solution transformed our business.';
$cta_text = isset($section_data['cta_text']) ? $section_data['cta_text'] : 'Read Full Case Study';
$cta_link = isset($section_data['cta_link']) ? $section_data['cta_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#ffffff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#00b894';

$results_html = '';
foreach ($results as $result) {
$metric = isset($result['metric']) ? $result['metric'] : '0%';
$description = isset($result['description']) ? $result['description'] : 'Improvement';
$results_html .= '
<td style="padding:15px;text-align:center;border-right:1px solid #e9ecef;">
<div style="font-size:24px;font-weight:bold;color:' . esc_attr($accent_color) . ';margin-bottom:5px;">
' . esc_html($metric) . '
</div>
<div style="font-size:12px;color:#6c757d;text-transform:uppercase;letter-spacing:1px;">
' . esc_html($description) . '
</div>
</td>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
📈 Success Story
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
How ' . esc_html($customer_company) . ' Achieved Success
</h2>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:30px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:80px;vertical-align:top;padding-right:20px;">
' . ($customer_image ?
'<img src="' . esc_url($customer_image) . '" alt="' . esc_attr($customer_name) . '" style="width:60px;height:60px;border-radius:50%;object-fit:cover;">' :
'<div style="width:60px;height:60px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:24px;">👤</div>'
) . '
</td>
<td style="vertical-align:top;">
<h3 style="margin:0 0 5px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($customer_name) . '
</h3>
<p style="margin:0;font-size:14px;color:#6c757d;">
' . esc_html($customer_company) . '
</p>
</td>
</tr>
</table>

<div style="margin:25px 0;">
<h4 style="margin:0 0 10px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">The Challenge</h4>
<p style="margin:0 0 20px 0;font-size:14px;color:#6c757d;line-height:1.6;">
' . esc_html($challenge) . '
</p>

<h4 style="margin:0 0 10px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">The Solution</h4>
<p style="margin:0 0 20px 0;font-size:14px;color:#6c757d;line-height:1.6;">
' . esc_html($solution) . '
</p>
</div>

' . ($results_html ? '
<table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e9ecef;border-radius:8px;margin:20px 0;">
<tr>' . rtrim($results_html, '<td style="padding:15px;text-align:center;border-right:1px solid #e9ecef;">') . '</tr>
</table>' : '') . '

<blockquote style="margin:20px 0;padding:20px;background:#f8f9fa;border-left:4px solid ' . esc_attr($accent_color) . ';font-style:italic;color:' . esc_attr($text_color) . ';">
"' . esc_html($quote) . '"
</blockquote>

<div style="text-align:center;margin-top:25px;">
<a href="' . esc_url($cta_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">
' . esc_html($cta_text) . ' →
</a>
</div>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table td h4 { font-size:14px !important; }
table td p { font-size:13px !important; }
table td blockquote { font-size:13px !important; }
}
</style>';

return $html;
}

public function generateTipsSection($section_data, $data) {
$section_title = isset($section_data['section_title']) ? $section_data['section_title'] : 'Pro Tips & Tricks';
$section_subtitle = isset($section_data['section_subtitle']) ? $section_data['section_subtitle'] : 'Expert advice to boost your productivity';
$tips = isset($section_data['tips']) ? $section_data['tips'] : [];
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#fff8e1';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#f39c12';

$tips_html = '';
foreach ($tips as $index => $tip) {
$tip_title = isset($tip['title']) ? $tip['title'] : 'Tip ' . ($index + 1);
$tip_description = isset($tip['description']) ? $tip['description'] : 'Helpful tip description';
$tip_icon = isset($tip['icon']) ? $tip['icon'] : '💡';

$tips_html .= '
<tr>
<td style="padding:15px 0;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
<tr>
<td style="padding:20px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:60px;vertical-align:top;padding-right:15px;">
<table width="50" height="50" border="0" cellspacing="0" cellpadding="0" style="background:' . esc_attr($accent_color) . ';border-radius:50%;text-align:center;">
<tr>
<td align="center" valign="middle" style="font-size:24px;line-height:1;">
' . esc_html($tip_icon) . '
</td>
</tr>
</table>
</td>
<td style="vertical-align:top;">
<h3 style="margin:0 0 8px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($tip_title) . '
</h3>
<p style="margin:0;font-size:14px;color:#6c757d;line-height:1.6;">
' . esc_html($tip_description) . '
</p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>';

}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
💡 Tips & Tricks
</div>
<h2 style="margin:0 0 10px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($section_title) . '
</h2>
<p style="margin:0;font-size:16px;color:#6c757d;">
' . esc_html($section_subtitle) . '
</p>
</td></tr>
' . $tips_html . '
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table td p { font-size:13px !important; }
}
</style>';

return $html;
}

public function generatePromoSection($section_data, $data) {
$promo_title = isset($section_data['promo_title']) ? $section_data['promo_title'] : 'Special Offer!';
$promo_description = isset($section_data['promo_description']) ? $section_data['promo_description'] : 'Limited time discount on all our products';
$discount_percentage = isset($section_data['discount_percentage']) ? $section_data['discount_percentage'] : '50%';
$promo_code = isset($section_data['promo_code']) ? $section_data['promo_code'] : 'SAVE50';
$expiry_date = isset($section_data['expiry_date']) ? $section_data['expiry_date'] : '';
$cta_text = isset($section_data['cta_text']) ? $section_data['cta_text'] : 'Claim Offer';
$cta_link = isset($section_data['cta_link']) ? $section_data['cta_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#ff6b6b';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#ffffff';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#ffd93d';

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background:linear-gradient(135deg, ' . esc_attr($bg_color) . ' 0%, #ff5252 100%);font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;text-align:center;">
<tr><td style="padding:30px;background:rgba(255,255,255,0.1);border-radius:15px;backdrop-filter:blur(10px);">
<div style="font-size:48px;margin-bottom:15px;">🎉</div>
<h2 style="margin:0 0 15px 0;font-size:32px;font-weight:bold;color:' . esc_attr($text_color) . ';text-shadow:0 2px 4px rgba(0,0,0,0.3);">
' . esc_html($promo_title) . '
</h2>
<p style="margin:0 0 25px 0;font-size:18px;color:' . esc_attr($text_color) . ';opacity:0.9;">
' . esc_html($promo_description) . '
</p>

<div style="margin:25px 0;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:#2c3e50;padding:20px 30px;border-radius:50%;font-size:36px;font-weight:bold;margin-bottom:15px;box-shadow:0 8px 20px rgba(0,0,0,0.2);">
' . esc_html($discount_percentage) . '<br><span style="font-size:14px;">OFF</span>
</div>
</div>

<div style="background:rgba(255,255,255,0.2);border-radius:8px;padding:15px;margin:20px 0;border:2px dashed ' . esc_attr($text_color) . ';">
<p style="margin:0 0 5px 0;font-size:12px;color:' . esc_attr($text_color) . ';opacity:0.8;text-transform:uppercase;letter-spacing:1px;">
Promo Code
</p>
<div style="font-size:24px;font-weight:bold;color:' . esc_attr($text_color) . ';font-family:monospace;">
' . esc_html($promo_code) . '
</div>
</div>

' . ($expiry_date ? '
<p style="margin:15px 0;font-size:14px;color:' . esc_attr($text_color) . ';opacity:0.8;">
⏰ Expires: ' . esc_html($expiry_date) . '
</p>' : '') . '

<a href="' . esc_url($cta_link) . '" style="display:inline-block;background:white;color:' . esc_attr($bg_color) . ';padding:16px 32px;text-decoration:none;border-radius:8px;font-weight:bold;font-size:18px;margin-top:15px;box-shadow:0 4px 15px rgba(0,0,0,0.2);transition:transform 0.2s;">
' . esc_html($cta_text) . ' →
</a>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:26px !important; }
table td p { font-size:16px !important; }
table td a { padding:14px 28px !important; font-size:16px !important; }
table td div { font-size:28px !important; }
}
</style>';

return $html;
}

public function generateTeamUpdateSection($section_data, $data) {
$update_title = isset($section_data['update_title']) ? $section_data['update_title'] : 'Team Update';
$update_description = isset($section_data['update_description']) ? $section_data['update_description'] : 'Latest news from our team';
$team_members = isset($section_data['team_members']) ? $section_data['team_members'] : [];
$company_news = isset($section_data['company_news']) ? $section_data['company_news'] : '';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f0f8ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#74b9ff';

$team_html = '';
foreach ($team_members as $member) {
$name = isset($member['name']) ? $member['name'] : 'Team Member';
$position = isset($member['position']) ? $member['position'] : 'Position';
$image = isset($member['image']) ? $member['image'] : '';
$announcement = isset($member['announcement']) ? $member['announcement'] : 'New team member';

$team_html .= '
<tr>
<td style="padding:15px 0;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
<tr>
<td style="padding:20px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:80px;vertical-align:top;padding-right:15px;">
' . ($image ?
'<img src="' . esc_url($image) . '" alt="' . esc_attr($name) . '" style="width:60px;height:60px;border-radius:50%;object-fit:cover;">' :
'<div style="width:60px;height:60px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:24px;">👤</div>'
) . '
</td>
<td style="vertical-align:top;">
<h3 style="margin:0 0 5px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($name) . '
</h3>
<p style="margin:0 0 8px 0;font-size:14px;color:' . esc_attr($accent_color) . ';font-weight:500;">
' . esc_html($position) . '
</p>
<p style="margin:0;font-size:14px;color:#6c757d;line-height:1.5;">
' . esc_html($announcement) . '
</p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
👥 Team News
</div>
<h2 style="margin:0 0 10px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($update_title) . '
</h2>
<p style="margin:0;font-size:16px;color:#6c757d;">
' . esc_html($update_description) . '
</p>
</td></tr>

' . ($company_news ? '
<tr><td style="padding-bottom:20px;">
<div style="background:white;border-radius:10px;padding:25px;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid ' . esc_attr($accent_color) . ';">
<h3 style="margin:0 0 15px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
📢 Company News
</h3>
<p style="margin:0;font-size:15px;color:#6c757d;line-height:1.6;">
' . esc_html($company_news) . '
</p>
</div>
</td></tr>' : '') . '

' . $team_html . '
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table td p { font-size:13px !important; }
}
</style>';

return $html;
}

public function generateIndustryNewsSection($section_data, $data) {
$section_title = isset($section_data['section_title']) ? $section_data['section_title'] : 'Industry News & Trends';
$section_subtitle = isset($section_data['section_subtitle']) ? $section_data['section_subtitle'] : 'Stay ahead with the latest industry insights';
$news_items = isset($section_data['news_items']) ? $section_data['news_items'] : [];
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f8f9fa';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#17a2b8';

$news_html = '';
foreach ($news_items as $item) {
$title = isset($item['title']) ? $item['title'] : 'News Title';
$summary = isset($item['summary']) ? $item['summary'] : 'News summary';
$source = isset($item['source']) ? $item['source'] : 'Source';
$link = isset($item['link']) ? $item['link'] : '#';
$date = isset($item['date']) ? $item['date'] : '';
$category = isset($item['category']) ? $item['category'] : 'General';

$news_html .= '
<tr>
<td style="padding:15px 0;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid ' . esc_attr($accent_color) . ';">
<tr>
<td style="padding:20px;">
<div style="margin-bottom:10px;">
<span style="background:' . esc_attr($accent_color) . ';color:white;padding:4px 8px;border-radius:12px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">
' . esc_html($category) . '
</span>
' . ($date ? '<span style="color:#6c757d;font-size:12px;margin-left:10px;">📅 ' . esc_html($date) . '</span>' : '') . '
</div>
<h3 style="margin:0 0 10px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';line-height:1.3;">
<a href="' . esc_url($link) . '" style="color:' . esc_attr($text_color) . ';text-decoration:none;">
' . esc_html($title) . '
</a>
</h3>
<p style="margin:0 0 12px 0;font-size:14px;color:#6c757d;line-height:1.5;">
' . esc_html($summary) . '
</p>
<div style="border-top:1px solid #e9ecef;padding-top:10px;">
<span style="font-size:12px;color:#6c757d;">
📰 ' . esc_html($source) . '
</span>
<a href="' . esc_url($link) . '" style="float:right;color:' . esc_attr($accent_color) . ';text-decoration:none;font-size:12px;font-weight:600;">
Read More →
</a>
</div>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
📰 Industry News
</div>
<h2 style="margin:0 0 10px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($section_title) . '
</h2>
<p style="margin:0;font-size:16px;color:#6c757d;">
' . esc_html($section_subtitle) . '
</p>
</td></tr>
' . $news_html . '
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table td p { font-size:13px !important; }
}
</style>';

return $html;
}

public function generateFAQSection($section_data, $data) {
$section_title = isset($section_data['section_title']) ? $section_data['section_title'] : 'Frequently Asked Questions';
$featured_question = isset($section_data['featured_question']) ? $section_data['featured_question'] : 'How does this work?';
$featured_answer = isset($section_data['featured_answer']) ? $section_data['featured_answer'] : 'Here\'s a detailed explanation of how our service works.';
$additional_faqs = isset($section_data['additional_faqs']) ? $section_data['additional_faqs'] : [];
$cta_text = isset($section_data['cta_text']) ? $section_data['cta_text'] : 'View All FAQs';
$cta_link = isset($section_data['cta_link']) ? $section_data['cta_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f1f8ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#0066cc';

$additional_faqs_html = '';
foreach ($additional_faqs as $faq) {
$question = isset($faq['question']) ? $faq['question'] : 'Question';
$answer = isset($faq['answer']) ? $faq['answer'] : 'Answer';

$additional_faqs_html .= '
<tr>
<td style="padding:10px 0;">
<div style="background:white;border-radius:8px;padding:15px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
<h4 style="margin:0 0 8px 0;font-size:15px;font-weight:600;color:' . esc_attr($text_color) . ';">
❓ ' . esc_html($question) . '
</h4>
<p style="margin:0;font-size:13px;color:#6c757d;line-height:1.5;">
' . esc_html($answer) . '
</p>
</div>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
❓ FAQ
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($section_title) . '
</h2>
</td></tr>

<tr><td style="padding-bottom:20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:30px;">
<div style="text-align:center;margin-bottom:20px;">
<div style="width:60px;height:60px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:white;font-size:28px;margin-bottom:15px;">
💡
</div>
</div>
<h3 style="margin:0 0 15px 0;font-size:20px;font-weight:600;color:' . esc_attr($text_color) . ';text-align:center;">
' . esc_html($featured_question) . '
</h3>
<p style="margin:0 0 20px 0;font-size:15px;color:#6c757d;line-height:1.6;text-align:center;">
' . esc_html($featured_answer) . '
</p>
</td>
</tr>
</table>
</td></tr>

' . $additional_faqs_html . '

<tr><td style="text-align:center;padding-top:20px;">
<a href="' . esc_url($cta_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">
' . esc_html($cta_text) . ' →
</a>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:18px !important; }
table td h4 { font-size:14px !important; }
table td p { font-size:13px !important; }
}
</style>';

return $html;
}

public function generateIntegrationSection($section_data, $data) {
$integration_title = isset($section_data['integration_title']) ? $section_data['integration_title'] : 'New Integration Available';
$partner_name = isset($section_data['partner_name']) ? $section_data['partner_name'] : 'Partner Name';
$partner_logo = isset($section_data['partner_logo']) ? $section_data['partner_logo'] : '';
$integration_description = isset($section_data['integration_description']) ? $section_data['integration_description'] : 'Seamlessly connect with our new partner integration.';
$benefits = isset($section_data['benefits']) ? $section_data['benefits'] : [];
$cta_text = isset($section_data['cta_text']) ? $section_data['cta_text'] : 'Learn More';
$cta_link = isset($section_data['cta_link']) ? $section_data['cta_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f0fff4';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#00b894';

$benefits_html = '';
foreach ($benefits as $benefit) {
$benefits_html .= '
<tr>
<td style="padding:8px 0;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:25px;vertical-align:top;padding-right:10px;">
<div style="width:16px;height:16px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:10px;">✓</div>
</td>
<td style="vertical-align:top;">
<p style="margin:0;font-size:14px;color:' . esc_attr($text_color) . ';line-height:1.5;">
' . esc_html($benefit) . '
</p>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
🔗 New Integration
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($integration_title) . '
</h2>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:30px;text-align:center;">
<div style="margin-bottom:20px;">
<div style="display:inline-flex;align-items:center;justify-content:center;gap:20px;">
<div style="width:60px;height:60px;background:#f8f9fa;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;">
🔧
</div>
<div style="font-size:24px;color:#ddd;">+</div>
' . ($partner_logo ?
'<img src="' . esc_url($partner_logo) . '" alt="' . esc_attr($partner_name) . '" style="width:60px;height:60px;border-radius:12px;object-fit:cover;">' :
'<div style="width:60px;height:60px;background:' . esc_attr($accent_color) . ';border-radius:12px;display:flex;align-items:center;justify-content:center;color:white;font-size:20px;">🤝</div>'
) . '
</div>
</div>

<h3 style="margin:0 0 15px 0;font-size:22px;font-weight:600;color:' . esc_attr($text_color) . ';">
Now Integrated with ' . esc_html($partner_name) . '
</h3>
<p style="margin:0 0 25px 0;font-size:16px;color:#6c757d;line-height:1.6;">
' . esc_html($integration_description) . '
</p>

' . ($benefits_html ? '
<div style="text-align:left;margin:20px 0;">
<h4 style="margin:0 0 15px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';text-align:center;">
Key Benefits:
</h4>
<table width="100%" cellpadding="0" cellspacing="0">
' . $benefits_html . '
</table>
</div>' : '') . '

<a href="' . esc_url($cta_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:14px 28px;text-decoration:none;border-radius:8px;font-weight:600;font-size:16px;margin-top:15px;">
' . esc_html($cta_text) . ' →
</a>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:20px !important; }
table td h4 { font-size:14px !important; }
table td p { font-size:14px !important; }
}
</style>';

return $html;
}

public function generateResourceSection($section_data, $data) {
$resource_title = isset($section_data['resource_title']) ? $section_data['resource_title'] : 'Free Resource Download';
$resource_type = isset($section_data['resource_type']) ? $section_data['resource_type'] : 'Guide';
$resource_description = isset($section_data['resource_description']) ? $section_data['resource_description'] : 'Download our comprehensive guide to get started.';
$resource_features = isset($section_data['resource_features']) ? $section_data['resource_features'] : [];
$download_text = isset($section_data['download_text']) ? $section_data['download_text'] : 'Download Now';
$download_link = isset($section_data['download_link']) ? $section_data['download_link'] : '#';
$resource_image = isset($section_data['resource_image']) ? $section_data['resource_image'] : '';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#fff5f5';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#e74c3c';

$features_html = '';
foreach ($resource_features as $feature) {
$features_html .= '
<tr>
<td style="padding:6px 0;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:25px;vertical-align:top;padding-right:10px;">
<div style="width:16px;height:16px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:10px;">✓</div>
</td>
<td style="vertical-align:top;">
<p style="margin:0;font-size:14px;color:' . esc_attr($text_color) . ';line-height:1.4;">
' . esc_html($feature) . '
</p>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
📚 Free Resource
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($resource_title) . '
</h2>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:30px;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:120px;vertical-align:top;padding-right:20px;text-align:center;">
' . ($resource_image ?
'<img src="' . esc_url($resource_image) . '" alt="' . esc_attr($resource_title) . '" style="width:100px;height:130px;border-radius:8px;object-fit:cover;box-shadow:0 4px 12px rgba(0,0,0,0.2);">' :
'<div style="width:100px;height:130px;background:' . esc_attr($accent_color) . ';border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:36px;box-shadow:0 4px 12px rgba(0,0,0,0.2);">📄</div>'
) . '
<div style="margin-top:10px;background:' . esc_attr($accent_color) . ';color:white;padding:4px 8px;border-radius:12px;font-size:11px;font-weight:600;text-transform:uppercase;">
' . esc_html($resource_type) . '
</div>
</td>
<td style="vertical-align:top;">
<h3 style="margin:0 0 15px 0;font-size:20px;font-weight:600;color:' . esc_attr($text_color) . ';line-height:1.3;">
' . esc_html($resource_title) . '
</h3>
<p style="margin:0 0 20px 0;font-size:15px;color:#6c757d;line-height:1.6;">
' . esc_html($resource_description) . '
</p>

' . ($features_html ? '
<div style="margin:15px 0;">
<h4 style="margin:0 0 10px 0;font-size:14px;font-weight:600;color:' . esc_attr($text_color) . ';">
What\'s Included:
</h4>
<table width="100%" cellpadding="0" cellspacing="0">
' . $features_html . '
</table>
</div>' : '') . '

<a href="' . esc_url($download_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;margin-top:10px;">
📥 ' . esc_html($download_text) . '
</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:18px !important; }
table td h4 { font-size:13px !important; }
table td p { font-size:13px !important; }
table td img, table td div { width:80px !important; height:100px !important; }
}
</style>';

return $html;
}

public function generateQuoteSection($section_data, $data) {
$quote_text = isset($section_data['quote_text']) ? $section_data['quote_text'] : 'Success is not final, failure is not fatal: it is the courage to continue that counts.';
$quote_author = isset($section_data['quote_author']) ? $section_data['quote_author'] : 'Winston Churchill';
$quote_category = isset($section_data['quote_category']) ? $section_data['quote_category'] : 'Motivation';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f8f4ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#9b59b6';

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:500px;margin:0 auto;">
<tr><td style="text-align:center;">
<div style="background:white;border-radius:15px;padding:40px 30px;box-shadow:0 8px 24px rgba(0,0,0,0.1);position:relative;">
<div style="font-size:48px;color:' . esc_attr($accent_color) . ';margin-bottom:20px;opacity:0.3;">"</div>
<blockquote style="margin:0 0 25px 0;font-size:18px;font-style:italic;color:' . esc_attr($text_color) . ';line-height:1.6;font-weight:400;">
' . esc_html($quote_text) . '
</blockquote>
<div style="border-top:1px solid #e9ecef;padding-top:20px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:4px 12px;border-radius:12px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:10px;">
' . esc_html($quote_category) . '
</div>
<p style="margin:0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">
— ' . esc_html($quote_author) . '
</p>
</div>
</div>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td blockquote { font-size:16px !important; }
table td p { font-size:14px !important; }
table td div { padding:30px 20px !important; }
}
</style>';

return $html;
}

public function generateJobSection($section_data, $data) {
$job_title = isset($section_data['job_title']) ? $section_data['job_title'] : 'Software Developer';
$department = isset($section_data['department']) ? $section_data['department'] : 'Engineering';
$location = isset($section_data['location']) ? $section_data['location'] : 'Remote';
$job_type = isset($section_data['job_type']) ? $section_data['job_type'] : 'Full-time';
$job_description = isset($section_data['job_description']) ? $section_data['job_description'] : 'Join our amazing team and help build the future.';
$requirements = isset($section_data['requirements']) ? $section_data['requirements'] : [];
$benefits = isset($section_data['benefits']) ? $section_data['benefits'] : [];
$apply_text = isset($section_data['apply_text']) ? $section_data['apply_text'] : 'Apply Now';
$apply_link = isset($section_data['apply_link']) ? $section_data['apply_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f0fff8';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#00b894';

$requirements_html = '';
foreach ($requirements as $requirement) {
$requirements_html .= '
<tr>
<td style="padding:4px 0;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:20px;vertical-align:top;padding-right:8px;">
<div style="width:12px;height:12px;background:' . esc_attr($accent_color) . ';border-radius:50%;margin-top:4px;"></div>
</td>
<td style="vertical-align:top;">
<p style="margin:0;font-size:13px;color:' . esc_attr($text_color) . ';line-height:1.4;">
' . esc_html($requirement) . '
</p>
</td>
</tr>
</table>
</td>
</tr>';
}

$benefits_html = '';
foreach ($benefits as $benefit) {
$benefits_html .= '
<tr>
<td style="padding:4px 0;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr>
<td style="width:20px;vertical-align:top;padding-right:8px;">
<div style="color:' . esc_attr($accent_color) . ';font-size:12px;margin-top:2px;">✓</div>
</td>
<td style="vertical-align:top;">
<p style="margin:0;font-size:13px;color:' . esc_attr($text_color) . ';line-height:1.4;">
' . esc_html($benefit) . '
</p>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
💼 We\'re Hiring
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
Join Our Team
</h2>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:30px;">
<div style="text-align:center;margin-bottom:25px;">
<div style="width:80px;height:80px;background:' . esc_attr($accent_color) . ';border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:white;font-size:36px;margin-bottom:15px;">
👨‍💻
</div>
<h3 style="margin:0 0 8px 0;font-size:22px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($job_title) . '
</h3>
<div style="margin-bottom:15px;">
<span style="background:#f8f9fa;color:' . esc_attr($text_color) . ';padding:4px 8px;border-radius:12px;font-size:12px;font-weight:500;margin:0 5px;">
🏢 ' . esc_html($department) . '
</span>
<span style="background:#f8f9fa;color:' . esc_attr($text_color) . ';padding:4px 8px;border-radius:12px;font-size:12px;font-weight:500;margin:0 5px;">
📍 ' . esc_html($location) . '
</span>
<span style="background:#f8f9fa;color:' . esc_attr($text_color) . ';padding:4px 8px;border-radius:12px;font-size:12px;font-weight:500;margin:0 5px;">
⏰ ' . esc_html($job_type) . '
</span>
</div>
<p style="margin:0 0 25px 0;font-size:15px;color:#6c757d;line-height:1.6;">
' . esc_html($job_description) . '
</p>
</div>

<table width="100%" cellpadding="0" cellspacing="0">
<tr>
' . ($requirements_html ? '
<td style="width:50%;vertical-align:top;padding-right:15px;">
<h4 style="margin:0 0 12px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">
Requirements:
</h4>
<table width="100%" cellpadding="0" cellspacing="0">
' . $requirements_html . '
</table>
</td>' : '') . '

' . ($benefits_html ? '
<td style="width:50%;vertical-align:top;padding-left:15px;">
<h4 style="margin:0 0 12px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';">
Benefits:
</h4>
<table width="100%" cellpadding="0" cellspacing="0">
' . $benefits_html . '
</table>
</td>' : '') . '
</tr>
</table>

<div style="text-align:center;margin-top:30px;padding-top:20px;border-top:1px solid #e9ecef;">
<a href="' . esc_url($apply_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:14px 28px;text-decoration:none;border-radius:8px;font-weight:600;font-size:16px;">
' . esc_html($apply_text) . ' →
</a>
</div>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:20px !important; }
table td h4 { font-size:14px !important; }
table td p { font-size:13px !important; }
table td span { font-size:11px !important; }
table tr td { width:100% !important; padding:0 !important; }
table tr td:first-child { margin-bottom:20px !important; }
}
</style>';

return $html;
}

public function generateCommunitySection($section_data, $data) {
$section_title = isset($section_data['section_title']) ? $section_data['section_title'] : 'Trending Community Discussions';
$section_subtitle = isset($section_data['section_subtitle']) ? $section_data['section_subtitle'] : 'Join the conversation with our community';
$discussions = isset($section_data['discussions']) ? $section_data['discussions'] : [];
$community_link = isset($section_data['community_link']) ? $section_data['community_link'] : '#';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#f8f9ff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#6c5ce7';

$discussions_html = '';
foreach ($discussions as $discussion) {
$title = isset($discussion['title']) ? $discussion['title'] : 'Discussion Title';
$author = isset($discussion['author']) ? $discussion['author'] : 'Community Member';
$replies = isset($discussion['replies']) ? $discussion['replies'] : 0;
$likes = isset($discussion['likes']) ? $discussion['likes'] : 0;
$category = isset($discussion['category']) ? $discussion['category'] : 'General';
$link = isset($discussion['link']) ? $discussion['link'] : '#';
$time_ago = isset($discussion['time_ago']) ? $discussion['time_ago'] : '2h ago';

$discussions_html .= '
<tr>
<td style="padding:12px 0;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.1);border-left:4px solid ' . esc_attr($accent_color) . ';">
<tr>
<td style="padding:20px;">
<div style="margin-bottom:8px;">
<span style="background:' . esc_attr($accent_color) . ';color:white;padding:3px 8px;border-radius:10px;font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">
' . esc_html($category) . '
</span>
<span style="color:#6c757d;font-size:11px;margin-left:8px;">
🕒 ' . esc_html($time_ago) . '
</span>
</div>
<h3 style="margin:0 0 8px 0;font-size:16px;font-weight:600;color:' . esc_attr($text_color) . ';line-height:1.3;">
<a href="' . esc_url($link) . '" style="color:' . esc_attr($text_color) . ';text-decoration:none;">
' . esc_html($title) . '
</a>
</h3>
<div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;padding-top:10px;border-top:1px solid #f1f3f4;">
<div style="font-size:12px;color:#6c757d;">
👤 ' . esc_html($author) . '
</div>
<div style="font-size:11px;color:#6c757d;">
💬 ' . esc_html($replies) . ' replies • ❤️ ' . esc_html($likes) . ' likes
</div>
</div>
</td>
</tr>
</table>
</td>
</tr>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
💬 Community
</div>
<h2 style="margin:0 0 10px 0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($section_title) . '
</h2>
<p style="margin:0;font-size:16px;color:#6c757d;">
' . esc_html($section_subtitle) . '
</p>
</td></tr>

' . $discussions_html . '

<tr><td style="text-align:center;padding-top:25px;">
<a href="' . esc_url($community_link) . '" style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">
Join Community →
</a>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:15px !important; }
table td div { font-size:11px !important; }
table td span { font-size:9px !important; }
}
</style>';

return $html;
}

public function generateComparisonSection($section_data, $data) {
$section_title = isset($section_data['section_title']) ? $section_data['section_title'] : 'Choose the Right Plan';
$comparison_items = isset($section_data['comparison_items']) ? $section_data['comparison_items'] : [];
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#ffffff';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#00b894';

$comparison_html = '';
foreach ($comparison_items as $item) {
$name = isset($item['name']) ? $item['name'] : 'Plan Name';
$price = isset($item['price']) ? $item['price'] : '$0/month';
$features = isset($item['features']) ? $item['features'] : [];
$recommended = isset($item['recommended']) ? $item['recommended'] : false;
$cta_text = isset($item['cta_text']) ? $item['cta_text'] : 'Choose Plan';
$cta_link = isset($item['cta_link']) ? $item['cta_link'] : '#';

$features_html = '';
foreach ($features as $feature) {
$included = isset($feature['included']) ? $feature['included'] : true;
$feature_name = isset($feature['name']) ? $feature['name'] : 'Feature';
$icon = $included ? '✅' : '❌';
$color = $included ? esc_attr($accent_color) : '#dc3545';

$features_html .= '
<tr>
<td style="padding:6px 0;">
<div style="font-size:12px;color:' . $color . ';">
' . $icon . ' ' . esc_html($feature_name) . '
</div>
</td>
</tr>';
}

$comparison_html .= '
<td style="width:33.33%;vertical-align:top;padding:10px;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);' . ($recommended ? 'border:2px solid ' . esc_attr($accent_color) . ';' : 'border:1px solid #e9ecef;') . '">
' . ($recommended ? '
<tr>
<td style="background:' . esc_attr($accent_color) . ';color:white;text-align:center;padding:8px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;">
⭐ Recommended
</td>
</tr>' : '') . '
<tr>
<td style="padding:25px 20px;text-align:center;">
<h3 style="margin:0 0 10px 0;font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';">
' . esc_html($name) . '
</h3>
<div style="margin:15px 0;">
<span style="font-size:24px;font-weight:bold;color:' . esc_attr($accent_color) . ';">
' . esc_html($price) . '
</span>
</div>

<table width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;text-align:left;">
' . $features_html . '
</table>

<a href="' . esc_url($cta_link) . '" style="display:inline-block;background:' . ($recommended ? esc_attr($accent_color) : '#6c757d') . ';color:white;padding:10px 20px;text-decoration:none;border-radius:6px;font-weight:600;font-size:13px;width:80%;text-align:center;">
' . esc_html($cta_text) . '
</a>
</td>
</tr>
</table>
</td>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:' . esc_attr($bg_color) . ';font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
⚖️ Compare Plans
</div>
<h2 style="margin:0;font-size:28px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($section_title) . '
</h2>
</td></tr>

<tr>
' . $comparison_html . '
</tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:24px !important; }
table td h3 { font-size:16px !important; }
table tr td { width:100% !important; display:block !important; margin-bottom:20px !important; }
}
</style>';

return $html;
}

public function generateMilestoneSection($section_data, $data) {
$milestone_title = isset($section_data['milestone_title']) ? $section_data['milestone_title'] : 'We Did It!';
$milestone_description = isset($section_data['milestone_description']) ? $section_data['milestone_description'] : 'Thanks to our amazing community, we\'ve reached an incredible milestone.';
$achievement_number = isset($section_data['achievement_number']) ? $section_data['achievement_number'] : '10,000';
$achievement_label = isset($section_data['achievement_label']) ? $section_data['achievement_label'] : 'Happy Customers';
$stats = isset($section_data['stats']) ? $section_data['stats'] : [];
$celebration_message = isset($section_data['celebration_message']) ? $section_data['celebration_message'] : 'This is just the beginning of our journey together!';
$bg_color = isset($section_data['background_color']) ? $section_data['background_color'] : '#fff8e1';
$text_color = isset($section_data['text_color']) ? $section_data['text_color'] : '#2c3e50';
$accent_color = isset($section_data['accent_color']) ? $section_data['accent_color'] : '#f39c12';

$stats_html = '';
foreach ($stats as $stat) {
$number = isset($stat['number']) ? $stat['number'] : '0';
$label = isset($stat['label']) ? $stat['label'] : 'Metric';
$stats_html .= '
<td style="padding:15px;text-align:center;border-right:1px solid #e9ecef;">
<div style="font-size:20px;font-weight:bold;color:' . esc_attr($accent_color) . ';margin-bottom:5px;">
' . esc_html($number) . '
</div>
<div style="font-size:11px;color:#6c757d;text-transform:uppercase;letter-spacing:1px;">
' . esc_html($label) . '
</div>
</td>';
}

$html = '
<table width="100%" cellpadding="0" cellspacing="0" style="background:linear-gradient(135deg, ' . esc_attr($bg_color) . ' 0%, #fff3cd 100%);font-family:Arial,sans-serif;">
<tr><td style="padding:40px 20px;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;">
<tr><td style="text-align:center;padding-bottom:30px;">
<div style="font-size:64px;margin-bottom:20px;">🎉</div>
<div style="display:inline-block;background:' . esc_attr($accent_color) . ';color:white;padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:15px;">
🏆 Milestone Achieved
</div>
<h2 style="margin:0 0 15px 0;font-size:32px;font-weight:bold;color:' . esc_attr($text_color) . ';">
' . esc_html($milestone_title) . '
</h2>
<p style="margin:0 0 30px 0;font-size:16px;color:#6c757d;line-height:1.6;">
' . esc_html($milestone_description) . '
</p>
</td></tr>

<tr><td>
<table width="100%" cellpadding="0" cellspacing="0" style="background:white;border-radius:15px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
<tr>
<td style="padding:40px;text-align:center;">
<div style="margin-bottom:25px;">
<div style="font-size:48px;font-weight:bold;color:' . esc_attr($accent_color) . ';margin-bottom:8px;">
' . esc_html($achievement_number) . '
</div>
<div style="font-size:18px;font-weight:600;color:' . esc_attr($text_color) . ';text-transform:uppercase;letter-spacing:2px;">
' . esc_html($achievement_label) . '
</div>
</div>

' . ($stats_html ? '
<table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e9ecef;border-radius:8px;margin:25px 0;">
<tr>' . rtrim($stats_html, '<td style="padding:15px;text-align:center;border-right:1px solid #e9ecef;">') . '</tr>
</table>' : '') . '

<div style="background:' . esc_attr($bg_color) . ';border-radius:10px;padding:20px;margin:20px 0;">
<p style="margin:0;font-size:16px;color:' . esc_attr($text_color) . ';line-height:1.6;font-style:italic;">
' . esc_html($celebration_message) . '
</p>
</div>

<div style="margin-top:25px;">
<span style="font-size:24px;">🙏</span>
<p style="margin:10px 0 0 0;font-size:14px;color:#6c757d;">
Thank you for being part of our journey!
</p>
</div>
</td>
</tr>
</table>
</td></tr>
</table>
</td></tr>
</table>

<style>
@media only screen and (max-width:600px) {
table td h2 { font-size:28px !important; }
table td p { font-size:14px !important; }
table td div { font-size:36px !important; }
table tr td { width:100% !important; display:block !important; border:none !important; }
}
</style>';

return $html;
}

}