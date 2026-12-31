<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Asset_Loader {

public static function register_import_maps() {

static $printed = false;

if ($printed) {
return;
}

$printed = true;

$import_map = array(
'imports' => array(

'vue' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/vue.esm-browser.prod.js',
'vue-router' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/vue-router.esm-browser.prod.js',

'element-plus' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/index.full.min.js',
'@element-plus/icons-vue' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/icons-vue.esm.js',
'echarts' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/echarts.esm.min.js',

'@vue-flow/core' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/vue_flow/esm/vue-flow-core.js',
'vue-flow-controls' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/vue_flow/esm/vue-flow-controls.js',
'vue-flow-background' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/vue_flow/esm/vue-flow-background.js',
'vue-flow-minimap' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/vue_flow/esm/vue-flow-minimap.js',

'jszip' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/jszip/jszip.min.js',

'papaparse' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/papaparse/papaparse.js',

'i18n_helper' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/wordpress/i18n/helper.js',

'aiwriterparser' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/aiwriter/marked.min.js',

'dompurifier' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/aiwriter/dompurify.min.js',

'highlighterlib' => CCSP_MAILER_PLUGIN_URL . 'assets/esm/aiwriter/highlight.min.js',

'@lab2view/vue-email-editor' =>
CCSP_MAILER_PLUGIN_URL . 'assets/esm/mjml/dist/email-editor.js',

'mjml-browser' =>
CCSP_MAILER_PLUGIN_URL . 'assets/esm/mjml/mjml-browser/lib/index.js',

)
);

?>
<script type="importmap">
<?php echo wp_json_encode($import_map); ?>
</script>
<?php
}

public static function get_asset_path($module_name, $type = 'js') {
if (CCSP_MAILER_PROD) {

if ($type === 'js') {
return CCSP_MAILER_PLUGIN_URL . "assets/dist/{$module_name}.min.js";
} else {
return CCSP_MAILER_PLUGIN_URL . "assets/dist/{$module_name}.min.css";
}
} else {

if ($type === 'js') {
return CCSP_MAILER_PLUGIN_URL . "assets/src/tables/{$module_name}.js";
} else {
return CCSP_MAILER_PLUGIN_URL . "assets/src/tables/{$module_name}.css";
}
}
}

public static function get_asset_file_path($module_name, $type = 'js') {
if (CCSP_MAILER_PROD) {

if ($type === 'js') {
return CCSP_MAILER_PLUGIN_DIR . "assets/dist/{$module_name}.min.js";
} else {
return CCSP_MAILER_PLUGIN_DIR . "assets/dist/{$module_name}.min.css";
}
} else {

return CCSP_MAILER_PLUGIN_DIR . "assets/src/tables/{$module_name}.{$type}";
}
}

public static function get_asset_mtime($module_name, $type = 'js') {
$file_path = self::get_asset_file_path($module_name, $type);
if (file_exists($file_path)) {
return filemtime($file_path);
}
return CCSP_MAILER_VERSION;
}

public static function asset_exists($module_name, $type = 'js') {
return file_exists(
self::get_asset_file_path($module_name, $type)
);
}

public static function enqueue_script(
$handle,
$module_name,
$deps = array(),
$in_footer = true
) {
$src = self::get_asset_path($module_name, 'js');
$version = self::get_asset_mtime($module_name, 'js');

wp_enqueue_script(
$handle,
$src,
array(),
$version,
$in_footer
);

add_filter('script_loader_tag', function($tag, $handle_check) use ($handle) {
if ($handle_check === $handle) {
$tag = str_replace(
'<script ',
'<script type="module" ',
$tag
);
}
return $tag;
}, 10, 2);
}

public static function enqueue_style(
$handle,
$module_name,
$deps = array()
) {
$file_path = self::get_asset_file_path($module_name, 'css');

if (!file_exists($file_path)) {
return;
}

wp_enqueue_style(
$handle,
self::get_asset_path($module_name, 'css'),
(array) $deps,
self::get_asset_mtime($module_name, 'css')
);
}

public static function enqueue_module(
$handle,
$module_name,
$deps = array(),
$load_css = true
) {

if ($load_css) {
self::enqueue_style($handle . '-css', $module_name);
}

self::enqueue_script($handle, $module_name, $deps);
}

public static function enqueue_assets($assets = array()) {
if (empty($assets)) {
return;
}

foreach ($assets as $asset) {
$handle = isset($asset['handle']) ? $asset['handle'] : '';
$module = isset($asset['module']) ? $asset['module'] : '';
$type = isset($asset['type']) ? $asset['type'] : 'both';
$deps = isset($asset['deps']) ? (array) $asset['deps'] : array();

if (empty($handle) || empty($module)) {
continue;
}

if ($type === 'css' || $type === 'both') {
self::enqueue_style($handle . '-css', $module, $deps);
}

if ($type === 'js' || $type === 'both') {
self::enqueue_script($handle, $module, $deps);
}
}
}
}