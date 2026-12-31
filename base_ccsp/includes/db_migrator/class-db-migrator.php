<?php
if (!defined('ABSPATH')) {
exit;
}

class CCSP_DB_Migration_TimeBudget extends Exception {
}

class CCSP_DB_Migrator {

const TRACK_FREE = 'free';
const TRACK_PRO = 'pro';

const VERSION_OPTION_FREE = 'ccsp_mailer_db_version_free';
const VERSION_OPTION_PRO = 'ccsp_mailer_db_version_pro';
const RUN_OPTION_FREE = 'ccsp_mailer_db_migrations_run_free';
const RUN_OPTION_PRO = 'ccsp_mailer_db_migrations_run_pro';

const LEGACY_RUN_OPTION = 'ccsp_mailer_db_migrations_run';
const LEGACY_VERSION_OPTION = 'ccsp_mailer_db_version';
const LEGACY_BUILD_OPTION = 'ccsp_mailer_db_migration_build';

const LOCK_NAME = 'ccsp_mailer_db_migration_lock';
const LOCK_TTL = 600;
const RESUME_HOOK = 'ccsp_mailer_db_migration_resume';
const DEFAULT_TIME_BUDGET = 20;

private $wpdb;

private $migrations_dirs = array();

private $migrations = array();

private $start_time = 0.0;

private $time_budget = 0;

public function __construct(string $free_migrations_dir = '', string $pro_migrations_dir = '') {
global $wpdb;
$this->wpdb = $wpdb;

$base = CCSP_MAILER_INCLUDES_DIR . 'db_migrator/';
$this->migrations_dirs = array(
self::TRACK_FREE => $free_migrations_dir !== '' ? $free_migrations_dir : $base . 'free/migrations/',
self::TRACK_PRO => $pro_migrations_dir !== '' ? $pro_migrations_dir : $base . 'pro/migrations/',
);

if (!has_action(self::RESUME_HOOK, array(__CLASS__, 'handle_resume'))) {
add_action(self::RESUME_HOOK, array(__CLASS__, 'handle_resume'));
}
}

public static function handle_resume(): void {
$migrator = new self();
$migrator->run_pending_migrations();
}

public function run_pending_migrations(): bool {
if ($this->is_locked()) {
$this->log('Migration skipped — another migration run is already in progress.');
return false;
}

if (!$this->acquire_lock()) {
$this->log('Unable to acquire migration lock.');
return false;
}

try {
$this->init_time_budget();

$this->migrate_legacy_state();

$completed_all = true;

foreach ($this->tracks_for_build() as $track) {

if (!$this->track_dir_exists($track)) {

$this->log(sprintf(
'Migrations folder for the %s track is missing — track skipped.',
$track
));
continue;
}

$this->discover_track($track);

$pending = $this->pending_migrations($track);

if (empty($pending)) {
continue;
}

foreach ($pending as $migration) {
$this->log(sprintf(
'[%s] Starting migration %04d: %s',
$track,
$migration->version(),
$migration->description()
));

try {
$result = $migration->up();
} catch (CCSP_DB_Migration_TimeBudget $e) {
$this->log(sprintf(
'[%s] Migration %04d paused — time budget reached (%s). Scheduling resume.',
$track,
$migration->version(),
$e->getMessage()
));
$this->schedule_resume();
$completed_all = false;
break 2;
}

if ($result !== true) {
throw new Exception(sprintf(
'%s track migration %s failed.',
esc_html(ucfirst($track)),
esc_html(sprintf('%04d', $migration->version()))
));
}

$this->mark_migration_run($track, $migration->version());

$this->log(sprintf(
'[%s] Completed migration %04d successfully.',
$track,
$migration->version()
));

if ($this->time_exceeded()) {
$this->log('Time budget reached between migrations; scheduling resume.');
$this->schedule_resume();
$completed_all = false;
break 2;
}
}
}

return $completed_all;
} catch (Throwable $exception) {

$this->log('Database migration failed: ' . $exception->getMessage());
return false;
} finally {
$this->release_lock();
}
}

private function discover_track(string $track): void {
$this->migrations[$track] = array();

$files = glob($this->migrations_dirs[$track] . 'migration-*.php');

if (!is_array($files) || empty($files)) {
return;
}

foreach ($files as $file) {
$meta = $this->parse_filename(basename($file), $track);

if (!$meta) {
continue;
}

require_once $file;

if (!class_exists($meta['class'])) {
throw new Exception(sprintf(
'Migration class %s not found for file %s.',
esc_html($meta['class']),
esc_html($file)
));
}

$migration = new $meta['class']($this);

if ($migration->version() !== $meta['version']) {
throw new Exception(sprintf(
'Migration version mismatch: file %s expects %s but the class returns %s.',
esc_html($file),
esc_html((string) $meta['version']),
esc_html((string) $migration->version())
));
}

if ($migration->track() !== $track) {
throw new Exception(sprintf(
'Migration track mismatch: file %s sits in the %s folder but its class declares track "%s".',
esc_html($file),
esc_html($track),
esc_html($migration->track())
));
}

$this->migrations[$track][] = $migration;
}

usort($this->migrations[$track], function ($a, $b) {
return $a->version() <=> $b->version();
});

$this->validate_sequence($track, $this->migrations[$track]);

$highest = $this->highest_discovered_version($track);
$target = $this->get_target_version($track);
if ($target > 0 && $highest < $target) {
$this->log(sprintf(
'[%s] Target version is %d but the highest migration file found is %d — a migration file is probably missing from this build.',
$track,
$target,
$highest
));
}
}

private function pending_migrations(string $track): array {
$run = $this->get_run_migrations($track);
$out = array();

if (empty($this->migrations[$track])) {
return $out;
}

foreach ($this->migrations[$track] as $migration) {
if (in_array($migration->version(), $run, true)) {
continue;
}
$out[] = $migration;
}

return $out;
}

public function is_pro_build(): bool {
return defined('CCSP_MAILER_ISPRO') && CCSP_MAILER_ISPRO;
}

public function tracks_for_build(): array {
if ($this->is_pro_build()) {
return array(self::TRACK_FREE, self::TRACK_PRO);
}

return array(self::TRACK_FREE);
}

private function track_dir_exists(string $track): bool {
return isset($this->migrations_dirs[$track]) && is_dir($this->migrations_dirs[$track]);
}

private function run_option(string $track): string {
return (self::TRACK_PRO === $track) ? self::RUN_OPTION_PRO : self::RUN_OPTION_FREE;
}

private function version_option(string $track): string {
return (self::TRACK_PRO === $track) ? self::VERSION_OPTION_PRO : self::VERSION_OPTION_FREE;
}

private function get_run_migrations(string $track): array {
$value = get_option($this->run_option($track), array());

if (!is_array($value)) {
return array();
}

$value = array_map('intval', $value);
$value = array_values(array_unique($value));
sort($value);

return $value;
}

private function mark_migration_run(string $track, int $version): void {
$run = $this->get_run_migrations($track);

if (in_array($version, $run, true)) {
return;
}

$run[] = $version;
sort($run);

update_option($this->run_option($track), $run);
update_option($this->version_option($track), $version);

update_option(
self::LEGACY_VERSION_OPTION,
max(
$this->get_stored_version(self::TRACK_FREE),
$this->get_stored_version(self::TRACK_PRO)
)
);
}

private function highest_discovered_version(string $track): int {
if (empty($this->migrations[$track])) {
return 0;
}

$highest = 0;
foreach ($this->migrations[$track] as $migration) {
$highest = max($highest, $migration->version());
}

return $highest;
}

public function get_stored_version(string $track): int {
return $this->normalize_version(get_option($this->version_option($track), '0'));
}

public function get_target_version(string $track): int {
if (self::TRACK_PRO === $track) {
if (defined('CCSP_MAILER_DB_VERSION_PRO')) {
return $this->normalize_version(constant('CCSP_MAILER_DB_VERSION_PRO'));
}
return 0;
}

if (defined('CCSP_MAILER_DB_VERSION_FREE')) {
return $this->normalize_version(constant('CCSP_MAILER_DB_VERSION_FREE'));
}

if (defined('CCSP_MAILER_DB_VERSION')) {
return $this->normalize_version(constant('CCSP_MAILER_DB_VERSION'));
}

return 0;
}

public function has_pending_work(): bool {

if (get_option(self::LEGACY_RUN_OPTION, null) !== null) {
return true;
}

foreach ($this->tracks_for_build() as $track) {
$run = $this->get_run_migrations($track);
$max_run = empty($run) ? 0 : max($run);

if ($max_run < $this->get_target_version($track)) {
return true;
}
}

return false;
}

private function migrate_legacy_state(): void {
$legacy_run = get_option(self::LEGACY_RUN_OPTION, null);

if (!is_array($legacy_run)) {
return;
}

$legacy_run = array_values(array_map('intval', $legacy_run));
$legacy_build = (string) get_option(self::LEGACY_BUILD_OPTION, '');

$existing_free = get_option(self::RUN_OPTION_FREE, null);
if (null === $existing_free || !is_array($existing_free)) {
update_option(self::RUN_OPTION_FREE, $legacy_run);
update_option(self::VERSION_OPTION_FREE, $legacy_run ? max($legacy_run) : 0);
}

if ('pro' === $legacy_build) {
$existing_pro = get_option(self::RUN_OPTION_PRO, null);
if (null === $existing_pro || !is_array($existing_pro)) {
update_option(self::RUN_OPTION_PRO, $legacy_run);
update_option(self::VERSION_OPTION_PRO, $legacy_run ? max($legacy_run) : 0);
}
}

delete_option(self::LEGACY_RUN_OPTION);
delete_option(self::LEGACY_BUILD_OPTION);

$this->log('Converted legacy single-track migration state into the dual free/pro tracks.');
}

private function init_time_budget(): void {
$this->start_time = microtime(true);

$max_exec = @ini_get('max_execution_time');
$max_exec = (int) $max_exec;

if ($max_exec <= 0 || $max_exec > 120) {
$budget = self::DEFAULT_TIME_BUDGET;
} else {
$budget = (int) round($max_exec * 0.70);
$budget = max(10, min(50, $budget));
}

$override = (int) apply_filters('ccsp_mailer_db_migration_time_budget', 0);
if ($override > 0) {
$budget = $override;
}

$this->time_budget = $budget;
}

private function time_exceeded(): bool {
if ($this->time_budget <= 0) {
return false;
}
return (microtime(true) - $this->start_time) >= $this->time_budget;
}

public function check_time_budget(): void {
if ($this->time_exceeded()) {
throw new CCSP_DB_Migration_TimeBudget('time budget reached');
}
$this->refresh_lock();
}

private function schedule_resume(): void {
if (!wp_next_scheduled(self::RESUME_HOOK)) {
wp_schedule_single_event(time() + 60, self::RESUME_HOOK);
}
}

public function is_locked(): bool {
return get_transient(self::LOCK_NAME) !== false;
}

private function acquire_lock(): bool {
if ($this->is_locked()) {
return false;
}

return set_transient(self::LOCK_NAME, time(), self::LOCK_TTL);
}

private function refresh_lock(): void {
set_transient(self::LOCK_NAME, time(), self::LOCK_TTL);
}

private function release_lock(): void {
delete_transient(self::LOCK_NAME);
}

private function parse_filename(string $filename, string $track): ?array {
if (!preg_match('/^migration-(\d{4})-([a-z0-9-]+)\.php$/i', $filename, $matches)) {
return null;
}

$version = intval($matches[1]);

$slug = implode('_', array_map('ucfirst', explode('-', $matches[2])));

$class = 'CCSP_DB_Migration_' . ucfirst($track) . '_'
. str_pad((string) $version, 4, '0', STR_PAD_LEFT)
. '_' . $slug;

return array(
'version' => $version,
'class' => $class,
);
}

private function validate_sequence(string $track, array $migrations): void {
$expected = 0;

foreach ($migrations as $migration) {
$expected++;

if ($migration->version() !== $expected) {
throw new Exception(sprintf(
'%s migrations must be sequential starting at 0001. Expected %s, found %s.',
esc_html(ucfirst($track)),
esc_html(sprintf('%04d', $expected)),
esc_html(sprintf('%04d', $migration->version()))
));
}
}
}

private function normalize_version($value): int {
if (is_numeric($value)) {
return intval($value);
}

if (is_string($value) && preg_match('/^(\d+)/', $value, $matches)) {
return intval($matches[1]);
}

return 0;
}

private function log(string $message): void {
if (class_exists('CCSP_Logger') && method_exists('CCSP_Logger', 'log')) {
ccsp_Log('[DB Migrator] ' . $message, 'db_migrator');
return;
}

;
}
}