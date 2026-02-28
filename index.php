<?php
/**
* Plugin Name: Matomo-Link
* Plugin URI: https://georg-sieber.de
* Description: Matomo tracking, server-side via PHP SDK or client-side via HTML img element. No JS at all and cookies can be disabled.
* Version: 1.0
* Author: Georg Sieber
* Author URI: https://georg-sieber.de
* License: free
*/

function matomolink_register_options_page() {
	add_options_page('Matomo-Link', 'Matomo-Link', 'manage_options', 'myplugin', 'matomolink_options_page');
}
function matomolink_options_page()
{
?>
<div>
	<h2>Matomo-Link Settings</h2>
	<form method="post" action="options.php">
		<?php settings_fields( 'matomolink_options_group' ); ?>
		<table>
			<tr>
				<th scope="row">Method:</th>
				<td>
					<label>
						<input type="radio" id="matomo_method1" name="matomo_method" value="img" <?php if(get_option('matomo_method','img')=='img') echo 'checked'; ?> />
						Image-Tracker (Client-Side)
					</label>
					<br/>
					<label>
						<input type="radio" id="matomo_method2" name="matomo_method" value="php" <?php if(get_option('matomo_method','img')=='php') echo 'checked'; ?> />
						PHP-Tracker (Server-Side)
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="matomo_url">URL:</label></th>
				<td>
					<input type="text" id="matomo_url" name="matomo_url" value="<?php echo get_option('matomo_url'); ?>" />
					<p>
						for Image-Tracker: full path to matomo.php
						<br>
						for PHP-Tracker: base URL only
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="matomo_siteid">Site ID:</label></th>
				<td><input type="text" id="matomo_siteid" name="matomo_siteid" value="<?php echo get_option('matomo_siteid'); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="matomo_token">Token (PHP only):</label></th>
				<td><input type="text" id="matomo_token" name="matomo_token" value="<?php echo get_option('matomo_token'); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="matomo_cookie">Enable Cookie:</label></th>
				<td><input type="checkbox" id="matomo_cookie" name="matomo_cookie" value="1" <?php if(get_option('matomo_cookie')=='1') echo 'checked'; ?> /></td>
			</tr>
		</table>
		<?php submit_button(); ?>
	</form>
</div>
<?php
}
function matomolink_register_settings() {
	register_setting( 'matomolink_options_group', 'matomo_method', 'myplugin_callback' );
	register_setting( 'matomolink_options_group', 'matomo_url', 'myplugin_callback' );
	register_setting( 'matomolink_options_group', 'matomo_siteid', 'myplugin_callback' );
	register_setting( 'matomolink_options_group', 'matomo_token', 'myplugin_callback' );
	register_setting( 'matomolink_options_group', 'matomo_cookie', 'myplugin_callback' );
}
add_action( 'admin_init', 'matomolink_register_settings' );
add_action( 'admin_menu', 'matomolink_register_options_page' );

function matomo_head() {
	if(get_option('matomo_method','img') == 'img') {
	?>
	<img src='<?php echo get_option('matomo_url').'?'.http_build_query([
		'rec' => 1,
		'idsite' => get_option('matomo_siteid'),
		'url' => (empty($_SERVER['HTTPS']) ? 'http' : 'https').'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'],
		'urlref' => $_SERVER['HTTP_REFERER']??'',
		'action_name' => wp_get_document_title() ?? '',
	]); ?>' style='display:none' alt='' />
	<?php
	} elseif(get_option('matomo_method','img') == 'php') {
		require_once(__DIR__.'/MatomoTracker.php');
		$matomoTracker = new MatomoTracker(get_option('matomo_siteid'), get_option('matomo_url'));
		$matomoTracker->setTokenAuth(get_option('matomo_token'));
		if(get_option('matomo_cookie') != '1')
			$matomoTracker->disableCookieSupport();
		$matomoTracker->doTrackPageView(wp_get_document_title() ?? '');
	}
}
add_action('wp_head', 'matomo_head');
