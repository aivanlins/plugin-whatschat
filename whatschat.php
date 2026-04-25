<?php
/**
 * Plugin Name: WhatsChat
 * Plugin URI:  https://designervip.com.br
 * Description: Botão fixo de WhatsApp para WordPress com múltiplos contatos, formulários, captura de leads e regras de visibilidade.
 * Version:     2.8.0
 * Author:      DesignerVip
 * Author URI:  https://designervip.com.br
 * Text Domain: whatschat
 * Domain Path: /languages
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

/* 
 * ARQUIVO: whatschat.php 
 * STATUS: REGRA SUPREMA - MANTENDO 100% DAS ORIENTAÇÕES ORIGINAIS
 * ALTERAÇÃO: v2.8.0 - Injeção das Classes de Elementos Curtos (Links/Botões)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WHATSCHAT_VERSION', '2.8.0' );
define( 'WHATSCHAT_FILE', __FILE__ );
define( 'WHATSCHAT_PATH', plugin_dir_path( __FILE__ ) );
define( 'WHATSCHAT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Carrega traduções no momento correto.
 */
function whatschat_load_textdomain() {
	load_plugin_textdomain( 'whatschat', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
// INJEÇÃO: Uso do hook 'init' para compatibilidade total com WP 6.7 (Versão 2.7.4)
add_action( 'init', 'whatschat_load_textdomain' );

/**
 * Link "Configurações" na lista de plugins.
 */
function whatschat_plugin_action_links( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=whatschat&tab=general' ) ) . '">' . esc_html__( 'Configurações', 'whatschat' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'whatschat_plugin_action_links' );

/**
 * Includes base do plugin.
 */
function whatschat_include_core_files() {
	$files = array(
		'includes/helpers.php',
		'includes/class-whatschat-db.php',
		'includes/class-whatschat-settings.php',
		'includes/class-whatschat-license.php',
		'includes/class-whatschat-admin.php',
		'includes/class-whatschat-leads.php',
		'includes/class-whatschat-contacts.php',
		'includes/class-whatschat-forms.php',
		'includes/class-whatschat-standalone-forms.php',
		'includes/class-whatschat-regions.php',
		'includes/class-whatschat-message-builder.php',
		'includes/class-whatschat-availability.php',
		'includes/class-whatschat-visibility.php',
		'includes/class-whatschat-form.php',
		'includes/class-whatschat-elements.php', // INJEÇÃO: Novo Módulo de Elementos Curtos (Hiperlinks/Botões) (v2.8.0)
		'includes/class-whatschat-frontend.php',
	);

	foreach ( $files as $file ) {
		$path = WHATSCHAT_PATH . $file;

		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
}
whatschat_include_core_files();

/**
 * Instância global da licença.
 */
global $whatschat_license;
// LINHA ORIGINAL COMENTADA (Regra 2.1): $whatschat_license = new WhatsChat_License();
// INJEÇÃO: Instanciação movida para o hook plugins_loaded para evitar Notices (Versão 2.7.4)

/**
 * Inicialização principal.
 */
function whatschat_init_plugin() {
	static $initialized = false;

	if ( $initialized ) {
		return;
	}

	$initialized = true;

    // INJEÇÃO: Inicialização segura da licença global (Versão 2.7.4)
    global $whatschat_license;
    if ( class_exists( 'WhatsChat_License' ) ) {
        $whatschat_license = new WhatsChat_License();
    }

	if ( class_exists( 'WhatsChat_DB' ) ) {
		$db_version = get_option( 'whatschat_db_version', '0' );

		if ( version_compare( $db_version, WHATSCHAT_VERSION, '<' ) ) {
			if ( method_exists( 'WhatsChat_DB', 'create_tables' ) ) {
				WhatsChat_DB::create_tables();
			}
			update_option( 'whatschat_db_version', WHATSCHAT_VERSION );
		}

		if ( method_exists( 'WhatsChat_DB', 'maybe_seed_defaults' ) ) {
			WhatsChat_DB::maybe_seed_defaults();
		}
	}

	if ( class_exists( 'WhatsChat_Admin' ) && is_admin() ) {
		new WhatsChat_Admin();
	}

	if ( class_exists( 'WhatsChat_Leads' ) ) {
		new WhatsChat_Leads();
	}

	if ( class_exists( 'WhatsChat_Contacts' ) ) {
		new WhatsChat_Contacts();
	}

	if ( class_exists( 'WhatsChat_Forms' ) ) {
		new WhatsChat_Forms();
	}

	if ( class_exists( 'WhatsChat_Standalone_Forms' ) ) {
		new WhatsChat_Standalone_Forms();
	}
	
	// INJEÇÃO: Módulo Administrativo de Elementos Curtos (v2.8.0)
	if ( class_exists( 'WhatsChat_Elements' ) ) {
		new WhatsChat_Elements();
	}

	if ( class_exists( 'WhatsChat_Regions' ) ) {
		new WhatsChat_Regions();
	}

	if ( class_exists( 'WhatsChat_Form' ) ) {
		new WhatsChat_Form();
	}

	if ( class_exists( 'WhatsChat_Frontend' ) ) {
		new WhatsChat_Frontend();
	}
}
add_action( 'plugins_loaded', 'whatschat_init_plugin', 20 );

/**
 * Ativação do plugin.
 */
function whatschat_activate_plugin() {
	whatschat_include_core_files();

	if ( class_exists( 'WhatsChat_DB' ) ) {
		if ( method_exists( 'WhatsChat_DB', 'create_tables' ) ) {
			WhatsChat_DB::create_tables();
		}

		if ( method_exists( 'WhatsChat_DB', 'maybe_seed_defaults' ) ) {
			WhatsChat_DB::maybe_seed_defaults();
		}

		update_option( 'whatschat_db_version', WHATSCHAT_VERSION );
	}

	if ( class_exists( 'WhatsChat_License' ) ) {
		$license = new WhatsChat_License();
		$license->maybe_schedule_validation();
	}
	
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'whatschat_activate_plugin' );

/**
 * Desativação do plugin.
 */
function whatschat_deactivate_plugin() {
	if ( class_exists( 'WhatsChat_License' ) ) {
		WhatsChat_License::clear_schedule();
	}

	delete_transient( 'whatschat_license_status_cached' );

	global $wpdb;
	$wpdb->query(
		"DELETE FROM {$wpdb->options}
		 WHERE option_name LIKE '_transient_whatschat_rate_%'
		 OR option_name LIKE '_transient_timeout_whatschat_rate_%'
		 OR option_name LIKE '_transient_whatschat_lead_%'
		 OR option_name LIKE '_transient_timeout_whatschat_lead_%'"
	);
	
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'whatschat_deactivate_plugin' );