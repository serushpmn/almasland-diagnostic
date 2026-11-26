<?php
/**
 * Dependency-free checks for the pure diagnostic rules.
 *
 * Run with: php tests/run.php
 *
 * @package AlmaslandDiagnostic
 */

use Almasland\Diagnostic\Core\Settings;
use Almasland\Diagnostic\Database\IndexAudit;
use Almasland\Diagnostic\Database\TableStats;
use Almasland\Diagnostic\Performance\ComponentResolver;
use Almasland\Diagnostic\Performance\PerformanceAggregator;
use Almasland\Diagnostic\Performance\QuerySummary;
use Almasland\Diagnostic\Performance\RequestClassifier;
use Almasland\Diagnostic\Recommendations\Engine;
use Almasland\Diagnostic\Recommendations\Finding;
use Almasland\Diagnostic\Reports\ScoreCalculator;
use Almasland\Diagnostic\Server\PhpSupport;
use Almasland\Diagnostic\Storage\Retention;
use Almasland\Diagnostic\Support\Bytes;
use Almasland\Diagnostic\Support\CsvGuard;
use Almasland\Diagnostic\Support\Json;
use Almasland\Diagnostic\Support\Medians;
use Almasland\Diagnostic\Support\RequestPath;
use Almasland\Diagnostic\Support\SqlRedactor;
use Almasland\Diagnostic\Support\UrlPolicy;

define( 'ABSPATH', __DIR__ . '/' );

require dirname( __DIR__ ) . '/includes/Autoloader.php';
\Almasland\Diagnostic\Autoloader::register( dirname( __DIR__ ) . '/includes/' );

$failed = 0;

/**
 * @param bool   $condition Condition.
 * @param string $message   Failure text.
 */
