<?php

// Define dist directory, base uri, and path
define('DIST_DIR', 'assets/dist');
define('DIST_URI', get_template_directory_uri() . '/' . DIST_DIR);
define('DIST_PATH', get_template_directory() . '/' . DIST_DIR);

// default server address, port, and entry point can be customized in vite.config.js
define('VITE_SERVER', 'http://localhost:5173');
define('VITE_BUILD', file_exists(DIST_PATH . '/.vite/manifest.json'));

// add assets bundled by vite
function add_vite_assets()
{
	// 1. File settings
	$js_files = [
		'main' => 'assets/src/js/main.js',
		// 'other' => 'assets/src/js/other.js', // Можна додавати ще
	];

	$scss_files = [
		'main' => 'assets/src/scss/main.scss',
	];

	// 2. Manifesto download
	$manifest = [];
	if (VITE_BUILD) {
		$manifest_path = DIST_PATH . '/.vite/manifest.json';
		if (file_exists($manifest_path)) {
			$manifest = json_decode(file_get_contents($manifest_path), true);
		}
	}

	// 3. JS CONNECTION
	foreach ($js_files as $handle => $path) {
		if (!VITE_BUILD) {
			$js_uri = VITE_SERVER . '/' . $path;
		} else {
			$js_uri = isset($manifest[$path]) ? DIST_URI . '/' . $manifest[$path]['file'] : '';
		}

		if ($js_uri) {
			wp_register_script($handle, $js_uri, ['jquery'], null, true);

			// LOCALISATION (siteVars)
			$vars = [
				'ajaxUrl' => admin_url('admin-ajax.php'),
				// 'templateUrl' => get_template_directory_uri(),
				// add your variables here
			];
			wp_localize_script($handle, 'siteVars', $vars);

			wp_enqueue_script($handle);

			// AUTO-CONNECT CSS, which Vite extracted from this JS (if any)
			if (VITE_BUILD && isset($manifest[$path]['css'])) {
				foreach ($manifest[$path]['css'] as $index => $css_file) {
					wp_enqueue_style($handle . '-vendor-' . $index, DIST_URI . '/' . $css_file, [], null);
				}
			}
		}
	}

	// 4. CONNECTING SCSS
	foreach ($scss_files as $handle => $path) {
		if (!VITE_BUILD) {
			$css_uri = VITE_SERVER . '/' . $path;
		} else {
			$css_uri = isset($manifest[$path]) ? DIST_URI . '/' . $manifest[$path]['file'] : '';
		}

		if ($css_uri) {
			wp_enqueue_style($handle, $css_uri, [], null);
		}
	}

	// 5. CONNECTING STATIC FILES (from the static folder)
	// These files are not processed by Vite, so just a direct link
	$static_scripts = [
		// 'input-mask-js' => '/static/js/jquery.inputmask.min.js',
	];

	foreach ($static_scripts as $handle => $rel_path) {
		wp_enqueue_script($handle, get_template_directory_uri() . $rel_path, ['jquery'], '5.0.6', true);
	}
}
add_action('wp_enqueue_scripts', 'add_vite_assets', 100);

function vite_client_head_hook()
{
	if (! VITE_BUILD) {
		echo '<script type="module" crossorigin src="' . VITE_SERVER . '/@vite/client"></script>';
	}
}

add_action('wp_head', 'vite_client_head_hook');

function add_module_type_attribute($tag, $handle, $src)
{
	// The handles of the enqueued scripts we want to modify
	if ('main' === $handle && ! VITE_BUILD) {
		return '<script type="module" src="' . esc_url($src) . '" crossorigin></script>';
	}

	return $tag;
}

add_filter('script_loader_tag', 'add_module_type_attribute', 10, 3);
add_filter('style_loader_tag', 'add_module_type_attribute', 10, 3);

function cleaning_wordpress()
{
	// force all scripts to load in footer
	remove_action('wp_head', 'wp_print_scripts');
	remove_action('wp_head', 'wp_print_head_scripts', 9);
	remove_action('wp_head', 'wp_enqueue_scripts', 1);

	// removing all WP css files enqueued by default
	wp_dequeue_style('wp-block-library');
	wp_dequeue_style('wp-block-library-theme');
	wp_dequeue_style('wc-block-style');
	wp_dequeue_style('global-styles');
	wp_dequeue_style('classic-theme-styles');
}
add_action('wp_enqueue_scripts', 'cleaning_wordpress', 100);
