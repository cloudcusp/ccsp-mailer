<?php

if (!defined('ABSPATH')) { exit; }

class CCSP_Mailer_Email_Verifier {

protected $disposable_domains = array(

'mailinator.com','10minutemail.com','10minutemail.net','10minutemail.org',
'tempmail.com','tempmail.net','temp-mail.org','temp-mail.io',
'yopmail.com','guerrillamail.com','guerrillamail.net','guerrillamail.org',
'guerrillamailblock.com','sharklasers.com','grr.la',

'throwawaymail.com','getnada.com','trashmail.com','trashmail.net',
'maildrop.cc','moakt.com','dispostable.com','mailcatch.com',
'spamgourmet.com','temporary-mail.net','fakeinbox.com',
'mintemail.com','inboxbear.com','spambox.xyz','mytrashmail.com',

'emailondeck.com','tempail.com','temp-mail.io','tempr.email',
'burnermail.io','disposablemail.com','dropmail.me','dropmail.xyz',
'mailnesia.com','mailnull.com','spamdecoy.net','trashmail.de',
'tmpmail.org','tempinbox.com','mail-temp.com',

'example.com','example.org','example.net','test.com','test.org',
'mail.test','invalid.com','localhost'
);

protected $free_providers = array(

'gmail.com','googlemail.com','yahoo.com','yahoo.co.in','yahoo.co.uk',
'hotmail.com','outlook.com','live.com','msn.com','aol.com',
'icloud.com','me.com','mac.com',

'protonmail.com','proton.me','tutanota.com','tutanota.de',
'mailfence.com','disroot.org','riseup.net','posteo.de',

'zoho.com','zohomail.com','yandex.com','yandex.ru',
'fastmail.com','gmx.com','gmx.net','mail.com','inbox.com',

'rediffmail.com','indiatimes.com','sify.com',
'naver.com','daum.net','qq.com','163.com','126.com',

'hushmail.com','runbox.com','mailbox.org','laposte.net',
'web.de','orange.fr','free.fr','libero.it',

'example.com','example.org','example.net','test.com'
);

protected $role_localparts = array(

'admin','administrator','support','help','info','contact','sales',
'billing','accounts','payments','finance',

'postmaster','webmaster','hostmaster','abuse','security','noc',
'mailer-daemon','daemon',

'noreply','no-reply','donotreply','do-not-reply','reply',
'newsletter','notifications','alerts','updates',

'hr','jobs','careers','team','office','marketing','media',
'press','legal','compliance','service','customerservice',

'hello','hi','inquiry','enquiry','feedback','supportdesk',

'admin1','admin2','info1','support1'
);

protected $dns_cache = array();

protected $config = array(
'enable_dns_cache' => true,
'cache_ttl' => 3600,
'enable_strict_mode' => false,
);

public function __construct(array $config = array()) {

$this->config = array_merge($this->config, $config);

if (!empty($config['disposable_domains']) && is_array($config['disposable_domains'])) {
$this->disposable_domains = array_unique(array_merge($this->disposable_domains, $config['disposable_domains']));
}

if (!empty($config['free_providers']) && is_array($config['free_providers'])) {
$this->free_providers = array_unique(array_merge($this->free_providers, $config['free_providers']));
}

if (!empty($config['role_localparts']) && is_array($config['role_localparts'])) {
$this->role_localparts = array_unique(array_merge($this->role_localparts, $config['role_localparts']));
}
}

public function verify(string $email): array {

$email = $this->normalize_email($email);
$now = current_time('mysql');

$attributes = array();
$warnings = array();

$attributes['is_syntax_valid'] = $this->is_syntax_valid($email) ? 1 : 0;

$attributes['domain'] = $this->extract_domain($email);

$attributes['has_mx_record'] = 0;
$attributes['has_a_record'] = 0;
$attributes['has_aaaa_record'] = 0;

if ($attributes['is_syntax_valid'] && !empty($attributes['domain'])) {

$attributes['has_mx_record'] = $this->has_mx_record($attributes['domain']) ? 1 : 0;
$attributes['has_a_record'] = $this->has_a_record($attributes['domain']) ? 1 : 0;
$attributes['has_aaaa_record'] = $this->has_aaaa_record($attributes['domain']) ? 1 : 0;

if (!$attributes['has_mx_record']) {
$warnings[] = 'No MX record found for domain';
}
}

$attributes['is_disposable'] = $this->is_disposable($attributes['domain']) ? 1 : 0;
$attributes['is_role_based'] = $this->is_role_based($email) ? 1 : 0;
$attributes['is_free_provider'] = $this->is_free_provider($attributes['domain']) ? 1 : 0;

if ($attributes['is_disposable']) {
$warnings[] = 'Disposable/temporary email domain';
}
if ($attributes['is_role_based']) {
$warnings[] = 'Role-based or generic address';
}
if ($attributes['is_free_provider']) {
$warnings[] = 'Free email provider';
}

$smtp_status = 'unverified';

$score = $this->calculate_score($attributes);

$status_result = $this->determine_status($attributes, $score);
$status = $status_result['status'];
$error = $status_result['error'];

$report = array(
'email' => $email,
'domain' => $attributes['domain'],
'attributes' => $attributes,
'status' => $status,
'score' => intval($score),
'smtp_status' => $smtp_status,
'error_message' => $error,
'verified_at' => $now,
'warnings' => $warnings
);

return $report;
}

public function verify_batch(array $emails): array {
$results = array();
foreach ($emails as $email) {
$results[] = $this->verify($email);
}
return $results;
}

protected function normalize_email(string $email): string {
return trim(strtolower(preg_replace('/\s+/', '', $email)));
}

public function extract_domain(string $email): string {
if (strpos($email, '@') === false) {
return '';
}
$parts = explode('@', $email);
return isset($parts[1]) ? strtolower($parts[1]) : '';
}

public function is_syntax_valid(string $email): bool {
if (empty($email)) {
return false;
}

$is_valid = (bool) filter_var($email, FILTER_VALIDATE_EMAIL);

if ($is_valid && !empty($this->config['enable_strict_mode'])) {

$parts = explode('@', $email);
if (strlen($parts[0]) > 64 || strlen($email) > 254) {
return false;
}
}

return $is_valid;
}

public function has_mx_record(string $domain): bool {
if (empty($domain) || !function_exists('checkdnsrr')) {
return false;
}

$cache_key = 'mx_' . $domain;
if ($this->config['enable_dns_cache'] && isset($this->dns_cache[$cache_key])) {
return $this->dns_cache[$cache_key];
}

$result = @checkdnsrr($domain, 'MX');

if ($this->config['enable_dns_cache']) {
$this->dns_cache[$cache_key] = $result;
}

return $result;
}

public function has_a_record(string $domain): bool {
if (empty($domain) || !function_exists('dns_get_record')) {
return false;
}

$cache_key = 'a_' . $domain;
if ($this->config['enable_dns_cache'] && isset($this->dns_cache[$cache_key])) {
return $this->dns_cache[$cache_key];
}

$records = @dns_get_record($domain, DNS_A);
$result = !empty($records) && is_array($records);

if ($this->config['enable_dns_cache']) {
$this->dns_cache[$cache_key] = $result;
}

return $result;
}

public function has_aaaa_record(string $domain): bool {
if (empty($domain) || !function_exists('dns_get_record')) {
return false;
}

$cache_key = 'aaaa_' . $domain;
if ($this->config['enable_dns_cache'] && isset($this->dns_cache[$cache_key])) {
return $this->dns_cache[$cache_key];
}

$records = @dns_get_record($domain, DNS_AAAA);
$result = !empty($records) && is_array($records);

if ($this->config['enable_dns_cache']) {
$this->dns_cache[$cache_key] = $result;
}

return $result;
}

public function is_disposable(?string $domain): bool {
if (empty($domain)) {
return false;
}

$domain_lower = strtolower($domain);

if (in_array($domain_lower, $this->disposable_domains, true)) {
return true;
}

foreach ($this->disposable_domains as $disposable) {
if (substr($domain_lower, -strlen($disposable)) === $disposable) {
return true;
}
}

return false;
}

public function is_role_based(string $email): bool {
if (empty($email) || strpos($email, '@') === false) {
return false;
}

$local = strtolower(strtok($email, '@'));

if (in_array($local, $this->role_localparts, true)) {
return true;
}

foreach ($this->role_localparts as $role) {
if (strpos($local, $role) === 0 && strlen($local) > strlen($role)) {
$remainder = substr($local, strlen($role));

if (preg_match('/^[-_0-9]/', $remainder)) {
return true;
}
}
}

return false;
}

public function is_free_provider(?string $domain): bool {
if (empty($domain)) {
return false;
}

$domain_lower = strtolower($domain);
return in_array($domain_lower, $this->free_providers, true);
}

public function calculate_score(array $attributes): int {

if (empty($attributes['is_syntax_valid'])) {
return 0;
}

if (empty($attributes['has_mx_record'])) {
return 0;
}

if (!empty($attributes['is_disposable'])) {
return 0;
}

if (!empty($attributes['is_role_based'])) {
return 0;
}

$score = 0;
$max_possible = 100;

$this->config = array_merge(
array(
'enable_catch_all_detection' => false,
'enable_smtp_verification' => false,
'enable_domain_age_check' => false,
'enable_risk_scoring' => true,
'enable_strict_scoring' => false,
),
$this->config
);

$score += 20;

if (!empty($attributes['has_mx_record'])) {
$score += 25;
}

if (!empty($attributes['has_a_record']) || !empty($attributes['has_aaaa_record'])) {
$score += 8;
}

if (empty($attributes['is_free_provider'])) {
$score += 8;
}

if ($this->config['enable_catch_all_detection']) {
$is_catch_all = $this->detect_catch_all_domain($attributes['domain'] ?? '');
if (!$is_catch_all && !empty($attributes['domain'])) {
$score += 8;
} elseif ($is_catch_all && $this->config['enable_strict_scoring']) {
$score -= 5;
}
} else {

$score += 8;
}

if ($this->config['enable_smtp_verification']) {
$attributes['smtp_validity'] = $this->verify_smtp_address(
$attributes['email'] ?? '',
$attributes['domain'] ?? ''
);
if (!empty($attributes['smtp_validity'])) {
$score += 12;
} else {
$score -= 8;
}
}

if ($this->config['enable_domain_age_check']) {
$domain_age_score = $this->calculate_domain_age_score($attributes['domain'] ?? '');
$score += $domain_age_score;
} else {

$score += 3;
}

if ($this->config['enable_risk_scoring']) {
$risk_score = $this->calculate_risk_score(
$attributes['email'] ?? '',
$attributes['domain'] ?? ''
);
if ($risk_score <= 0.3) {
$score += 4;
} elseif ($risk_score >= 0.7) {
return 0;
} else {
$score += 2;
}
} else {
$score += 4;
}

$score = max(0, min(100, intval($score)));

$attributes['calculated_score'] = $score;
$attributes['score_components'] = $this->get_score_breakdown($attributes);

return $score;
}

protected function detect_catch_all_domain(string $domain): bool {
if (empty($domain)) {
return false;
}

if (!function_exists('checkdnsrr')) {
return false;
}

$cache_key = 'catchall_' . $domain;
if ($this->config['enable_dns_cache'] && isset($this->dns_cache[$cache_key])) {
return $this->dns_cache[$cache_key];
}

$test_email = 'test_' . uniqid() . '@' . $domain;
$result = false;

if (function_exists('gethostbyname')) {
$host = @gethostbyname($domain);
if ($host !== $domain) {

$result = false;
}
}

if ($this->config['enable_dns_cache']) {
$this->dns_cache[$cache_key] = $result;
}

return $result;
}

protected function verify_smtp_address(string $email, string $domain): bool {
if (empty($email) || empty($domain)) {
return false;
}

$cache_key = 'smtp_' . $email;
if ($this->config['enable_dns_cache'] && isset($this->dns_cache[$cache_key])) {
return $this->dns_cache[$cache_key];
}

$result = false;

try {

if ( function_exists( 'getmxrr' ) ) {
$mxhosts = array();
getmxrr( $domain, $mxhosts );

if ( ! empty( $mxhosts ) ) {

$host = $mxhosts[0];

// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fsockopen, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Raw TCP socket required for SMTP MX RCPT TO verification.
$connection = fsockopen( $host, 25, $errno, $errstr, 10 );

if ( false !== $connection ) {

$response = fgets( $connection, 1024 );

if ( false !== $response && false !== strpos( $response, '220' ) ) {

fwrite( $connection, "EHLO verification.local\r\n" );
$response = fgets( $connection, 1024 );

fwrite( $connection, "MAIL FROM: <verify@verification.local>\r\n" );
$response = fgets( $connection, 1024 );

fwrite( $connection, 'RCPT TO: <' . $email . ">\r\n" );
$response = fgets( $connection, 1024 );

$result = ( false !== $response && false !== strpos( $response, '250' ) );

fwrite( $connection, "QUIT\r\n" );
fclose( $connection );
} else {
fclose( $connection );
}
}
// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fsockopen, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.WP.AlternativeFunctions.file_system_operations_fclose
}
}

} catch (Exception $e) {

$result = false;
}

if ($this->config['enable_dns_cache']) {
$this->dns_cache[$cache_key] = $result;
}

return $result;
}

protected function calculate_domain_age_score(string $domain): int {
if (empty($domain)) {
return 0;
}

$cache_key = 'age_' . $domain;
if ($this->config['enable_dns_cache'] && isset($this->dns_cache[$cache_key])) {
return $this->dns_cache[$cache_key];
}

$score = 0;

try {

$domain_created = $this->get_domain_creation_date($domain);

if (!empty($domain_created)) {
$creation_timestamp = strtotime($domain_created);
$now = time();
$age_days = ($now - $creation_timestamp) / 86400;

if ($age_days > (365 * 5)) {
$score = 5;
} elseif ($age_days > 365) {
$score = 4;
} elseif ($age_days > 180) {
$score = 3;
} elseif ($age_days > 90) {
$score = 2;
} else {
$score = 0;
}
}
} catch (Exception $e) {

$score = 2;
}

if ($this->config['enable_dns_cache']) {
$this->dns_cache[$cache_key] = $score;
}

return $score;
}

protected function get_domain_creation_date(string $domain): ?string {

$domain = preg_replace('/^www\./', '', $domain);

try {

if (function_exists('shell_exec') && PHP_OS_FAMILY === 'Linux') {
$output = @shell_exec('whois ' . escapeshellarg($domain) . ' 2>/dev/null');

if (!empty($output)) {

if (preg_match('/Creation Date|Created Date|Domain Registration Date|created:\s*(\d{4}-\d{2}-\d{2})/i', $output, $matches)) {
return $matches[1] ?? null;
}
}
}
} catch (Exception $e) {

}

return null;
}

protected function calculate_risk_score(string $email, string $domain): float {
$risk_score = 0.0;
$max_risk = 1.0;

$local = strtolower(strtok($email, '@'));

$spam_trap_keywords = array(
'abuse', 'noreply', 'no-reply', 'donotreply', 'do-not-reply',
'mailer-daemon', 'postmaster', 'hostmaster', 'nobody', 'root',
'sysadmin', 'webmaster', 'admin', 'test', 'trap', 'honeypot'
);

foreach ($spam_trap_keywords as $keyword) {
if (strpos($local, $keyword) !== false) {
$risk_score += 0.15;
break;
}
}

if (preg_match('/(.)\1{3,}/', $local)) {
$risk_score += 0.10;
}

if (preg_match('/\d{6,}/', $local)) {
$risk_score += 0.08;
}

if (strlen($local) < 2 || strlen($local) > 50) {
$risk_score += 0.05;
}

$high_risk_tlds = array('.tk', '.ml', '.ga', '.cf', '.su', '.info');
foreach ($high_risk_tlds as $tld) {
if (substr($domain, -strlen($tld)) === $tld) {
$risk_score += 0.12;
break;
}
}

if (!empty($this->dns_cache['age_' . $domain]) && $this->dns_cache['age_' . $domain] === 0) {
$risk_score += 0.10;
}

$phishing_patterns = array(
'verify', 'confirm', 'validate', 'update', 'secure', 'account',
'billing', 'payment', 'alert', 'urgent', 'action', 'required'
);

foreach ($phishing_patterns as $pattern) {
if (strpos($local, $pattern) !== false) {
$risk_score += 0.08;
break;
}
}

$risk_score = min($max_risk, $risk_score);

return $risk_score;
}

protected function get_score_breakdown(array $attributes): array {
return array(
'syntax_validity' => (int) (!empty($attributes['is_syntax_valid']) * 20),
'mx_record' => (int) (!empty($attributes['has_mx_record']) * 25),
'network_presence' => (int) ((!empty($attributes['has_a_record']) || !empty($attributes['has_aaaa_record'])) * 8),
'business_email' => (int) (empty($attributes['is_free_provider']) * 8),
'catch_all_check' => (int) ($this->config['enable_catch_all_detection'] * 8),
'domain_age' => (int) ($this->config['enable_domain_age_check'] * 5),
'risk_assessment' => (int) ($this->config['enable_risk_scoring'] * 4),
);
}

protected function determine_status(array $attributes, int $score = 0): array {

if (empty($attributes['is_syntax_valid'])) {
return array(
'status' => 'failed',
'error' => 'Invalid email syntax'
);
}

if (empty($attributes['has_mx_record'])) {
return array(
'status' => 'invalid',
'error' => 'No MX records found for domain - email not deliverable'
);
}

if (!empty($attributes['is_disposable'])) {
return array(
'status' => 'invalid',
'error' => 'Disposable or temporary email domain'
);
}

if (!empty($attributes['is_role_based'])) {
return array(
'status' => 'invalid',
'error' => 'Role-based or generic address (not individual user)'
);
}

if (
empty($attributes['has_mx_record']) &&
empty($attributes['has_a_record']) &&
empty($attributes['has_aaaa_record'])
) {
return array(
'status' => 'invalid',
'error' => 'No DNS records found for domain'
);
}

if ($score <= 0) {
return array(
'status' => 'failed',
'error' => 'Email validation failed'
);
}

if ($score < 50) {
return array(
'status' => 'invalid',
'error' => 'Email validation failed (low quality score)'
);
}

if ($score < 75) {
return array(
'status' => 'unverified',
'error' => ''
);
}

return array(
'status' => 'valid',
'error' => ''
);
}

public function clear_dns_cache(): void {
$this->dns_cache = array();
}

public function get_dns_cache(): array {
return $this->dns_cache;
}

public function add_disposable_domain(string $domain): void {
$domain = strtolower(trim($domain));
if (!empty($domain) && !in_array($domain, $this->disposable_domains, true)) {
$this->disposable_domains[] = $domain;
}
}

public function add_free_provider(string $domain): void {
$domain = strtolower(trim($domain));
if (!empty($domain) && !in_array($domain, $this->free_providers, true)) {
$this->free_providers[] = $domain;
}
}

public function add_role_localpart(string $localpart): void {
$localpart = strtolower(trim($localpart));
if (!empty($localpart) && !in_array($localpart, $this->role_localparts, true)) {
$this->role_localparts[] = $localpart;
}
}
}