<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Regions {

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'admin_init', array( $this, 'restrict_free_region_creation' ) );
		add_action( 'admin_head', array( $this, 'admin_head_add_new_pro_label' ) );

		// UI header + wrapper
		add_action( 'all_admin_notices', array( $this, 'render_admin_header' ) );
		add_action( 'admin_footer', array( $this, 'close_admin_wrapper' ) );
	}

	public static function register_post_type() {
		register_post_type(
			'whatschat_region',
			array(
				'labels' => array(
					'name'               => __( 'Regiões WhatsChat', 'whatschat' ),
					'singular_name'      => __( 'Região WhatsChat', 'whatschat' ),
					'menu_name'          => __( 'Regiões', 'whatschat' ),
					'add_new'            => __( 'Adicionar nova', 'whatschat' ),
					'add_new_item'       => __( 'Adicionar nova região', 'whatschat' ),
					'edit_item'          => __( 'Editar região', 'whatschat' ),
					'new_item'           => __( 'Nova região', 'whatschat' ),
					'view_item'          => __( 'Ver região', 'whatschat' ),
					'search_items'       => __( 'Buscar regiões', 'whatschat' ),
					'not_found'          => __( 'Nenhuma região encontrada', 'whatschat' ),
					'not_found_in_trash' => __( 'Nenhuma região encontrada na lixeira', 'whatschat' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false, // Alterado para false para evitar duplicidade
				'supports'     => array( 'title' ),
				'menu_icon'    => 'dashicons-location',
			)
		);
	}

	protected function is_regions_screen() {
		if ( ! is_admin() ) return false;
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'whatschat_region' !== $screen->post_type ) return false;
		return in_array( $screen->base, array( 'edit', 'post' ), true );
	}

	public function render_admin_header() {
		if ( ! $this->is_regions_screen() ) return;
		echo '<div class="whatschat-admin"><div class="whatschat-header"><h1>WhatsChat</h1><p>' . __( 'Gerencie as regiões para o popup de seleção.', 'whatschat' ) . '</p></div></div>';
		echo '<div class="whatschat-admin"><div class="whatschat-card" style="padding:18px;">';
	}

	public function close_admin_wrapper() { if ( $this->is_regions_screen() ) echo '</div></div>'; }

	public function restrict_free_region_creation() {
		if ( ! is_admin() || whatschat_has_feature( 'region_selection' ) ) return;
		$post_type = isset( $_GET['post_type'] ) ? sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) : '';
		if ( 'whatschat_region' === $post_type && isset( $_SERVER['REQUEST_URI'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), 'post-new.php' ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'whatschat-license', 'wc_notice' => 'warning', 'wc_message' => rawurlencode( __( 'Regiões é um recurso PRO.', 'whatschat' ) ) ), admin_url( 'admin.php' ) ) );
			exit;
		}
	}

	public function admin_head_add_new_pro_label() {
		if ( ! is_admin() || whatschat_has_feature( 'region_selection' ) ) return;
		if ( ! $this->is_regions_screen() ) return;
		echo '<script>document.addEventListener("DOMContentLoaded", function(){ var btn = document.querySelector(".page-title-action"); if(btn){ btn.textContent += " (PRO)"; btn.onclick = function(e){ e.preventDefault(); window.location.href="' . admin_url('admin.php?page=whatschat-license') . '"; }; } });</script>';
	}
}