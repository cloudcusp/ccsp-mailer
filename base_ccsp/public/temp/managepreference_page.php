<?php
if (!defined('ABSPATH')) {
exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.

$data = isset($GLOBALS['ccspmailer_manageprefs_data']) && is_array($GLOBALS['ccspmailer_manageprefs_data'])
? $GLOBALS['ccspmailer_manageprefs_data']
: array(
'masked_email' => '',
'all_prefs' => array(),
'user_prefs' => array(),
'success_message' => '',
'rate_limit_message' => '',
'uid' => '',
'token' => '',
'is_verified' => true,
'activity_history' => array(),
'pref_nonce' => '',
'contact_support_url' => '',
);

$masked_email = $data['masked_email'];
$user_prefs = $data['user_prefs'];
$success_message = $data['success_message'];
$rate_limit_message = $data['rate_limit_message'];
$uid = $data['uid'];
$token = $data['token'];
$is_verified = !empty($data['is_verified']);
$activity_history = !empty($data['activity_history']) ? (array) $data['activity_history'] : array();
$pref_nonce = !empty($data['pref_nonce']) ? $data['pref_nonce'] : wp_create_nonce('ccspmailer_pref_action');

$support_contact_url = !empty($data['contact_support_url']) ? esc_url($data['contact_support_url']) : '#';

$ccspmailer_icons = array(

'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>',
'sliders-h' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg>',
'moon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>',
'sun' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>',

'check-circle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
'exclamation-triangle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
'adjust' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="2" x2="12" y2="22"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>',

'info-circle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>',
'undo' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>',
'save' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>',
'spinner' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="2" x2="12" y2="6"></line><line x1="12" y1="18" x2="12" y2="22"></line><line x1="4.93" y1="4.93" x2="7.76" y2="7.76"></line><line x1="16.24" y1="16.24" x2="19.07" y2="19.07"></line><line x1="2" y1="12" x2="6" y2="12"></line><line x1="18" y1="12" x2="22" y2="12"></line><line x1="4.93" y1="19.07" x2="7.76" y2="16.24"></line><line x1="16.24" y1="7.76" x2="19.07" y2="4.93"></line></svg>',
'sign-out-alt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>',
'exclamation-circle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>',
'check-double' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 6 13.5 14.5 8.5 9.5"></polyline><polyline points="16 6 7.5 14.5 2.5 9.5"></polyline></svg>',
'times' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>',
'lock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>',

'chart-pie' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"></path><path d="M22 12A10 10 0 0 0 12 2v10z"></path></svg>',
'history' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v5h5"></path><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"></path><path d="M12 7v5l4 2"></path></svg>',
'question-circle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
'envelope' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>',

'comment-dots' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path><circle cx="8" cy="11" r="1"></circle><circle cx="12" cy="11" r="1"></circle><circle cx="16" cy="11" r="1"></circle></svg>',
'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>',
'list-alt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="8" y1="10" x2="21" y2="10"></line><line x1="8" y1="14" x2="21" y2="14"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>',
'tags' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>',
'box-open' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>',

'sms' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path><line x1="8" y1="9" x2="8" y2="9"></line><line x1="12" y1="9" x2="12" y2="9"></line><line x1="16" y1="9" x2="16" y2="9"></line></svg>',
'bell' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>',
'whatsapp' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.21 4.79 1.21 5.46 0 9.91-4.45 9.91-9.91C22.95 6.45 18.5 2 12.04 2zm0 18.15c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.2 8.2 0 0 1-1.26-4.38c0-4.54 3.7-8.23 8.24-8.23 4.54 0 8.23 3.7 8.23 8.24 0 4.54-3.69 8.23-8.23 8.23zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.42-.56-.42-.14 0-.31-.02-.47-.02-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.11-.22-.17-.47-.29z"/></svg>',

'bolt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>',
'calendar-alt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>',
'calendar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>',
'star' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>',
'ban' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>',

'sunrise' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 18a5 5 0 0 0-10 0"></path><line x1="12" y1="2" x2="12" y2="9"></line><line x1="4.22" y1="10.22" x2="5.64" y2="11.64"></line><line x1="1" y1="18" x2="3" y2="18"></line><line x1="21" y1="18" x2="23" y2="18"></line><line x1="18.36" y1="11.64" x2="19.78" y2="10.22"></line><line x1="23" y1="22" x2="1" y2="22"></line><polyline points="8 6 12 2 16 6"></polyline></svg>',
'coffee' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"></path><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path><line x1="6" y1="1" x2="6" y2="4"></line><line x1="10" y1="1" x2="10" y2="4"></line><line x1="14" y1="1" x2="14" y2="4"></line></svg>',
'sunset' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 18a5 5 0 0 0-10 0"></path><line x1="12" y1="9" x2="12" y2="2"></line><line x1="4.22" y1="10.22" x2="5.64" y2="11.64"></line><line x1="1" y1="18" x2="3" y2="18"></line><line x1="21" y1="18" x2="23" y2="18"></line><line x1="18.36" y1="11.64" x2="19.78" y2="10.22"></line><line x1="23" y1="22" x2="1" y2="22"></line><polyline points="16 5 12 9 8 5"></polyline></svg>',

'shield-alt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>',
'file-alt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',
'user-cog' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="7" r="4"></circle><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"></path><circle cx="18" cy="14" r="3"></circle><path d="M18 11v1.5l1 .5"></path></svg>',
'cube' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>',
'newspaper' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path><path d="M18 14h-8"></path><path d="M15 18h-5"></path><path d="M10 6h8v4h-8V6z"></path></svg>',
'bullhorn' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l18-5v12L3 14v-3z"></path><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path></svg>',
'chart-bar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"></line><line x1="18" y1="20" x2="18" y2="4"></line><line x1="6" y1="20" x2="6" y2="16"></line></svg>',
'rss' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11a9 9 0 0 1 9 9"></path><path d="M4 4a16 16 0 0 1 16 16"></path><circle cx="5" cy="19" r="1"></circle></svg>',
'lightbulb' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"></path><path d="M10 22h4"></path><path d="M15.09 14c.18-.98.65-1.74 1.41-2.5A4.65 4.65 0 0 0 18 8 6 6 0 0 0 6 8c0 1 .23 2.23 1.5 3.5A4.61 4.61 0 0 1 8.91 14"></path></svg>',
'gem' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 18 3 22 9 12 22 2 9 6 3"></polygon><path d="M11 3L8 9l4 13 4-13-3-6"></path><path d="M2 9h20"></path></svg>',
'calendar-plus' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line><line x1="12" y1="14" x2="12" y2="18"></line><line x1="10" y1="16" x2="14" y2="16"></line></svg>',
'graduation-cap' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>',

'brain' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.5 2A2.5 2.5 0 0 1 12 4.5v15a2.5 2.5 0 0 1-4.96.44 2.5 2.5 0 0 1-2.96-3.08 3 3 0 0 1-.34-5.58 2.5 2.5 0 0 1 1.32-4.24 2.5 2.5 0 0 1 1.98-3A2.5 2.5 0 0 1 9.5 2Z"></path><path d="M14.5 2A2.5 2.5 0 0 0 12 4.5v15a2.5 2.5 0 0 0 4.96.44 2.5 2.5 0 0 0 2.96-3.08 3 3 0 0 0 .34-5.58 2.5 2.5 0 0 0-1.32-4.24 2.5 2.5 0 0 0-1.98-3A2.5 2.5 0 0 0 14.5 2Z"></path></svg>',
'robot' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2"></rect><circle cx="12" cy="5" r="2"></circle><path d="M12 7v4"></path><line x1="8" y1="16" x2="8" y2="16"></line><line x1="16" y1="16" x2="16" y2="16"></line></svg>',
'microchip' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2" ry="2"></rect><rect x="9" y="9" width="6" height="6"></rect><line x1="9" y1="1" x2="9" y2="4"></line><line x1="15" y1="1" x2="15" y2="4"></line><line x1="9" y1="20" x2="9" y2="23"></line><line x1="15" y1="20" x2="15" y2="23"></line><line x1="20" y1="9" x2="23" y2="9"></line><line x1="20" y1="14" x2="23" y2="14"></line><line x1="1" y1="9" x2="4" y2="9"></line><line x1="1" y1="14" x2="4" y2="14"></line></svg>',
'code' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>',
'rocket' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"></path><path d="M12 15l-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"></path><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path></svg>',
'cloud' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"></path></svg>',
'palette' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5"></circle><circle cx="17.5" cy="10.5" r=".5"></circle><circle cx="8.5" cy="7.5" r=".5"></circle><circle cx="6.5" cy="12.5" r=".5"></circle><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path></svg>',
'chart-line' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"></path><path d="M7 14l4-4 4 4 5-5"></path></svg>',
'database' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>',
'tasks' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>',
'briefcase' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>',
'shopping-cart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
'link' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>',

'server' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>',
'plug' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-5"></path><path d="M9 7V2"></path><path d="M15 7V2"></path><path d="M6 13V8h12v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4z"></path></svg>',
'mobile-alt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>',
'building' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect><line x1="9" y1="22" x2="9" y2="2"></line><line x1="15" y1="22" x2="15" y2="2"></line><line x1="4" y1="12" x2="20" y2="12"></line></svg>',
'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',
'cogs' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>'
);

if (!function_exists('ccspmailer_icon')) {
function ccspmailer_icon($name)
{
global $ccspmailer_icons;
return isset($ccspmailer_icons[$name]) ? $ccspmailer_icons[$name] : '';
}
}

if (!function_exists('ccspmailer_resolve_pref_option_icon')) {
function ccspmailer_resolve_pref_option_icon($icon, $fallback_icon, $icon_map = array())
{
$icon_name = is_string($icon) ? trim($icon) : '';
if ($icon_name !== '' && !empty($icon_map[$icon_name])) {
return $icon_name;
}
return $fallback_icon;
}
}

if (!function_exists('ccspmailer_build_dynamic_pref_options')) {
function ccspmailer_build_dynamic_pref_options($items, $fallback_icon, $fallback_color = 'blue')
{
global $ccspmailer_icons;

$color_palette = array('blue', 'green', 'red', 'orange', 'purple', 'teal', 'amber', 'indigo');
$options = array();

if (!is_array($items)) {
return $options;
}

foreach ($items as $index => $item) {
if (!is_array($item)) {
continue;
}

$slug = isset($item['slug']) ? sanitize_key($item['slug']) : '';
$display_name = isset($item['display_name']) ? sanitize_text_field($item['display_name']) : '';

if ($slug === '' && $display_name !== '') {
$slug = sanitize_title($display_name);
}

if ($slug === '' || $display_name === '') {
continue;
}

$icon = isset($item['icon']) ? sanitize_key($item['icon']) : '';
$resolved_icon = ccspmailer_resolve_pref_option_icon($icon, $fallback_icon, $ccspmailer_icons);

$color = isset($item['color']) ? sanitize_key($item['color']) : '';
if (!in_array($color, $color_palette, true)) {
$color = $color_palette[$index % count($color_palette)];
}

$description = isset($item['description']) ? sanitize_textarea_field($item['description']) : '';
$status = isset($item['status']) ? sanitize_key($item['status']) : '';
$enabled_flag = isset($item['enabled']) ? (bool) $item['enabled'] : true;
$locked = !empty($item['locked']) || !empty($item['default']) || !empty($item['essential']);

if ($status === 'disabled' && !$locked) {
continue;
}

if ($status !== '' && $status === 'disabled' && $locked) {
$enabled_flag = true;
}

if ($status === '' && !$enabled_flag && !$locked) {
continue;
}

$options[$slug] = array(
'label' => $display_name,
'icon' => $resolved_icon,
'desc' => $description,
'color' => $color,
'locked' => $locked,
'enabled' => $enabled_flag,
);
}

return $options;
}
}

$ccspmailer_default_email_categories = array(

array(
'slug' => 'security_alerts',
'display_name' => 'Security Alerts',
'description' => 'Account security notices',
'icon' => 'shield-alt',
'color' => 'amber',
'status' => 'enabled',
'locked' => true
),
array(
'slug' => 'billing',
'display_name' => 'Billing Notifications',
'description' => 'Invoices and payment receipts',
'icon' => 'file-alt',
'color' => 'amber',
'status' => 'enabled',
'locked' => true
),
array(
'slug' => 'account',
'display_name' => 'Account Updates',
'description' => 'Login and account changes',
'icon' => 'user-cog',
'color' => 'amber',
'status' => 'enabled',
'locked' => true
),
array(
'slug' => 'product_updates',
'display_name' => 'Product Updates',
'description' => 'Notifications about new features and releases',
'icon' => 'cube',
'color' => 'blue',
'status' => 'enabled'
),
array(
'slug' => 'newsletter',
'display_name' => 'Newsletter',
'description' => 'Weekly curated content',
'icon' => 'newspaper',
'color' => 'orange',
'status' => 'enabled'
),
array(
'slug' => 'marketing',
'display_name' => 'Marketing',
'description' => 'Special promotions and offers',
'icon' => 'bullhorn',
'color' => 'red',
'status' => 'enabled'
),
);

$ccspmailer_default_topics = array(
array(
'slug' => 'ai',
'display_name' => 'Artificial Intelligence',
'description' => 'AI and machine learning',
'icon' => 'brain',
'color' => 'purple',
'status' => 'enabled'
),
array(
'slug' => 'automation',
'display_name' => 'Automation',
'description' => 'Workflow and process automation',
'icon' => 'robot',
'color' => 'orange',
'status' => 'enabled'
),
array(
'slug' => 'technology',
'display_name' => 'Technology',
'description' => 'General technology updates',
'icon' => 'microchip',
'color' => 'blue',
'status' => 'enabled'
),
);

$ccspmailer_default_products = array(
array(
'slug' => 'core_platform',
'display_name' => 'Core Platform',
'description' => 'Main product features',
'icon' => 'server',
'color' => 'blue',
'status' => 'enabled'
),
array(
'slug' => 'analytics',
'display_name' => 'Analytics',
'description' => 'Insights and reporting',
'icon' => 'chart-pie',
'color' => 'purple',
'status' => 'enabled'
),
array(
'slug' => 'security',
'display_name' => 'Security',
'description' => 'Security and compliance tools',
'icon' => 'shield-alt',
'color' => 'amber',
'status' => 'enabled'
),
);

$ccspmailer_db = class_exists('CCSP_Mailer_Database') ? new CCSP_Mailer_Database() : null;

$ccspmailer_dynamic_pref_options = array(
'email_categories' => array(),
'topics_interests' => array(),
'product_interests' => array(),
);

if ($ccspmailer_db) {
$ccspmailer_dynamic_pref_options['email_categories'] = ccspmailer_build_dynamic_pref_options(
$ccspmailer_db->get_setting_op('userperf_email_categories', $ccspmailer_default_email_categories),
'list-alt',
'blue'
);

$ccspmailer_dynamic_pref_options['topics_interests'] = ccspmailer_build_dynamic_pref_options(
$ccspmailer_db->get_setting_op('userperf_topic_interests', $ccspmailer_default_topics),
'tags',
'purple'
);

$ccspmailer_dynamic_pref_options['product_interests'] = ccspmailer_build_dynamic_pref_options(
$ccspmailer_db->get_setting_op('userperf_product_interests', $ccspmailer_default_products),
'box-open',
'teal'
);
} else {
$ccspmailer_dynamic_pref_options['email_categories'] = ccspmailer_build_dynamic_pref_options($ccspmailer_default_email_categories, 'list-alt', 'blue');
$ccspmailer_dynamic_pref_options['topics_interests'] = ccspmailer_build_dynamic_pref_options($ccspmailer_default_topics, 'tags', 'purple');
$ccspmailer_dynamic_pref_options['product_interests'] = ccspmailer_build_dynamic_pref_options($ccspmailer_default_products, 'box-open', 'teal');
}

$pref_schema = array(

'ccspmailer_communication_channels' => array(
'icon' => 'comment-dots',
'title' => __('Communication Channels', 'ccsp-mailer'),
'description' => __('Choose how you want to hear from us.', 'ccsp-mailer'),
'type' => 'channel_card',
'options' => array(
'email' => array('label' => 'Email', 'icon' => 'envelope', 'desc' => 'Receive updates via email', 'color' => 'blue'),
'sms' => array('label' => 'SMS', 'icon' => 'sms', 'desc' => 'Text alerts to your phone', 'color' => 'green'),
'push' => array('label' => 'Push', 'icon' => 'bell', 'desc' => 'Browser & app notifications', 'color' => 'orange'),
'whatsapp' => array('label' => 'WhatsApp', 'icon' => 'whatsapp', 'desc' => 'Messages via WhatsApp', 'color' => 'teal'),
),
),

'ccspmailer_email_frequency' => array(
'icon' => 'clock',
'title' => __('Email Frequency', 'ccsp-mailer'),
'description' => __('How often would you like to receive emails?', 'ccsp-mailer'),
'type' => 'radio',
'options' => array(
'immediate' => array('label' => 'Immediate', 'icon' => 'bolt', 'desc' => 'As events happen', 'color' => 'amber'),
'daily' => array('label' => 'Daily Digest', 'icon' => 'sun', 'desc' => 'A summary every day', 'color' => 'orange'),
'weekly' => array('label' => 'Weekly Digest', 'icon' => 'calendar-alt', 'desc' => 'A roundup once a week', 'color' => 'blue'),
'biweekly' => array('label' => 'Bi-Weekly', 'icon' => 'calendar', 'desc' => 'Every two weeks', 'color' => 'teal'),
'monthly' => array('label' => 'Monthly', 'icon' => 'calendar', 'desc' => 'A digest once a month', 'color' => 'indigo'),
'quarterly' => array('label' => 'Quarterly', 'icon' => 'calendar', 'desc' => 'Every three months', 'color' => 'purple'),
'major' => array('label' => 'Major Events', 'icon' => 'star', 'desc' => 'Only major announcements', 'color' => 'green'),
'never' => array('label' => 'Never', 'icon' => 'ban', 'desc' => 'Pause all recurring emails', 'color' => 'red'),
),
),

'ccspmailer_email_time' => array(
'icon' => 'clock',
'title' => __('Email Delivery Time', 'ccsp-mailer'),
'description' => __('Choose your preferred time to receive scheduled emails.', 'ccsp-mailer'),
'type' => 'radio_time',
'options' => array(
'morning' => array('label' => 'Morning', 'icon' => 'sunrise', 'time' => '08:00 AM', 'color' => 'amber'),
'afternoon' => array('label' => 'Afternoon', 'icon' => 'coffee', 'time' => '01:00 PM', 'color' => 'orange'),
'evening' => array('label' => 'Evening', 'icon' => 'sunset', 'time' => '06:00 PM', 'color' => 'indigo'),
'custom' => array('label' => 'Custom', 'icon' => 'sliders-h', 'time' => '', 'color' => 'blue'),
),
),

'ccspmailer_email_categories' => array(
'icon' => 'list-alt',
'title' => __('Email Categories', 'ccsp-mailer'),
'description' => __('Select the types of emails you wish to receive.', 'ccsp-mailer'),
'type' => 'category_list',
'options' => $ccspmailer_dynamic_pref_options['email_categories'],
),

'ccspmailer_topics_of_interest' => array(
'icon' => 'tags',
'title' => __('Topics of Interest', 'ccsp-mailer'),
'description' => __('Pick topics that matter to you.', 'ccsp-mailer'),
'type' => 'topic_card',
'options' => $ccspmailer_dynamic_pref_options['topics_interests'],
),

'ccspmailer_product_interests' => array(
'icon' => 'box-open',
'title' => __('Product Interests', 'ccsp-mailer'),
'description' => __('Tell us which products you care about.', 'ccsp-mailer'),
'type' => 'card',
'options' => $ccspmailer_dynamic_pref_options['product_interests'],
),
);

get_header();

wp_localize_script(
'ccspmailer-managepreference_page',
'ccspmailerManagePrefs',
array(
'ajaxUrl' => admin_url('admin-ajax.php'),
'icons' => array(
'check-circle' => ccspmailer_icon('check-circle'),
'exclamation-circle' => ccspmailer_icon('exclamation-circle'),
'spinner' => ccspmailer_icon('spinner'),
'times' => ccspmailer_icon('times'),
'check-double' => ccspmailer_icon('check-double'),
'moon' => ccspmailer_icon('moon'),
'adjust' => ccspmailer_icon('adjust'),
'sun' => ccspmailer_icon('sun'),
),
'labels' => array(
'processing' => __('Processing...', 'ccsp-mailer'),
'deselectAll' => __('Deselect All', 'ccsp-mailer'),
'selectAll' => __('Select All', 'ccsp-mailer'),
),
'successMessage' => isset($success_message) ? $success_message : '',
'rateLimitMessage' => isset($rate_limit_message) ? $rate_limit_message : '',
)
);

?>

<div class="ccspmailer-pref-page" data-ccspmailer-theme="auto">

<!-- Toast Notification -->
<div id="ccspmailer-toast" role="status" aria-live="polite">
<span class="ccspmailer-toast-icon"><?php echo ccspmailer_icon('check-circle'); ?></span>
<span class="ccspmailer-toast-msg"></span>
</div>

<div class="ccspmailer-pref-container">

<!-- ===== HEADER ===== -->
<div class="ccspmailer-pref-header">
<div class="ccspmailer-pref-header-info">
<div class="ccspmailer-pref-header-icon">
<?php echo ccspmailer_icon('sliders-h'); ?>
</div>
<div class="ccspmailer-pref-header-text">
<h1>
<?php esc_html_e('Manage Preferences', 'ccsp-mailer'); ?>
<?php if ($is_verified): ?>
<span class="ccspmailer-verify-badge verified">
<?php echo ccspmailer_icon('check-circle'); ?>
<?php esc_html_e('Verified', 'ccsp-mailer'); ?>
</span>
<?php else: ?>
<span class="ccspmailer-verify-badge unverified">
<?php echo ccspmailer_icon('exclamation-triangle'); ?>
<?php esc_html_e('Unverified', 'ccsp-mailer'); ?>
</span>
<?php endif; ?>
</h1>
<p>
<?php esc_html_e('Adjust your settings for', 'ccsp-mailer'); ?>
<strong><?php echo esc_html($masked_email); ?></strong>
</p>
</div>
</div>
<button type="button" class="ccspmailer-theme-toggle" id="ccspmailer-theme-toggle"
aria-label="Toggle dark mode">
<?php echo ccspmailer_icon('moon'); ?>
</button>
</div>

<!-- ===== TWO-COLUMN LAYOUT ===== -->
<div class="ccspmailer-pref-layout">

<!-- ===== MAIN COLUMN ===== -->
<div class="ccspmailer-pref-main">

<form id="ccspmailer-pref-form" novalidate>

<!-- Security Hidden Fields -->
<input type="hidden" name="ccspmailer_uid" value="<?php echo esc_attr($uid); ?>">
<input type="hidden" name="ccspmailer_token" value="<?php echo esc_attr($token); ?>">
<input type="hidden" name="ccspmailer_nonce" value="<?php echo esc_attr($pref_nonce); ?>">
<input type="text" name="ccspmailer_hp_website" class="ccspmailer-hp" tabindex="-1"
autocomplete="off" aria-hidden="true">
<input type="hidden" name="ccspmailer_form_loaded_at" id="ccspmailer-form-loaded-at"
value="<?php echo esc_attr(time()); ?>">

<?php
$saved_prefs = isset($user_prefs) ? (array) $user_prefs : [];
$has_saved_prefs = !empty($user_prefs);

foreach ($pref_schema as $field_key => $section) {
$current_val = isset($saved_prefs[$field_key]) ? $saved_prefs[$field_key] : '';
$is_multi = in_array($section['type'], array('channel_card', 'category_list', 'topic_card', 'card'), true);
if ($is_multi && !is_array($current_val)) {
$current_val = $current_val ? array($current_val) : array();
}

$show_select_all = in_array($section['type'], array('category_list', 'topic_card', 'card'));
?>
<div class="ccspmailer-pref-section">
<div class="ccspmailer-section-head">
<div class="ccspmailer-section-icon">
<?php echo ccspmailer_icon($section['icon']); ?>
</div>
<h2 class="ccspmailer-section-title"><?php echo esc_html($section['title']); ?></h2>
<?php if ($show_select_all): ?>
<button type="button" class="ccspmailer-select-all-btn"
data-target="<?php echo esc_attr($field_key); ?>">
<?php echo ccspmailer_icon('check-double'); ?>
<?php esc_html_e('Select All', 'ccsp-mailer'); ?>
</button>
<?php endif; ?>
</div>
<p class="ccspmailer-section-desc"><?php echo esc_html($section['description']); ?></p>

<?php if ($section['type'] === 'channel_card' || $section['type'] === 'topic_card'): ?>
<!-- Vibrant Cards (Channels & Topics) -->
<div class="ccspmailer-vibrant-grid">
<?php foreach ($section['options'] as $opt_key => $opt_data):
$input_id = "ccspmailer_{$field_key}_{$opt_key}";
$color = isset($opt_data['color']) ? $opt_data['color'] : 'blue';

$is_checked = !$has_saved_prefs ? true : in_array($opt_key, $current_val);
$checked_attr = $is_checked ? 'checked' : '';
?>
<label class="ccspmailer-vibrant-card" for="<?php echo esc_attr($input_id); ?>"
data-color="<?php echo esc_attr($color); ?>">
<input type="checkbox" id="<?php echo esc_attr($input_id); ?>"
name="<?php echo esc_attr($field_key); ?>[]"
value="<?php echo esc_attr($opt_key); ?>" <?php echo $checked_attr; ?>>
<div class="ccspmailer-vibrant-icon"><?php echo ccspmailer_icon($opt_data['icon']); ?>
</div>
<div class="ccspmailer-vibrant-info">
<span
class="ccspmailer-vibrant-label"><?php echo esc_html($opt_data['label']); ?></span>
<?php if (!empty($opt_data['desc'])): ?>
<span
class="ccspmailer-vibrant-desc"><?php echo esc_html($opt_data['desc']); ?></span>
<?php endif; ?>
</div>
<div class="ccspmailer-vibrant-check"><?php echo ccspmailer_icon('check'); ?></div>
</label>
<?php endforeach; ?>
</div>

<?php elseif ($section['type'] === 'radio'): ?>
<!-- Email Frequency -->
<div class="ccspmailer-freq-grid">
<?php foreach ($section['options'] as $opt_key => $opt_data):
$input_id = "ccspmailer_{$field_key}_{$opt_key}";
$color = isset($opt_data['color']) ? $opt_data['color'] : 'blue';

if ($has_saved_prefs && !empty($current_val)) {
$is_checked = ($current_val === $opt_key);
} else {
$is_checked = ($opt_key === 'weekly');
}
$checked_attr = $is_checked ? 'checked' : '';
?>
<label class="ccspmailer-freq-item" for="<?php echo esc_attr($input_id); ?>"
data-color="<?php echo esc_attr($color); ?>">
<input type="radio" id="<?php echo esc_attr($input_id); ?>"
name="<?php echo esc_attr($field_key); ?>" value="<?php echo esc_attr($opt_key); ?>"
<?php echo $checked_attr; ?>>
<div class="ccspmailer-freq-icon"><?php echo ccspmailer_icon($opt_data['icon']); ?>
</div>
<span class="ccspmailer-freq-label"><?php echo esc_html($opt_data['label']); ?></span>
<span class="ccspmailer-freq-desc"><?php echo esc_html($opt_data['desc']); ?></span>
</label>
<?php endforeach; ?>
</div>

<?php elseif ($section['type'] === 'radio_time'): ?>
<!-- ===== NEW: Email Delivery Time ===== -->
<div class="ccspmailer-time-grid">
<?php foreach ($section['options'] as $opt_key => $opt_data):
$input_id = "ccspmailer_{$field_key}_{$opt_key}";
$color = isset($opt_data['color']) ? $opt_data['color'] : 'blue';
$is_custom = ($opt_key === 'custom');

if ($has_saved_prefs && !empty($current_val)) {
$is_checked = ($current_val === $opt_key);
} else {
$is_checked = ($opt_key === 'morning');
}
$checked_attr = $is_checked ? 'checked' : '';

$saved_custom_time = isset($saved_prefs['ccspmailer_custom_email_time']) ? $saved_prefs['ccspmailer_custom_email_time'] : '08:00';
?>
<label class="ccspmailer-time-item <?php echo $is_custom ? 'custom' : ''; ?>"
for="<?php echo esc_attr($input_id); ?>" data-color="<?php echo esc_attr($color); ?>">
<input type="radio" id="<?php echo esc_attr($input_id); ?>"
name="<?php echo esc_attr($field_key); ?>" value="<?php echo esc_attr($opt_key); ?>"
<?php echo $checked_attr; ?>>
<div class="ccspmailer-time-icon-wrap"><?php echo ccspmailer_icon($opt_data['icon']); ?>
</div>
<span class="ccspmailer-time-label"><?php echo esc_html($opt_data['label']); ?></span>
<?php if (!empty($opt_data['time'])): ?>
<span class="ccspmailer-time-value"><?php echo esc_html($opt_data['time']); ?></span>
<?php else: ?>
<span
class="ccspmailer-time-value ccspmailer-time-custom-label"><?php esc_html_e('Pick a time', 'ccsp-mailer'); ?></span>
<?php endif; ?>
<div class="ccspmailer-time-check"><?php echo ccspmailer_icon('check'); ?></div>
<?php if ($is_custom): ?>
<div class="ccspmailer-custom-time-wrapper">
<input type="time" class="ccspmailer-custom-time-input"
name="ccspmailer_custom_email_time"
value="<?php echo esc_attr($saved_custom_time); ?>"
aria-label="<?php esc_attr_e('Custom email delivery time', 'ccsp-mailer'); ?>">
</div>
<?php endif; ?>
</label>
<?php endforeach; ?>
</div>

<?php elseif ($section['type'] === 'category_list'): ?>
<!-- Email Categories -->
<div class="ccspmailer-cat-list">
<?php foreach ($section['options'] as $opt_key => $opt_data):
$input_id = "ccspmailer_{$field_key}_{$opt_key}";
$is_locked = !empty($opt_data['locked']);
$color = $is_locked ? 'amber' : (isset($opt_data['color']) ? $opt_data['color'] : 'blue');

if ($is_locked) {
$is_checked = true;
} else {
$is_checked = !$has_saved_prefs ? true : in_array($opt_key, $current_val);
}

$checked_attr = $is_checked ? 'checked' : '';
$locked_attr = $is_locked ? 'disabled' : '';
$locked_class = $is_locked ? 'locked' : '';
?>
<label class="ccspmailer-cat-item <?php echo $locked_class; ?>"
for="<?php echo esc_attr($input_id); ?>" data-color="<?php echo esc_attr($color); ?>">
<input type="checkbox" id="<?php echo esc_attr($input_id); ?>"
name="<?php echo esc_attr($field_key); ?>[]"
value="<?php echo esc_attr($opt_key); ?>" <?php echo $checked_attr; ?> <?php echo $locked_attr; ?>>
<div class="ccspmailer-cat-checkbox"><?php echo ccspmailer_icon('check'); ?></div>
<i class="ccspmailer-cat-icon"><?php echo ccspmailer_icon($opt_data['icon']); ?></i>
<div class="ccspmailer-cat-text">
<span
class="ccspmailer-cat-label"><?php echo esc_html($opt_data['label']); ?></span>
<?php if (!empty($opt_data['desc'])): ?>
<span class="ccspmailer-cat-desc"><?php echo esc_html($opt_data['desc']); ?></span>
<?php endif; ?>
</div>
<?php if ($is_locked): ?>
<span class="ccspmailer-lock-badge"><?php echo ccspmailer_icon('lock'); ?>
<?php esc_html_e('Essential', 'ccsp-mailer'); ?></span>
<?php endif; ?>
</label>
<?php endforeach; ?>
</div>

<?php elseif ($section['type'] === 'card'): ?>
<!-- Product Interests -->
<div class="ccspmailer-prod-grid">
<?php foreach ($section['options'] as $opt_key => $opt_data):
$input_id = "ccspmailer_{$field_key}_{$opt_key}";
$color = isset($opt_data['color']) ? $opt_data['color'] : 'blue';

$is_checked = !$has_saved_prefs ? true : in_array($opt_key, $current_val);
$checked_attr = $is_checked ? 'checked' : '';
?>
<label class="ccspmailer-prod-item" for="<?php echo esc_attr($input_id); ?>"
data-color="<?php echo esc_attr($color); ?>">
<input type="checkbox" id="<?php echo esc_attr($input_id); ?>"
name="<?php echo esc_attr($field_key); ?>[]"
value="<?php echo esc_attr($opt_key); ?>" <?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo $checked_attr; ?>>
<div class="ccspmailer-prod-check"><?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon('check'); ?></div>
<div class="ccspmailer-prod-icon"><?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon($opt_data['icon']); ?>
</div>
<span class="ccspmailer-prod-label"><?php echo esc_html($opt_data['label']); ?></span>
<span class="ccspmailer-prod-desc"><?php echo esc_html($opt_data['desc']); ?></span>
</label>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php } ?>

<!-- ===== ACTION BAR ===== -->
<div class="ccspmailer-action-bar">
<div class="ccspmailer-action-info">
<i><?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon('info-circle'); ?></i>
<span><?php esc_html_e('Changes are saved securely to your account.', 'ccsp-mailer'); ?></span>
</div>
<div class="ccspmailer-action-buttons">
<button type="button" class="ccspmailer-btn ccspmailer-btn-secondary"
id="ccspmailer-reset-btn">
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon('undo'); ?>
<span
class="ccspmailer-btn-label"><?php esc_html_e('Reset Changes', 'ccsp-mailer'); ?></span>
</button>
<button type="submit" class="ccspmailer-btn ccspmailer-btn-primary"
id="ccspmailer-save-btn">
<span class="ccspmailer-btn-spinner"><?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon('spinner'); ?></span>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon('save'); ?>
<span
class="ccspmailer-btn-label"><?php esc_html_e('Save Preferences', 'ccsp-mailer'); ?></span>
</button>
</div>
</div>

</form>

<!-- Unsubscribe All -->
<div class="ccspmailer-unsubscribe-box" style="display: none;">
<button type="button" class="ccspmailer-btn-unsubscribe" id="ccspmailer-unsubscribe-all-btn">
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon('sign-out-alt');
?>
<?php esc_html_e('Unsubscribe From All Emails', 'ccsp-mailer'); ?>
</button>
</div>

</div>

<!-- ===== SIDEBAR ===== -->
<aside class="ccspmailer-pref-sidebar">

<!-- Preference Summary Card -->
<div class="ccspmailer-sidebar-card">
<h3 class="ccspmailer-sidebar-title">
<i><?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon('chart-pie');
?></i>
<?php esc_html_e('Preference Summary', 'ccsp-mailer'); ?>
</h3>
<ul class="ccspmailer-summary-list">
<li class="ccspmailer-summary-row">
<span><?php esc_html_e('Channels Active', 'ccsp-mailer'); ?></span>
<span id="ccspmailer-sum-channels">0</span>
</li>
<li class="ccspmailer-summary-row">
<span><?php esc_html_e('Email Frequency', 'ccsp-mailer'); ?></span>
<span id="ccspmailer-sum-freq">—</span>
</li>
<li class="ccspmailer-summary-row">
<span><?php esc_html_e('Delivery Time', 'ccsp-mailer'); ?></span>
<span id="ccspmailer-sum-time">—</span>
</li>
<li class="ccspmailer-summary-row">
<span><?php esc_html_e('Categories Selected', 'ccsp-mailer'); ?></span>
<span id="ccspmailer-sum-cats">0</span>
</li>
<li class="ccspmailer-summary-row">
<span><?php esc_html_e('Topics Selected', 'ccsp-mailer'); ?></span>
<span id="ccspmailer-sum-topics">0</span>
</li>
<li class="ccspmailer-summary-row">
<span><?php esc_html_e('Products Selected', 'ccsp-mailer'); ?></span>
<span id="ccspmailer-sum-prods">0</span>
</li>
</ul>
<div class="ccspmailer-summary-bar">
<div class="ccspmailer-summary-bar-fill" id="ccspmailer-sum-bar"></div>
</div>
</div>

<!-- Activity History Card -->
<div class="ccspmailer-sidebar-card">
<h3 class="ccspmailer-sidebar-title">

<i><?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon('history');
?></i>
<?php esc_html_e('Activity History', 'ccsp-mailer'); ?>
</h3>
<?php if (!empty($activity_history)): ?>
<ul class="ccspmailer-history-list">
<?php foreach ($activity_history as $item):
$action = isset($item['action']) ? $item['action'] : '';
$time = isset($item['time']) ? $item['time'] : '';
?>
<li class="ccspmailer-history-item">
<div>
<?php echo esc_html($action); ?>
<span class="ccspmailer-history-time"><?php echo esc_html($time); ?></span>
</div>
</li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<p class="ccspmailer-history-empty">
<?php esc_html_e( 'No recent activity yet.', 'ccsp-mailer' ); ?>
</p>
<?php endif; ?>
</div>

<!-- Help Card -->
<div class="ccspmailer-sidebar-card">
<h3 class="ccspmailer-sidebar-title">
<i>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon( 'question-circle' );
?>
</i>
<?php esc_html_e( 'Need Help?', 'ccsp-mailer' ); ?>
</h3>
<p class="ccspmailer-help-text">
<?php esc_html_e( 'Having trouble managing your preferences? Our support team is here to help.', 'ccsp-mailer' ); ?>
</p>
<a href="<?php echo esc_url( $support_contact_url ); ?>" class="ccspmailer-help-link">
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG icon markup.
echo ccspmailer_icon( 'envelope' );
?>
<?php esc_html_e( 'Contact Support', 'ccsp-mailer' ); ?>
</a>
</div>

</aside>

</div>
</div>
</div>

<?php

// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

get_footer();