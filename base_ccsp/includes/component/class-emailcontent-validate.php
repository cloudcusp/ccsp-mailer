<?php

if (!defined('ABSPATH')) { exit; }

if ( ! class_exists( 'CCSPMailer_Email_Content_Validator' ) ) {

class CCSPMailer_Email_Content_Validator {

const NODE_ELEMENT = 1;
const NODE_TEXT = 3;
const NODE_COMMENT = 8;
const NODE_PI = 7;

private static function config() {

$defaults = array(

'tags_strict' => array(

'html', 'head', 'body', 'title', 'style',

'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'colgroup', 'col',

'ul', 'ol', 'li', 'dl', 'dt', 'dd',

'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span', 'blockquote', 'center',

'a', 'img', 'br', 'hr',
'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'sub', 'sup', 'small', 'big', 'nobr',

'font',

'pre', 'code',
),

'tags_normal_extra' => array(

'meta',

'header', 'footer', 'section', 'article', 'aside', 'nav', 'main',

'figure', 'figcaption', 'picture', 'source',

'map', 'area',

'del', 'ins', 'abbr', 'cite', 'q', 'dfn', 'kbd', 'samp', 'var', 'tt', 'mark', 'wbr',

'o:p',
),

'tags_never_allowed' => array(
'script' => '<script> tags are arbitrary JavaScript and are never allowed in email content',
'iframe' => '<iframe> is arbitrary embedded content and is never allowed in email content (email clients strip it)',
'object' => '<object> is arbitrary embedded content and is never allowed in email content',
'embed' => '<embed> is arbitrary embedded content and is never allowed in email content',
'applet' => '<applet> (Java) is arbitrary code and is never allowed in email content',
'form' => '<form> does not work in email clients (Gmail/Outlook strip it) and is not allowed',
'input' => '<input> form controls do not work in email clients and are not allowed',
'select' => '<select> form controls do not work in email clients and are not allowed',
'option' => '<option> form controls do not work in email clients and are not allowed',
'optgroup' => '<optgroup> form controls do not work in email clients and are not allowed',
'textarea' => '<textarea> form controls do not work in email clients and are not allowed',
'button' => '<button> form controls do not work in email clients and are not allowed',
'label' => '<label> form controls do not work in email clients and are not allowed',
'link' => '<link> (external stylesheets) is not allowed — email clients strip it and it can hijack rendering',
'base' => '<base> can silently hijack every relative URL in the email and is not allowed',
'svg' => 'inline <svg> is stripped by Gmail/Outlook and is a known script carrier — not allowed',
'math' => 'inline <math> (MathML) is a known XSS vector and is never allowed in email content',
'video' => '<video> does not work in email clients and is not allowed',
'audio' => '<audio> does not work in email clients and is not allowed',
'frame' => '<frame> is not allowed in email content',
'frameset' => '<frameset> is not allowed in email content',
'noframes' => '<noframes> is not allowed in email content',
'noscript' => '<noscript> is not allowed in email content',
'template' => '<template> is not allowed in email content',
),

'attrs_global' => array(

'style', 'class', 'id', 'title', 'dir', 'lang',

'align', 'valign', 'width', 'height', 'bgcolor', 'background',
'border', 'cellpadding', 'cellspacing', 'colspan', 'rowspan',
'nowrap', 'color', 'face', 'size', 'char', 'charoff', 'noshade',

'scope', 'headers', 'abbr', 'start', 'type', 'value', 'name',
'span', 'cite', 'datetime',

'href', 'target', 'rel', 'alt', 'src', 'usemap', 'hspace', 'vspace',
),

'attrs_per_tag' => array(
'style' => array( 'type', 'media' ),
'meta' => array( 'charset', 'name', 'content', 'http-equiv' ),
'html' => array( 'xmlns', 'xmlns:v', 'xmlns:o', 'xml:lang' ),
'map' => array( 'name' ),
'area' => array( 'shape', 'coords' ),
'source' => array( 'srcset', 'media', 'sizes' ),
'table' => array( 'rules', 'frame', 'summary' ),
'ol' => array( 'reversed' ),
),

'attrs_normal_extra' => array(
'role', 'tabindex', 'loading',
),

'attr_patterns_normal' => array(
'~^data-~i',
'~^aria-~i',
'~^xmlns~i',
),

'url_attrs' => array(
'href', 'src', 'background', 'poster', 'longdesc', 'usemap',
'cite', 'action', 'formaction', 'data', 'srcset',
),

'url_schemes_normal' => array( 'http', 'https', 'mailto', 'tel', 'cid' ),
'url_schemes_strict' => array( 'http', 'https', 'mailto' ),

'data_uri_images' => '~^data:image/(?:png|jpe?g|gif|webp|bmp)~i',

'blocked_code_patterns' => array(
array(
'pattern' => '~<\?(?:php\b|[a-z=]|\s*[a-z=])~i',
'label' => 'PHP / server-side code (<?php … ?>)',
),
array(
'pattern' => '~<%(?:[@=!#-]|[a-z]|\s*[a-z])~i',
'label' => 'ASP / JSP server-side code (<% … %>)',
),
array(
'pattern' => '~<\s*/?\s*script\b~i',
'label' => 'JavaScript <script> tag',
),
),

'css_blocked' => array(
array(
'pattern' => '~expression\s*\(~i',
'label' => 'IE CSS expression() — script execution',
),
array(
'pattern' => '~behaviou?r\s*:~i',
'label' => 'IE behavior: — script attachment',
),
array(
'pattern' => '~-moz-binding~i',
'label' => '-moz-binding — script attachment',
),
array(
'pattern' => '~@import~i',
'label' => '@import — external stylesheet loading',
),
array(
'pattern' => '~(?:javascript|vbscript|livescript|mocha)\s*:~i',
'label' => 'script URL scheme (javascript:/vbscript:/…) inside CSS',
),
),

'css_blocked_values' => array(
array(
'pattern' => '~position\s*:\s*(?:absolute|fixed|sticky)~i',
'label' => 'position:absolute/fixed/sticky — phishing-overlay risk, not supported by email clients',
),
),

'css_props_strict' => array(

'background', 'background-color', 'background-image', 'background-position',
'background-repeat', 'background-size',

'color', 'font-family', 'font-size', 'font-style', 'font-variant', 'font-weight',
'line-height', 'letter-spacing', 'word-spacing', 'word-break', 'word-wrap',
'overflow-wrap', 'white-space', 'text-align', 'text-decoration', 'text-indent',
'text-transform', 'text-shadow', 'direction',

'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
'border-width', 'border-style', 'border-color', 'border-radius',
'border-collapse', 'border-spacing',
'width', 'min-width', 'max-width', 'height', 'min-height', 'max-height',

'table-layout', 'empty-cells', 'caption-side',

'list-style', 'list-style-type', 'list-style-position',

'display', 'visibility', 'float', 'clear', 'vertical-align',
),

'css_props_normal_extra' => array(
'opacity', 'filter', 'box-shadow', 'text-overflow', 'cursor', 'box-sizing',
'overflow', 'overflow-x', 'overflow-y',

'outline', 'outline-width', 'outline-style', 'outline-color', 'outline-offset',
'position', 'top', 'right', 'bottom', 'left', 'z-index',
'transform', 'transition',
'animation',
'background-clip', 'background-origin', 'background-attachment',
'font-stretch', 'hyphens',
'src',

'object-fit',
'align-items',
'justify-content',
),

'allow_mso_props' => true,
'allow_custom_properties' => true,
'allow_vendor_prefixes' => true,

'max_issues' => 10,
);

$filters = array(
'tags_strict' => 'ccspmailer_email_validator_tags_strict',
'tags_normal_extra' => 'ccspmailer_email_validator_tags_normal_extra',
'tags_never_allowed' => 'ccspmailer_email_validator_tags_never_allowed',
'attrs_global' => 'ccspmailer_email_validator_attrs_global',
'attrs_per_tag' => 'ccspmailer_email_validator_attrs_per_tag',
'attrs_normal_extra' => 'ccspmailer_email_validator_attrs_normal_extra',
'attr_patterns_normal' => 'ccspmailer_email_validator_attr_patterns_normal',
'url_attrs' => 'ccspmailer_email_validator_url_attrs',
'url_schemes_normal' => 'ccspmailer_email_validator_url_schemes_normal',
'url_schemes_strict' => 'ccspmailer_email_validator_url_schemes_strict',
'data_uri_images' => 'ccspmailer_email_validator_data_uri_images',
'blocked_code_patterns' => 'ccspmailer_email_validator_blocked_code_patterns',
'css_blocked' => 'ccspmailer_email_validator_css_blocked',
'css_blocked_values' => 'ccspmailer_email_validator_css_blocked_values',
'css_props_strict' => 'ccspmailer_email_validator_css_props_strict',
'css_props_normal_extra' => 'ccspmailer_email_validator_css_props_normal_extra',
'max_issues' => 'ccspmailer_email_validator_max_issues',
);
foreach ( $filters as $key => $tag ) {
$defaults[ $key ] = self::filter( $tag, $defaults[ $key ] );
}

$defaults['allow_mso_props'] = (bool) self::filter( 'ccspmailer_email_validator_allow_mso_props', $defaults['allow_mso_props'] );
$defaults['allow_custom_properties'] = (bool) self::filter( 'ccspmailer_email_validator_allow_custom_properties', $defaults['allow_custom_properties'] );
$defaults['allow_vendor_prefixes'] = (bool) self::filter( 'ccspmailer_email_validator_allow_vendor_prefixes', $defaults['allow_vendor_prefixes'] );

$config = self::filter( 'ccspmailer_email_validator_config', $defaults );

$config['_tags_strict_map'] = array_fill_keys( array_map( 'strtolower', array_values( (array) $config['tags_strict'] ) ), true );
$normal_tags = array_merge( (array) $config['tags_strict'], (array) $config['tags_normal_extra'] );
$config['_tags_normal_map'] = array_fill_keys( array_map( 'strtolower', array_values( $normal_tags ) ), true );
$config['_css_strict_map'] = array_fill_keys( array_map( 'strtolower', array_values( (array) $config['css_props_strict'] ) ), true );
$normal_props = array_merge( (array) $config['css_props_strict'], (array) $config['css_props_normal_extra'] );
$config['_css_normal_map'] = array_fill_keys( array_map( 'strtolower', array_values( $normal_props ) ), true );

return $config;
}

private static function filter( $tag, $value ) {
if ( function_exists( 'apply_filters' ) ) {
$filtered = apply_filters( $tag, $value );
if ( is_array( $value ) && is_array( $filtered ) ) {
return $filtered;
}
if ( is_string( $value ) && is_string( $filtered ) ) {
return $filtered;
}
if ( is_int( $value ) && is_int( $filtered ) ) {
return $filtered;
}
if ( is_bool( $value ) && is_bool( $filtered ) ) {
return $filtered;
}
}
return $value;
}

private static function is_attr_allowed( $name, $tag, $mode, $config ) {
$n = strtolower( (string) $name );
$t = strtolower( (string) $tag );
if ( in_array( $n, (array) $config['attrs_global'], true ) ) {
return true;
}
$per_tag = ( isset( $config['attrs_per_tag'][ $t ] ) && is_array( $config['attrs_per_tag'][ $t ] ) )
? $config['attrs_per_tag'][ $t ]
: array();
if ( in_array( $n, $per_tag, true ) ) {
return true;
}
if ( 'normal' === $mode ) {
if ( in_array( $n, (array) $config['attrs_normal_extra'], true ) ) {
return true;
}
foreach ( (array) $config['attr_patterns_normal'] as $pattern ) {
if ( is_string( $pattern ) && 1 === preg_match( $pattern, $n ) ) {
return true;
}
}
}
return false;
}

private static function is_url_allowed( $value, $mode, $config ) {
$raw = trim( (string) $value );
if ( '' === $raw ) {
return true;
}
if ( '#' === $raw[0] ) {
return true;
}

$probe = preg_replace( '~[\x00-\x20]+~', '', $raw );
if ( ! preg_match( '~^([a-z][a-z0-9+.\-]*)\:~i', $probe, $m ) ) {

return true;
}
$scheme = strtolower( $m[1] );
if ( 'data' === $scheme ) {

return ( 'normal' === $mode ) && 1 === preg_match( (string) $config['data_uri_images'], $probe );
}
$allowed = ( 'strict' === $mode ) ? $config['url_schemes_strict'] : $config['url_schemes_normal'];
return in_array( $scheme, (array) $allowed, true );
}

private static function scheme_list( $mode, $config ) {
$schemes = ( 'strict' === $mode ) ? $config['url_schemes_strict'] : $config['url_schemes_normal'];
return implode( '/', (array) $schemes );
}

private static function extract_css_declarations( $css ) {
$text = (string) $css;
if ( false === strpos( $text, '{' ) ) {
return $text;
}
$collected = array();
$current = $text;
$changed = true;
$guard = 0;
while ( $changed && $guard < 50 ) {
$changed = false;
++$guard;
$current = preg_replace_callback(
'~\{([^{}]*)\}~',
static function ( $match ) use ( &$collected, &$changed ) {
if ( '' !== $match[1] ) {
$collected[] = $match[1];
$changed = true;
}
return '{}';
},
$current
);
}
return implode( '; ', $collected );
}

private static function check_css_property( $prop, $mode, $where, $config, array &$issues, array &$details ) {
$p = strtolower( (string) $prop );
if ( 'strict' === $mode ) {
if ( isset( $config['_css_strict_map'][ $p ] ) ) {
return;
}

if ( $config['allow_mso_props'] && 0 === strpos( $p, 'mso-' ) ) {
return;
}
} else {
if ( isset( $config['_css_normal_map'][ $p ] ) ) {
return;
}
if ( $config['allow_mso_props'] && 0 === strpos( $p, 'mso-' ) ) {
return;
}
if ( $config['allow_custom_properties'] && 0 === strpos( $p, '--' ) ) {
return;
}
if ( $config['allow_vendor_prefixes'] && 1 === preg_match( '~^-(?:webkit|moz|ms|o)-~', $p ) ) {
return;
}
}
$issues[] = $where . ': the CSS property "' . (string) $prop . '" is not accepted by email clients like Gmail and Outlook — it can be dropped and make the email look dull. Please remove or replace it.';
$details[] = array(
'code' => 'css_property',
'message' => end( $issues ),
'css_property' => (string) $prop,
'tag' => null,
'attribute' => null,
'near' => null,
);
}

private static function validate_css( $css, $mode, $where, $config, array &$details = array() ) {
$issues = array();
$text = (string) $css;
if ( '' === trim( $text ) ) {
return $issues;
}

foreach ( (array) $config['css_blocked'] as $rule ) {
if ( isset( $rule['pattern'], $rule['label'] ) && 1 === preg_match( (string) $rule['pattern'], $text ) ) {
$issues[] = $where . ': ' . $rule['label'] . ' — arbitrary code is not allowed';
$details[] = array(
'code' => 'css_blocked',
'message' => end( $issues ),
'css_property' => null,
'tag' => null,
'attribute' => null,
'near' => null,
);
}
}

foreach ( (array) $config['css_blocked_values'] as $rule ) {
if ( isset( $rule['pattern'], $rule['label'] ) && 1 === preg_match( (string) $rule['pattern'], $text ) ) {
$issues[] = $where . ': ' . $rule['label'];
$details[] = array(
'code' => 'css_value',
'message' => end( $issues ),
'css_property' => null,
'tag' => null,
'attribute' => null,
'near' => null,
);
}
}

if ( preg_match_all( '~data:[^\s;\'")]*~i', $text, $matches ) ) {
foreach ( $matches[0] as $data_uri ) {
if ( 'normal' !== $mode || 1 !== preg_match( (string) $config['data_uri_images'], $data_uri ) ) {
$issues[] = $where . ': data: URLs in CSS are not accepted by email clients like Gmail and Outlook — please use the image\'s normal https:// address instead.';
$details[] = array(
'code' => 'css_data_uri',
'message' => end( $issues ),
'css_property' => null,
'tag' => null,
'attribute' => null,
'near' => null,
);
break;
}
}
}

$declarations = self::extract_css_declarations( $text );
$parts = explode( ';', $declarations );
foreach ( $parts as $part ) {
if ( 1 === preg_match( '~^\s*(-{0,2}[a-z][a-z-]*)\s*\:~i', $part, $m ) ) {
self::check_css_property( $m[1], $mode, $where, $config, $issues, $details );
}
}

return $issues;
}

private static function meta_issue( $element ) {
$http_equiv = strtolower( (string) $element->getAttribute( 'http-equiv' ) );
$name = strtolower( (string) $element->getAttribute( 'name' ) );
if ( $element->hasAttribute( 'charset' ) ) {
return null;
}
if ( 'viewport' === $name ) {
return null;
}
if ( 'content-type' === $http_equiv || 'x-ua-compatible' === $http_equiv ) {
return null;
}
if ( 'refresh' === $http_equiv ) {
return '<meta http-equiv="refresh"> (auto-redirect) is not allowed in email content';
}
return '<meta> is only allowed with charset / viewport / Content-Type in email content';
}

private static function parse_html( $source ) {
if ( ! class_exists( 'DOMDocument' ) ) {
return null;
}

$doc = new DOMDocument();

$prolog = '<?xml encoding="utf-8" ?>';

libxml_use_internal_errors( true );

$loaded = $doc->loadHTML( $prolog . $source, LIBXML_NONET );

if ( $loaded ) {
$children = array();
foreach ( $doc->childNodes as $child ) {
if ( self::NODE_PI === $child->nodeType ) {
$children[] = $child;
}
}
foreach ( $children as $child ) {
$doc->removeChild( $child );
}
}

libxml_clear_errors();

if ( ! $loaded ) {
return null;
}
return $doc;
}

private static function css_is_safe( $css, $config ) {
foreach ( (array) $config['css_blocked'] as $rule ) {
if ( isset( $rule['pattern'] ) && 1 === preg_match( (string) $rule['pattern'], (string) $css ) ) {
return false;
}
}
foreach ( (array) $config['css_blocked_values'] as $rule ) {
if ( isset( $rule['pattern'] ) && 1 === preg_match( (string) $rule['pattern'], (string) $css ) ) {
return false;
}
}
return true;
}

private static function push_issue( $message, array &$seen, array &$issues, &$blocked_code, array &$details, $code, $detail = array(), $log_detail = true ) {
if ( 0 === strpos( $message, 'Arbitrary code is not allowed' ) ) {
$blocked_code = true;
}
if ( ! isset( $seen[ $message ] ) ) {
$seen[ $message ] = true;
$issues[] = $message;
}
if ( $log_detail ) {
$details[] = array_merge(
array(
'code' => $code,
'message' => $message,
'tag' => null,
'attribute' => null,
'css_property' => null,
'near' => null,
),
is_array( $detail ) ? $detail : array()
);
}
}

private static function walk( $doc, $mode, $config, array &$issues, array &$details, array &$stats, &$blocked_code ) {
$seen = array();
$allowed_map = ( 'strict' === $mode ) ? $config['_tags_strict_map'] : $config['_tags_normal_map'];
$schemes = self::scheme_list( $mode, $config );
$never_map = (array) $config['tags_never_allowed'];
$url_attr_map = array_fill_keys( (array) $config['url_attrs'], true );

foreach ( iterator_to_array( $doc->getElementsByTagName( '*' ) ) as $el ) {
$tag = strtolower( $el->nodeName );
++$stats['elements_checked'];

if ( isset( $never_map[ $tag ] ) ) {
self::push_issue( 'Arbitrary code is not allowed — ' . $never_map[ $tag ] . '.', $seen, $issues, $blocked_code, $details, 'tag_never_allowed', array( 'tag' => $tag ) );
continue;
}
if ( ! isset( $allowed_map[ $tag ] ) ) {
self::push_issue( '<' . $tag . '> is not accepted by email clients like Gmail and Outlook — it can be stripped out and make the email look broken. Please replace it with the table-based HTML that email templates use.', $seen, $issues, $blocked_code, $details, 'tag_disallowed', array( 'tag' => $tag ) );
continue;
}

foreach ( iterator_to_array( $el->attributes ) as $attr ) {
$name = strtolower( $attr->nodeName );
$value = (string) $attr->nodeValue;

if ( 0 === strpos( $name, 'on' ) ) {
self::push_issue( 'Arbitrary code is not allowed — the event handler attribute "' . $name . '=" is JavaScript and is never allowed in email content.', $seen, $issues, $blocked_code, $details, 'event_handler', array( 'tag' => $tag, 'attribute' => $name ) );
continue;
}
if ( ! self::is_attr_allowed( $name, $tag, $mode, $config ) ) {
self::push_issue( 'The "' . $name . '" attribute on <' . $tag . '> is not accepted by email clients like Gmail and Outlook — please remove it.', $seen, $issues, $blocked_code, $details, 'attr_disallowed', array( 'tag' => $tag, 'attribute' => $name ) );
continue;
}

if ( isset( $url_attr_map[ $name ] ) ) {
if ( 'srcset' === $name ) {

$urls = array();
foreach ( explode( ',', $value ) as $part ) {
$trimmed = trim( $part );
if ( '' === $trimmed ) {
continue;
}
$bits = preg_split( '~\s+~', $trimmed );
$urls[] = $bits[0];
}
foreach ( $urls as $url ) {
if ( ! self::is_url_allowed( $url, $mode, $config ) ) {
self::push_issue( 'The image link in "srcset" is not accepted by email clients like Gmail and Outlook — only ' . $schemes . ' links work in email.', $seen, $issues, $blocked_code, $details, 'url_scheme', array( 'tag' => $tag, 'attribute' => $name ) );
break;
}
}
} elseif ( ! self::is_url_allowed( $value, $mode, $config ) ) {
self::push_issue( 'The link in "' . $name . '" is not accepted by email clients like Gmail and Outlook — javascript:, vbscript: and similar links are blocked for safety. Only ' . $schemes . ' links work in email.', $seen, $issues, $blocked_code, $details, 'url_scheme', array( 'tag' => $tag, 'attribute' => $name ) );
}
}

if ( 'style' === $name ) {
$css_issues = self::validate_css( $value, $mode, 'Inline style on <' . $tag . '>', $config, $details );
foreach ( $css_issues as $css_issue ) {
self::push_issue( $css_issue, $seen, $issues, $blocked_code, $details, 'css', array(), false );
}
}
}

if ( 'style' === $tag ) {
$css_issues = self::validate_css( (string) $el->textContent, $mode, '<style> block', $config, $details );
foreach ( $css_issues as $css_issue ) {
self::push_issue( $css_issue, $seen, $issues, $blocked_code, $details, 'css', array(), false );
}
}
if ( 'meta' === $tag ) {
$meta_issue = self::meta_issue( $el );
if ( null !== $meta_issue ) {
self::push_issue( $meta_issue, $seen, $issues, $blocked_code, $details, 'meta', array( 'tag' => $tag ) );
}
}
}

if ( class_exists( 'DOMXPath' ) ) {
$xpath = new DOMXPath( $doc );
$comments = $xpath->query( '//comment()' );
if ( $comments ) {
foreach ( $comments as $comment ) {
if ( 1 === preg_match( '~<\s*script\b|<\?php|<%[@=]~i', (string) $comment->nodeValue ) ) {
self::push_issue( 'Arbitrary code is not allowed — script / PHP found inside an HTML comment (conditional comments can execute in old clients).', $seen, $issues, $blocked_code, $details, 'comment' );
break;
}
}
}
}
}

private static function sanitize_children( $node, $mode, $config, array &$stats ) {
if ( ! $node || ! $node->hasChildNodes() ) {
return;
}
foreach ( iterator_to_array( $node->childNodes ) as $child ) {
if ( self::NODE_ELEMENT === $child->nodeType ) {
self::sanitize_element( $child, $mode, $config, $stats );
continue;
}
if ( self::NODE_COMMENT === $child->nodeType ) {
if ( 1 === preg_match( '~<\s*script\b|<\?php|<%[@=]~i', (string) $child->nodeValue ) ) {
$child->parentNode->removeChild( $child );
++$stats['comments_removed'];
}
continue;
}
if ( self::NODE_PI === $child->nodeType ) {
$child->parentNode->removeChild( $child );
continue;
}

}
}

private static function sanitize_element( $element, $mode, $config, array &$stats ) {
$tag = strtolower( $element->nodeName );
$allowed_map = ( 'strict' === $mode ) ? $config['_tags_strict_map'] : $config['_tags_normal_map'];

if ( 'style' === $tag ) {
if ( ! self::css_is_safe( (string) $element->textContent, $config ) ) {
$element->parentNode->removeChild( $element );
++$stats['style_blocks_removed'];
}
return;
}

if ( isset( $config['tags_never_allowed'][ $tag ] ) || ! isset( $allowed_map[ $tag ] ) ) {
$element->parentNode->removeChild( $element );
++$stats['elements_removed'];
return;
}

if ( 'meta' === $tag && null !== self::meta_issue( $element ) ) {
$element->parentNode->removeChild( $element );
++$stats['elements_removed'];
return;
}

foreach ( iterator_to_array( $element->attributes ) as $attr ) {
$name = strtolower( $attr->nodeName );
$value = (string) $attr->nodeValue;

if ( 0 === strpos( $name, 'on' ) ) {

$element->removeAttributeNode( $attr );
++$stats['attributes_removed'];
continue;
}
if ( ! self::is_attr_allowed( $name, $tag, $mode, $config ) ) {
$element->removeAttributeNode( $attr );
++$stats['attributes_removed'];
continue;
}
if ( in_array( $name, (array) $config['url_attrs'], true ) && ! self::is_url_allowed( $value, $mode, $config ) ) {
$element->removeAttributeNode( $attr );
++$stats['attributes_removed'];
continue;
}
if ( 'style' === $name && ! self::css_is_safe( $value, $config ) ) {
$element->removeAttributeNode( $attr );
++$stats['attributes_removed'];
continue;
}
}

self::sanitize_children( $element, $mode, $config, $stats );
}

public static function validate( $content, $args = array() ) {
$mode = ( is_array( $args ) && isset( $args['mode'] ) && 'strict' === $args['mode'] ) ? 'strict' : 'normal';
$do_sanitize = ( is_array( $args ) && isset( $args['sanitize'] ) ) ? (bool) $args['sanitize'] : true;

if ( is_string( $content ) ) {
$source = $content;
} elseif ( is_numeric( $content ) || is_bool( $content ) ) {
$source = (string) $content;
} else {
$source = '';
}

$stats = array(
'elements_checked' => 0,
'elements_removed' => 0,
'attributes_removed' => 0,
'style_blocks_removed' => 0,
'comments_removed' => 0,
);
$issues = array();
$details = array();
$config = null;
$blocked_code = false;
$valid = false;
$empty = false;
$sanitized = false;
$stripped = false;
$changed = false;
$sanitized_content = '';

if ( '' === trim( $source ) ) {

$empty = true;
$valid = true;
} else {
$config = self::config();

$seen = array();
foreach ( (array) $config['blocked_code_patterns'] as $rule ) {
if ( isset( $rule['pattern'], $rule['label'] ) && 1 === preg_match( (string) $rule['pattern'], $source ) ) {
$near = 0;
if ( preg_match( (string) $rule['pattern'], $source, $m, PREG_OFFSET_CAPTURE ) ) {
$near = (int) $m[0][1];
}
self::push_issue(
'Arbitrary code is not allowed — ' . $rule['label'] . ' detected (near character ' . $near . '). Only email-safe HTML & CSS can be used, like Gmail / Outlook permit.',
$seen,
$issues,
$blocked_code,
$details,
'blocked_code',
array( 'near' => $near )
);
}
}

$doc = self::parse_html( $source );
if ( null === $doc ) {
self::push_issue( 'Content could not be parsed as HTML.', $seen, $issues, $blocked_code, $details, 'parse' );
} else {
self::walk( $doc, $mode, $config, $issues, $details, $stats, $blocked_code );

$valid = ( 0 === count( $issues ) );

if ( $do_sanitize ) {
$sanitized = true;

$html_el = $doc->getElementsByTagName( 'html' )->item( 0 );
if ( $html_el ) {

self::sanitize_element( $html_el, $mode, $config, $stats );
}

$removed = $stats['elements_removed'] + $stats['attributes_removed'] + $stats['style_blocks_removed'] + $stats['comments_removed'];
if ( 0 < $removed ) {
$stripped = true;
}

$is_full_document = ( 1 === preg_match( '~<!doctype\s+html|<html[\s>]~i', $source ) );
if ( $is_full_document ) {

$sanitized_content = $doc->saveHTML();
} else {

foreach ( iterator_to_array( $doc->childNodes ) as $child ) {
if ( self::NODE_COMMENT === $child->nodeType ) {
$sanitized_content .= $doc->saveHTML( $child );
}
}
$body = $doc->getElementsByTagName( 'body' )->item( 0 );
if ( $body ) {
$head = $doc->getElementsByTagName( 'head' )->item( 0 );
if ( $head ) {
foreach ( $head->childNodes as $child ) {
if ( self::NODE_ELEMENT === $child->nodeType || self::NODE_COMMENT === $child->nodeType ) {
$sanitized_content .= $doc->saveHTML( $child );
}
}
}
foreach ( $body->childNodes as $child ) {
$sanitized_content .= $doc->saveHTML( $child );
}
}
}

if ( $sanitized_content !== $source ) {
$changed = true;
}
}
}
}

$max_issues = ( is_array( $config ) && isset( $config['max_issues'] ) ) ? max( 1, (int) $config['max_issues'] ) : 10;
$issue_count = count( $issues );

return array(
'valid' => $valid,
'mode' => $mode,
'empty' => $empty,
'sanitize_requested' => $do_sanitize,
'sanitized' => $sanitized,
'stripped' => $stripped,
'changed' => $changed,
'blocked_code' => $blocked_code,
'original_content' => $source,
'sanitized_content' => $sanitized_content,
'content' => $do_sanitize ? $sanitized_content : ( $valid ? $source : '' ),
'issues' => array_slice( $issues, 0, $max_issues ),
'issue_count' => $issue_count,
'issues_detail' => array_slice( $details, 0, 200 ),
'stats' => $stats,
);
}
}

}

if ( ! function_exists( 'ccspmailer_emailcontent_validator' ) ) {

function ccspmailer_emailcontent_validator( $content, $args = array() ) {
return CCSPMailer_Email_Content_Validator::validate( $content, $args );
}
}