function ald_check( $condition, $message ) {
	global $failed;
	if ( ! $condition ) {
		$failed++;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

$php74 = PhpSupport::assess( '7.4.33', '2026-11-26' );
ald_check( $php74['status'] === 'eol', 'PHP 7.4 is end of life on 2026-11-26' );
$php82 = PhpSupport::assess( '8.2.27', '2026-11-26' );
ald_check( $php82['status'] === 'ending_soon', 'PHP 8.2 security support ends 2026-12-31' );
$php83 = PhpSupport::assess( '8.3.10', '2026-11-26' );
ald_check( $php83['status'] === 'supported', 'PHP 8.3 is still supported' );
$php86 = PhpSupport::assess( '8.6.0', '2026-11-26' );
ald_check( $php86['status'] === 'unlisted', 'Newer than the calendar is unlisted, not invented as EOL' );

ald_check( Bytes::fromIni( '256M' ) === 268435456, '256M parses to bytes' );
ald_check( Bytes::fromIni( '-1' ) === -1, 'unlimited memory stays -1' );

ald_check( strpos( SqlRedactor::redact( "SELECT * FROM wp_users WHERE user_email = 'a@b.com' AND ID = 15" ), 'a@b.com' ) === false, 'SQL redaction removes quoted email' );
ald_check( strpos( SqlRedactor::redact( "SELECT * FROM wp_users WHERE user_email = 'a@b.com' AND ID = 15" ), '15' ) === false, 'SQL redaction removes numbers' );

ald_check(
	RequestPath::fromRequest(
		array( 'REQUEST_URI' => '/checkout/?password=secret&add-to-cart=9' ),
		array()
	) === '/checkout/',
	'Request path drops the query string'
);
ald_check(
	RequestPath::fromRequest(
		array( 'REQUEST_URI' => '/wp-admin/admin.php?page=almasland-diagnostic-database&x=1' ),
		array( 'page' => 'almasland-diagnostic-database' )
	) === '/wp-admin/admin.php?page=almasland-diagnostic-database',
	'Known diagnostic page is kept'
);
ald_check(
	RequestPath::fromRequest(
		array( 'REQUEST_URI' => '/wp-admin/admin.php?page=../../evil&token=abc' ),
		array( 'page' => '../../evil' )
	) === '/wp-admin/admin.php',
	'Unknown admin page arguments are dropped'
);

ald_check( CsvGuard::cell( '=HYPERLINK("http://evil")' )[0] === "'", 'CSV formula cells are prefixed' );
ald_check( CsvGuard::cell( 'safe' ) === 'safe', 'Ordinary CSV cells stay unchanged' );

ald_check( Retention::cutoff( 0, 86400 * 10 ) === Retention::cutoff( 1, 86400 * 10 ), 'Retention days cannot be zero' );
ald_check( Retention::cutoff( 99999, 86400 * 10 ) === Retention::cutoff( 3650, 86400 * 10 ), 'Retention days are capped' );

ald_check( UrlPolicy::isHttpUrlOnHost( 'https://almasland.com/shop/', 'almasland.com' ), 'Same host is allowed' );
ald_check( ! UrlPolicy::isHttpUrlOnHost( 'https://evil.example/shop/', 'almasland.com' ), 'Other hosts are rejected' );
ald_check( ! UrlPolicy::isHttpUrlOnHost( 'file:///etc/passwd', 'almasland.com' ), 'Non-HTTP schemes are rejected' );
ald_check( ! UrlPolicy::isHttpUrlOnHost( 'http://169.254.169.254/latest', 'almasland.com' ), 'Metadata host is rejected' );

$roots = array(
	'self'    => '/var/www/wp-content/plugins/almasland-diagnostic/',
	'plugins' => '/var/www/wp-content/plugins',
	'mu'      => '/var/www/wp-content/mu-plugins',
	'themes'  => '/var/www/wp-content/themes',
	'content' => '/var/www/wp-content',
);
$trace = array(
	array( 'file' => '/var/www/wp-includes/class-wpdb.php' ),
	array( 'file' => '/var/www/wp-content/plugins/woocommerce/includes/class-wc-cart.php' ),
	array( 'file' => '/var/www/wp-includes/class-wp-query.php' ),
);
$component = ComponentResolver::fromTrace( $trace, $roots );
ald_check( $component['key'] === 'plugin:woocommerce', 'File trace attributes the plugin, not core underneath it' );

$caller = "include_once('/plugins/woocommerce/woocommerce.php'), WP_Query->get_posts, include_once('/plugins/almasland-diagnostic/almasland-diagnostic.php')";
$from_caller = ComponentResolver::fromCaller( $caller );
ald_check( $from_caller['key'] === 'plugin:woocommerce', 'Caller string ignores this plugin and keeps the other plugin' );
ald_check( ComponentResolver::fromCaller( "require('/wp-includes/class-wp-query.php')" )['type'] === 'core', 'Core caller is core' );
ald_check( ComponentResolver::fromCaller( "include('/themes/flavor/functions.php')" )['type'] === 'theme', 'Theme caller is the theme' );

$summary = QuerySummary::build(
	array(
		array( "SELECT ID FROM wp_posts WHERE ID = 5 AND post_title = 'secret'", 0.01, "include('/plugins/woocommerce/woocommerce.php')", 0, array() ),
		array( "SELECT ID FROM wp_posts WHERE ID = 5 AND post_title = 'secret'", 0.01, "include('/plugins/woocommerce/woocommerce.php')", 0, array() ),
		array( 'SELECT 1', 0.002, "include('/plugins/almasland-diagnostic/file.php')", 0, array( 'ald_component' => array( 'key' => 'self', 'label' => 'Almasland Diagnostic', 'type' => 'self', 'via' => 'file_trace' ) ) ),
	),
	50
);
ald_check( $summary['self_queries_excluded'] === 1, 'Self queries are excluded from component totals' );
ald_check( $summary['components'][0]['key'] === 'plugin:woocommerce', 'Remaining queries belong to WooCommerce' );
ald_check( strpos( $summary['duplicates'][0]['sql'], 'secret' ) === false, 'Duplicate evidence does not keep the literal' );

$aggregate = PerformanceAggregator::summarize(
	array(
		array(
			'created_at'      => '2026-11-26 10:00:00',
			'request_type'    => 'frontend',
			'duration_ms'     => 1800,
			'query_count'     => 220,
			'query_time_ms'   => 40,
			'query_log_scope' => 'full',
			'profiled'        => 0,
			'peak_memory_bytes' => 100,
			'http_failure_count' => 0,
			'collector_ms'    => 1,
			'summary'         => '{"duration_reliable":true,"components":[{"key":"plugin:woocommerce","label":"woocommerce","type":"plugin","query_time_ms":30,"query_count":10},{"key":"core","label":"WordPress Core","type":"core","query_time_ms":10,"query_count":2}]}',
		),
		array(
			'created_at'      => '2026-11-26 10:01:00',
			'request_type'    => 'frontend',
			'duration_ms'     => 1900,
			'query_count'     => 210,
			'query_time_ms'   => 50,
			'query_log_scope' => 'full',
			'profiled'        => 0,
			'peak_memory_bytes' => 100,
			'http_failure_count' => 0,
			'collector_ms'    => 1,
			'summary'         => '{"duration_reliable":true}',
		),
		array(
			'created_at'      => '2026-11-26 10:02:00',
			'request_type'    => 'frontend',
			'duration_ms'     => 1700,
			'query_count'     => 200,
			'query_time_ms'   => 45,
			'query_log_scope' => 'full',
			'profiled'        => 0,
			'peak_memory_bytes' => 100,
			'http_failure_count' => 0,
			'collector_ms'    => 1,
			'summary'         => '{"duration_reliable":true}',
		),
		array(
			'created_at'      => '2026-11-26 10:03:00',
			'request_type'    => 'frontend',
			'duration_ms'     => 1600,
			'query_count'     => 190,
			'query_time_ms'   => 30,
			'query_log_scope' => 'full',
			'profiled'        => 0,
			'peak_memory_bytes' => 100,
			'http_failure_count' => 0,
			'collector_ms'    => 1,
			'summary'         => '{"duration_reliable":true}',
		),
		array(
			'created_at'      => '2026-11-26 10:03:30',
			'request_type'    => 'frontend',
			'duration_ms'     => 1750,
			'query_count'     => 205,
			'query_time_ms'   => 42,
			'query_log_scope' => 'full',
			'profiled'        => 0,
			'peak_memory_bytes' => 100,
			'http_failure_count' => 0,
			'collector_ms'    => 1,
			'summary'         => '{"duration_reliable":true}',
		),
		array(
			'created_at'      => '2026-11-26 10:04:00',
			'request_type'    => 'frontend',
			'duration_ms'     => 9000,
			'query_count'     => 400,
			'query_time_ms'   => 800,
			'query_log_scope' => 'full',
			'profiled'        => 1,
			'peak_memory_bytes' => 100,
			'http_failure_count' => 0,
			'collector_ms'    => 1,
			'summary'         => '{"duration_reliable":true}',
		),
	)
);
ald_check( $aggregate['latency_sample_count'] === 5, 'Profiled requests are excluded from the latency sample count' );

$engine  = new Engine();
$context = array(
	'environment' => array(
		'php_version'        => '7.4.33',
		'php_support'        => $php74,
		'memory_limit_bytes' => 268435456,
		'display_errors'     => false,
		'wp_debug_display'   => false,
		'max_execution_time' => 120,
		'max_input_vars'     => 5000,
		'opcache'            => array( 'state' => 'enabled', 'reason' => '' ),
		'object_cache'       => true,
		'woocommerce'        => true,
		'observed_memory'    => array( 'samples' => 0 ),
	),
	'database'    => array( 'available' => false ),
	'performance' => $aggregate,
	'cron'        => array( 'available' => false ),
);
$findings = $engine->evaluate( $context );
$ids      = array();
foreach ( $findings as $finding ) {
	$ids[] = $finding['issue_id'];
}
ald_check( in_array( 'php.version.eol', $ids, true ), 'EOL PHP produces a finding' );
ald_check( in_array( 'perf.queries.many_but_fast', $ids, true ), 'High query count with low query time is not called the cause of slowness' );
ald_check( ! in_array( 'perf.database.share', $ids, true ), 'A small query-time share does not become a database-cause finding' );

$fast_only = $aggregate;
$fast_only['frontend']['median_ms'] = 200;
$fast_only['frontend']['samples']   = 5;
$fast_only['combined']              = $fast_only['frontend'];
$no_latency = $engine->evaluate(
	array(
		'environment' => array( 'php_version' => '8.3.1', 'php_support' => $php83, 'memory_limit_bytes' => 268435456, 'woocommerce' => false, 'opcache' => array( 'state' => 'unavailable' ), 'observed_memory' => array( 'samples' => 0 ) ),
		'database'    => array( 'available' => false ),
		'performance' => array(
			'frontend' => array( 'samples' => 2, 'median_ms' => 50, 'p95_ms' => 50, 'median_queries' => 10, 'median_query_time_ms' => null, 'query_time_samples' => 0 ),
			'combined' => array( 'samples' => 2, 'median_ms' => 50, 'p95_ms' => 50, 'median_queries' => 10, 'median_query_time_ms' => null, 'query_time_samples' => 0 ),
			'components'=> array(),
			'duplicates'=> array(),
			'http_failures' => 0,
		),
		'cron'        => array( 'available' => false ),
	)
);
ald_check( $no_latency === array() || ! in_array( 'perf.latency.frontend', array_column( $no_latency, 'issue_id' ), true ), 'Two samples do not create a latency finding' );

$score = ( new ScoreCalculator() )->calculate(
	array(
		'server'      => true,
		'database'    => false,
		'performance' => false,
		'security'    => false,
		'reasons'     => array(
			'database'    => 'No scan',
			'performance' => 'Not enough samples',
			'security'    => 'Security monitoring is not active',
		),
	),
	$findings
);
ald_check( $score['security'] === null, 'Security score is not invented' );
ald_check( $score['performance'] === null, 'Performance score stays unavailable without five latency samples' );
ald_check( $score['server'] !== null && $score['server'] < 100, 'EOL PHP lowers the server score' );
ald_check( $score['overall'] === $score['server'], 'Overall uses only the measured category' );

$stats = TableStats::summarize(
	array(
		array( 'table_name' => 'wp_posts', 'engine' => 'InnoDB', 'table_rows' => 10, 'data_bytes' => 100, 'index_bytes' => 20, 'free_bytes' => 999 ),
		array( 'table_name' => 'wp_logs', 'engine' => 'MyISAM', 'table_rows' => 10, 'data_bytes' => 2000000, 'index_bytes' => 0, 'free_bytes' => 50 ),
	)
);
$innodb = null;
foreach ( $stats['tables'] as $table ) {
	if ( $table['engine'] === 'INNODB' ) {
		$innodb = $table;
	}
}
ald_check( is_array( $innodb ) && $innodb['free_bytes_reliable'] === false, 'InnoDB free space is not treated as fragmentation' );
ald_check( $stats['myisam_tables'][0]['name'] === 'wp_logs', 'Large MyISAM tables are listed' );

$missing = IndexAudit::missing(
	array(
		array( 'table_name' => 'wp_postmeta', 'column_name' => 'post_id', 'seq_in_index' => 1 ),
	),
	array(
		'wp_postmeta' => array( 'data_bytes' => 5000 ),
	),
	'wp_'
);
$missing_columns = array();
foreach ( $missing as $item ) {
	$missing_columns[] = $item['column'];
}
ald_check( in_array( 'meta_key', $missing_columns, true ), 'A missing meta_key index is detected' );
ald_check( ! in_array( 'post_id', $missing_columns, true ), 'A present post_id index is not flagged' );

$clean = Settings::sanitize(
	array(
		'monitoring_enabled' => '1',
		'sample_divisor'     => '9999',
		'advanced_profiling' => '1',
		'retention_preset'   => '30',
	)
);
ald_check( $clean['sample_divisor'] === 500, 'Sample divisor is capped' );
ald_check( $clean['advanced_profiling'] === 0, 'Advanced profiling requires confirmation' );
ald_check( $clean['retention_days'] === 30, 'Retention preset is kept' );

ald_check( Medians::median( array( 1, null, 9, 3 ) ) === 3.0, 'Median ignores nulls' );
ald_check( RequestClassifier::type( array( 'rest' => true, 'admin' => true ) ) === 'rest', 'REST wins over admin' );
ald_check( Json::decode( '{bad' ) === array(), 'Invalid JSON becomes an empty array' );

$threw = false;
try {
	Finding::make( array( 'issue_id' => 'x', 'evidence' => array() ) );
} catch ( InvalidArgumentException $exception ) {
	$threw = true;
}
ald_check( $threw, 'A finding without evidence is rejected' );

if ( $failed > 0 ) {
	fwrite( STDERR, $failed . " failed\n" );
	exit( 1 );
}

echo "ok\n";
exit( 0 );
