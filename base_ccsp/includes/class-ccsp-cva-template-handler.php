<?php

if ( ! defined( 'ABSPATH' ) ) {
exit;
}

class CCSP_Mailer_CVA_Handler {

protected $allowed_image_extensions = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg' );

protected $html_entry_names = array( 'email.html', 'email.htm', 'index.html' );

protected $text_entry_names = array( 'email.txt' );

public function process_zip_upload( $file, $args = array() ) {

$max_zip_size = (int) apply_filters( 'ccsp_mailer_cva_max_zip_size', 25 * MB_IN_BYTES );
$max_entries = (int) apply_filters( 'ccsp_mailer_cva_max_zip_entries', 2000 );
$max_images = (int) apply_filters( 'ccsp_mailer_cva_max_images', 300 );
$max_per_file = (int) apply_filters( 'ccsp_mailer_cva_max_entry_size', 10 * MB_IN_BYTES );
$max_total = (int) apply_filters( 'ccsp_mailer_cva_max_total_size', 64 * MB_IN_BYTES );
$max_ratio = (int) apply_filters( 'ccsp_mailer_cva_max_compression_ratio', 100 );
if ( $max_per_file <= 0 ) {
$max_per_file = 10 * MB_IN_BYTES;
}

if ( ! $this->user_can_upload() ) {
return array(
'success' => false,
'message' => __( 'You are not allowed to upload templates.', 'ccsp-mailer' ),
);
}

$nonce_error = $this->verify_nonce_if_present( $args );
if ( null !== $nonce_error ) {
return array(
'success' => false,
'message' => $nonce_error,
);
}

if ( ! is_array( $file ) || empty( $file['tmp_name'] ) || ! is_string( $file['tmp_name'] ) || ! file_exists( $file['tmp_name'] ) ) {
return array(
'success' => false,
'message' => __( 'No upload found', 'ccsp-mailer' ),
);
}

if ( isset( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
$message = sprintf(
/* translators: %s: PHP upload error code. */
__( 'Upload failed with error code %s.', 'ccsp-mailer' ),
(int) $file['error']
);

return array(
'success' => false,
'message' => $message,
);
}

$trust_local = apply_filters( 'ccsp_mailer_cva_trust_local_file', false );
if ( ! $trust_local && ! is_uploaded_file( $file['tmp_name'] ) ) {
return array(
'success' => false,
'message' => __( 'The uploaded file could not be verified as a genuine upload.', 'ccsp-mailer' ),
);
}

if ( ! class_exists( 'ZipArchive' ) ) {
return array(
'success' => false,
'message' => __( 'ZipArchive extension is required on server', 'ccsp-mailer' ),
);
}

$zip_size = isset( $file['size'] ) ? (int) $file['size'] : (int) filesize( $file['tmp_name'] );
if ( $zip_size > 0 && $zip_size > $max_zip_size ) {
$message = sprintf(
/* translators: %s: maximum allowed ZIP size in megabytes. */
__( 'The uploaded ZIP is too large (maximum %s MB).', 'ccsp-mailer' ),
number_format_i18n( $max_zip_size / MB_IN_BYTES, 1 )
);

return array(
'success' => false,
'message' => $message,
);
}

$name = sanitize_file_name( isset( $args['name'] ) ? $args['name'] : 'cva-template' );
$type = sanitize_text_field( isset( $args['type'] ) ? $args['type'] : 'email' );
$category = sanitize_text_field( isset( $args['category'] ) ? $args['category'] : '' );
$description = sanitize_textarea_field( isset( $args['description'] ) ? $args['description'] : '' );
$provided_thumbnail = esc_url_raw( isset( $args['thumbnail'] ) ? $args['thumbnail'] : '' );

if ( strlen( $name ) > 120 ) {
$name = substr( $name, 0, 120 );
}

$timestamp = time();
$slug = sanitize_title_with_dashes( $name . '-' . $timestamp );
if ( '' === $slug ) {
$slug = 'cva-template-' . $timestamp;
}

if ( ! function_exists( 'wp_upload_dir' ) ) {
return array(
'success' => false,
'message' => __( 'Unable to determine upload directory', 'ccsp-mailer' ),
);
}

$upload = wp_upload_dir();
if ( ! is_array( $upload ) || ! empty( $upload['error'] ) ) {
return array(
'success' => false,
'message' => __( 'Unable to determine upload directory', 'ccsp-mailer' ),
);
}

$upload_base_dir = rtrim( $upload['basedir'], '/\\' );
$upload_base_url = untrailingslashit( $upload['baseurl'] );

$ccsp_root_dir = $upload_base_dir . DIRECTORY_SEPARATOR . 'ccsp_mailer';
$ccsp_root_url = $upload_base_url . '/ccsp_mailer';

if ( ! is_dir( $ccsp_root_dir ) && ! wp_mkdir_p( $ccsp_root_dir ) ) {
return array(
'success' => false,
'message' => __( 'Failed to create ccsp_mailer folder in uploads', 'ccsp-mailer' ),
);
}

$this->write_folder_guards( $ccsp_root_dir );

$target_dir = $ccsp_root_dir . DIRECTORY_SEPARATOR . $slug;
if ( ! is_dir( $target_dir ) && ! wp_mkdir_p( $target_dir ) ) {
return array(
'success' => false,
'message' => __( 'Failed to create template folder in uploads', 'ccsp-mailer' ),
);
}

$zip = new ZipArchive();
$zip_open_result = $zip->open( $file['tmp_name'] );
if ( true !== $zip_open_result ) {
return array(
'success' => false,
'message' => __( 'Unable to open zip file', 'ccsp-mailer' ),
);
}

try {

$manifest = $this->build_validated_manifest( $zip, $max_entries );
if ( ! empty( $manifest['error'] ) ) {
return array(
'success' => false,
'message' => $manifest['error'],
);
}
$entries = $manifest['entries'];

$lower_html_names = array_map( 'strtolower', $this->html_entry_names );
$lower_text_names = array_map( 'strtolower', $this->text_entry_names );

$html_entry = null;
foreach ( $lower_html_names as $wanted ) {
foreach ( $entries as $entry ) {
if ( strtolower( $entry['logical'] ) === $wanted ) {
$html_entry = $entry;
break 2;
}
}
}

$text_entry = null;
foreach ( $entries as $entry ) {
if ( in_array( strtolower( $entry['logical'] ), $lower_text_names, true ) ) {
$text_entry = $entry;
break;
}
}

$image_entries = array();
foreach ( $entries as $entry ) {
if ( ! in_array( $entry['ext'], $this->allowed_image_extensions, true ) ) {
continue;
}

$parts = explode( '/', $entry['logical'] );
$in_images_dir = ( 2 === count( $parts ) && 'images' === strtolower( $parts[0] ) );
$at_root = ( 1 === count( $parts ) );

if ( ! $in_images_dir && ! $at_root ) {
continue;
}

if ( $entry['comp_size'] > 0 && $entry['size'] > MB_IN_BYTES
&& ( $entry['size'] / $entry['comp_size'] ) > $max_ratio ) {
continue;
}

$image_entries[] = $entry;
}

if ( count( $image_entries ) > $max_images ) {
$message = sprintf(
/* translators: %s: maximum number of images allowed in one template. */
__( 'The template contains too many images (maximum %s).', 'ccsp-mailer' ),
number_format_i18n( $max_images )
);

return array(
'success' => false,
'message' => $message,
);
}

$planned_total = 0;
foreach ( $image_entries as $entry ) {
$planned_total += $entry['size'];
}
if ( $html_entry ) {
$planned_total += $html_entry['size'];
}
if ( $text_entry ) {
$planned_total += $text_entry['size'];
}
if ( $planned_total > $max_total ) {
$message = sprintf(
/* translators: %s: maximum total uncompressed size in megabytes. */
__( 'The template payload exceeds the maximum total size of %s MB.', 'ccsp-mailer' ),
number_format_i18n( $max_total / MB_IN_BYTES, 1 )
);

return array(
'success' => false,
'message' => $message,
);
}

$email_html_raw = '';
if ( $html_entry ) {
if ( $html_entry['size'] > $max_per_file ) {
$message = sprintf(
/* translators: %s: file name inside the uploaded template archive. */
__( 'The file %s inside the template exceeds the maximum allowed file size.', 'ccsp-mailer' ),
$html_entry['basename']
);

return array(
'success' => false,
'message' => $message,
);
}

$raw = $this->read_bounded_entry( $zip, $html_entry['index'], $max_per_file );
if ( false === $raw ) {
return array(
'success' => false,
'message' => __( 'The HTML file inside the template could not be read.', 'ccsp-mailer' ),
);
}
$email_html_raw = $raw;
}

$email_text_raw = '';
if ( $text_entry ) {
if ( $text_entry['size'] > $max_per_file ) {
$message = sprintf(
/* translators: %s: file name inside the uploaded template archive. */
__( 'The file %s inside the template exceeds the maximum allowed file size.', 'ccsp-mailer' ),
$text_entry['basename']
);

return array(
'success' => false,
'message' => $message,
);
}

$raw = $this->read_bounded_entry( $zip, $text_entry['index'], $max_per_file );
if ( false === $raw ) {
return array(
'success' => false,
'message' => __( 'The text file inside the template could not be read.', 'ccsp-mailer' ),
);
}
$email_text_raw = $raw;
}

$fs = $this->get_wp_filesystem();
if ( ! $fs ) {
return array(
'success' => false,
'message' => __( 'The WordPress filesystem API could not be initialized.', 'ccsp-mailer' ),
);
}

$chmod_file = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
$moved_images = array();
$name_map = array();

foreach ( $image_entries as $entry ) {

if ( $entry['size'] > $max_per_file ) {
$message = sprintf(
/* translators: %s: file name inside the uploaded template archive. */
__( 'The file %s inside the template exceeds the maximum allowed file size.', 'ccsp-mailer' ),
$entry['basename']
);

return array(
'success' => false,
'message' => $message,
);
}

$content = $this->read_bounded_entry( $zip, $entry['index'], $max_per_file );
if ( false === $content || '' === $content ) {
continue;
}

if ( ! $this->content_matches_image_type( $content, $entry['ext'] ) ) {
continue;
}

if ( 'svg' === $entry['ext'] ) {
$content = $this->sanitize_svg_content( $content );
}

$orig_name = $this->safe_image_filename( $entry['basename'], $entry['ext'] );
if ( '' === $orig_name ) {
continue;
}

$dest_name = $orig_name;
$attempt = 0;
while ( file_exists( $target_dir . DIRECTORY_SEPARATOR . $dest_name ) ) {
$attempt++;

$dest_name = $timestamp . '_' . ( $attempt > 1 ? $attempt . '_' : '' ) . $orig_name;
}
$dest_path = $target_dir . DIRECTORY_SEPARATOR . $dest_name;

if ( true !== $fs->put_contents( $dest_path, $content, $chmod_file ) ) {
continue;
}

$moved_images[] = $dest_name;

$name_map[ strtolower( $entry['basename'] ) ] = $dest_name;
}

$email_html = $email_html_raw;

if ( '' !== $email_html_raw ) {

$public_base = $ccsp_root_url . '/' . $slug;
$images_rel_dir = 'images';

$rewritten = preg_replace_callback(
'#(<img\b[^>]*\bsrc\s*=\s*["\']?)([^"\'>\s]+)(["\']?[^>]*>)#i',
function ( $m ) use ( $public_base, $images_rel_dir, $name_map ) {
$prefix = $m[1];
$src = $m[2];
$suffix = $m[3];

if ( 0 === strpos( $src, $images_rel_dir . '/' ) || preg_match( '#(^|/)images/#', $src ) ) {
return $prefix . $this->rewrite_image_url( $src, $public_base, $name_map ) . $suffix;
}

if ( ! preg_match( '#^(https?:)?//#i', $src ) && false === strpos( $src, '/' ) ) {
return $prefix . $this->rewrite_image_url( $src, $public_base, $name_map ) . $suffix;
}

return $m[0];
},
$email_html
);
if ( is_string( $rewritten ) ) {
$email_html = $rewritten;
}

$rewritten = preg_replace_callback(
'#(<\s*link\b[^>]*\bhref\s*=\s*["\']?)([^"\'>\s]+)(["\']?[^>]*>)#i',
function ( $m ) use ( $public_base, $images_rel_dir, $name_map ) {
$prefix = $m[1];
$href = $m[2];
$suffix = $m[3];

$is_image = (bool) preg_match( '/\.(jpe?g|png|gif|webp|bmp|svg)(?:\?.*)?$/i', $href );
$in_images_dir = ( 0 === strpos( $href, $images_rel_dir . '/' ) ) || (bool) preg_match( '#(^|/)images/#', $href );

if ( $is_image || $in_images_dir ) {
if ( preg_match( '#^(https?:)?//#i', $href ) ) {
return $m[0];
}
return $prefix . $this->rewrite_image_url( $href, $public_base, $name_map ) . $suffix;
}

return $m[0];
},
$email_html
);
if ( is_string( $rewritten ) ) {
$email_html = $rewritten;
}

$rewritten = preg_replace_callback(
'#url\(\s*(["\']?)([^"\')]+)\1\s*\)#i',
function ( $m ) use ( $public_base, $images_rel_dir, $name_map ) {
$quote = $m[1];
$url = $m[2];

$is_image = (bool) preg_match( '/\.(jpe?g|png|gif|webp|bmp|svg)(?:\?.*)?$/i', $url );
$in_images_dir = ( 0 === strpos( $url, $images_rel_dir . '/' ) ) || (bool) preg_match( '#(^|/)images/#', $url );

if ( $is_image || $in_images_dir ) {
if ( preg_match( '#^(https?:)?//#i', $url ) ) {
return $m[0];
}
return 'url(' . $quote . $this->rewrite_image_url( $url, $public_base, $name_map ) . $quote . ')';
}

return $m[0];
},
$email_html
);
if ( is_string( $rewritten ) ) {
$email_html = $rewritten;
}
}

$email_text = '';
if ( '' !== $email_text_raw ) {
$email_text = $email_text_raw;
} elseif ( '' !== $email_html ) {
$email_text = wp_strip_all_tags( $email_html );
}

$thumbnail_url = $provided_thumbnail;
if ( '' === $thumbnail_url && ! empty( $moved_images ) ) {
$thumbnail_url = esc_url_raw( $ccsp_root_url . '/' . $slug . '/' . $moved_images[0] );
}

$data = array(
'name' => $name,
'type' => $type,
'category' => $category,
'description' => $description,
'email_html' => $email_html,
'email_text' => $email_text,
'email_images' => wp_json_encode( $moved_images ),
'thumbnail' => $thumbnail_url,
'public_dir' => esc_url_raw( $ccsp_root_url . '/' . $slug . '/' ),
'target_dir_path' => $target_dir,
);

return array(
'success' => true,
'message' => __( 'Template processed', 'ccsp-mailer' ),
'data' => $data,
);

} finally {

$zip->close();
}
}

public static function nonce_field() {
wp_nonce_field( 'ccsp_cva_upload', 'ccsp_cva_upload_nonce' );
}

public static function verify_admin_request() {
check_admin_referer( 'ccsp_cva_upload', 'ccsp_cva_upload_nonce' );
}

protected function user_can_upload() {

if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
return true;
}
if ( defined( 'WP_CLI' ) && WP_CLI ) {
return true;
}

$capability = apply_filters( 'ccsp_mailer_cva_upload_capability', 'manage_options' );
return current_user_can( $capability );
}

protected function verify_nonce_if_present( $args ) {
$field = 'ccsp_cva_upload_nonce';
$action = 'ccsp_cva_upload';

// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- nonce is verified immediately below.
if ( isset( $_POST[ $field ] ) ) {
$nonce = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
if ( ! wp_verify_nonce( $nonce, $action ) ) {
return __( 'Security check failed. Please reload the page and try again.', 'ccsp-mailer' );
}
return null;
}

if ( ! empty( $args['nonce'] ) ) {
$nonce = sanitize_text_field( $args['nonce'] );
$action = ! empty( $args['nonce_action'] ) ? sanitize_text_field( $args['nonce_action'] ) : $action;
if ( ! wp_verify_nonce( $nonce, $action ) ) {
return __( 'Security check failed. Please reload the page and try again.', 'ccsp-mailer' );
}
}

return null;
}

protected function build_validated_manifest( $zip, $max_entries ) {
$result = array(
'error' => null,
'entries' => array(),
);

$total = (int) $zip->numFiles;
if ( $total < 1 ) {
$result['error'] = __( 'The uploaded ZIP archive is empty.', 'ccsp-mailer' );
return $result;
}

if ( $total > $max_entries ) {
$result['error'] = sprintf(
/* translators: %s: maximum number of files a template ZIP may contain. */
__( 'The uploaded ZIP contains too many entries (maximum %s).', 'ccsp-mailer' ),
number_format_i18n( $max_entries )
);
return $result;
}

$clean = array();

for ( $i = 0; $i < $total; $i++ ) {

$stat = $zip->statIndex( $i );
if ( ! is_array( $stat ) || empty( $stat['name'] ) || ! is_string( $stat['name'] ) ) {
continue;
}

$entry_name = $stat['name'];

if ( '/' === substr( $entry_name, -1 ) ) {
continue;
}

$segments = array();
$drop = false;

foreach ( explode( '/', str_replace( '\\', '/', $entry_name ) ) as $segment ) {
$segment = trim( $segment );

if ( '' === $segment || '.' === $segment || '..' === $segment ) {
continue;
}

if ( 0 === strpos( $segment, '.' ) || '__MACOSX' === $segment ) {
$drop = true;
break;
}

$segments[] = $segment;
}

if ( $drop || empty( $segments ) ) {
continue;
}

$clean[] = array(
'index' => $i,
'segments' => $segments,
'size' => isset( $stat['size'] ) ? (int) $stat['size'] : 0,
'comp_size' => isset( $stat['comp_size'] ) ? (int) $stat['comp_size'] : 0,
);
}

$firsts = array();
foreach ( $clean as $entry ) {
if ( count( $entry['segments'] ) > 1 ) {
$firsts[ $entry['segments'][0] ] = true;
}
}
$first_keys = array_keys( $firsts );
$wrapper = ( 1 === count( $first_keys ) && 'images' !== $first_keys[0] ) ? $first_keys[0] : '';

foreach ( $clean as $entry ) {
$segments = $entry['segments'];
if ( '' !== $wrapper && count( $segments ) > 1 && $segments[0] === $wrapper ) {
array_shift( $segments );
}
if ( empty( $segments ) ) {
continue;
}

$basename = $segments[ count( $segments ) - 1 ];

$result['entries'][] = array(
'index' => $entry['index'],
'logical' => implode( '/', $segments ),
'basename' => $basename,
'ext' => strtolower( pathinfo( $basename, PATHINFO_EXTENSION ) ),
'size' => $entry['size'],
'comp_size' => $entry['comp_size'],
);
}

return $result;
}

protected function read_bounded_entry( $zip, $index, $max_len ) {
$index = (int) $index;
$max_len = (int) $max_len;
if ( $index < 0 || $max_len <= 0 ) {
return false;
}

$content = $zip->getFromIndex( $index, $max_len + 1 );
if ( ! is_string( $content ) ) {
return false;
}
if ( strlen( $content ) > $max_len ) {
return false;
}
return $content;
}

protected function safe_image_filename( $raw_name, $ext ) {
$name = sanitize_file_name( (string) $raw_name );
$name = ltrim( $name, '.' );

if ( strlen( $name ) > 180 ) {
$name = substr( $name, 0, 180 );
}

if ( '' === $name || '.' === $name ) {
return '';
}

$final_ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
if ( ! in_array( $final_ext, $this->allowed_image_extensions, true ) ) {
return '';
}

return $name;
}

protected function content_matches_image_type( $content, $ext ) {
if ( ! is_string( $content ) || '' === $content ) {
return false;
}

switch ( $ext ) {
case 'jpg':
case 'jpeg':
return ( 0 === strpos( $content, "\xFF\xD8\xFF" ) );
case 'png':
return ( substr( $content, 0, 8 ) === "\x89PNG\r\n\x1a\n" );
case 'gif':
return (bool) preg_match( '/^GIF8[79]a/', $content );
case 'webp':
return ( substr( $content, 0, 4 ) === 'RIFF' && substr( $content, 8, 4 ) === 'WEBP' );
case 'bmp':
return ( 0 === strpos( $content, 'BM' ) );
case 'svg':

return (bool) preg_match( '/<svg[\s>]/i', substr( $content, 0, 4096 ) );
}

return false;
}

protected function sanitize_svg_content( $svg ) {
if ( ! is_string( $svg ) || '' === $svg ) {
return '';
}

$svg = preg_replace( '#<script\b[^>]*>.*?</script\s*>#is', '', $svg );
$svg = preg_replace( '#<script\b[^>]*/?>#is', '', $svg );
$svg = preg_replace( '#\son[a-z0-9\-_]+\s*=\s*("[^"]*"|\'[^\']*\')#i', '', $svg );
$svg = preg_replace( '#\s(?:href|xlink:href|src)\s*=\s*(?:"[^"]*(?:javascript|vbscript|data\s*:\s*text/html)[^"]*"|\'[^\']*(?:javascript|vbscript|data\s*:\s*text/html)[^\']*\')#i', '', $svg );
$svg = preg_replace( '#<!ENTITY[^>]*>#is', '', $svg );
$svg = preg_replace( '#<foreignObject\b[^>]*>.*?</foreignObject\s*>#is', '', $svg );

return is_string( $svg ) ? $svg : '';
}

protected function rewrite_image_url( $src, $public_base, $name_map ) {
$basename = basename( (string) $src );
$key = strtolower( $basename );

if ( isset( $name_map[ $key ] ) ) {
return $public_base . '/' . $name_map[ $key ];
}

return $public_base . '/' . $basename;
}

protected function get_wp_filesystem() {
global $wp_filesystem;

if ( empty( $wp_filesystem ) ) {
require_once ABSPATH . 'wp-admin/includes/file.php';
WP_Filesystem();
}

return ( ! empty( $wp_filesystem ) && is_object( $wp_filesystem ) ) ? $wp_filesystem : null;
}

protected function write_folder_guards( $dir ) {
$fs = $this->get_wp_filesystem();
if ( ! $fs ) {
return;
}

$index = $dir . DIRECTORY_SEPARATOR . 'index.php';
if ( ! file_exists( $index ) ) {
$fs->put_contents(
$index,
"<?php\n// Silence is golden.\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n",
defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644
);
}

$htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
if ( ! file_exists( $htaccess ) ) {

$ht = implode(
"\n",
array(
'# CCSP Mailer uploads protection',
'<IfModule mod_authz_core.c>',
' <FilesMatch "\.(php|phtml|phps|cgi|pl|py|asp|aspx|htaccess)$">',
' Require all denied',
' </FilesMatch>',
'</IfModule>',
'<IfModule !mod_authz_core.c>',
' <FilesMatch "\.(php|phtml|phps|cgi|pl|py|asp|aspx|htaccess)$">',
' Order Allow,Deny',
' Deny from all',
' </FilesMatch>',
'</IfModule>',
'Options -Indexes',
)
);
$fs->put_contents( $htaccess, $ht, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 );
}
}

protected function rmdir_recursive( $dir ) {
if ( empty( $dir ) || ! is_dir( $dir ) ) {
return false;
}

$wp_filesystem = $this->get_wp_filesystem();
if ( $wp_filesystem ) {
return $wp_filesystem->delete( $dir, true );
}

return false;
}
}