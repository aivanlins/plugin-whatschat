<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_Leads {

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_filter( 'manage_whatschat_lead_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_whatschat_lead_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_action( 'admin_head', array( $this, 'hide_add_new_button' ) );
		add_filter( 'post_row_actions', array( $this, 'remove_row_actions' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'rename_edit_to_view' ), 11, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'export_button' ) );
		add_action( 'admin_init', array( $this, 'handle_exports' ) ); 
		add_action( 'admin_head', array( $this, 'admin_head_sticky_publish' ) );
		add_action( 'all_admin_notices', array( $this, 'render_admin_header' ) );
        // INJEÇÃO: Dashboard de Analytics no topo dos Leads (Versão 3.0.0) -> Reescrita v2.8.0 para suportar Element Cliques
        add_action( 'all_admin_notices', array( $this, 'render_analytics_dashboard' ) );
		add_action( 'admin_footer', array( $this, 'close_admin_wrapper' ) );
	}

	public static function register_post_type() {
		register_post_type( 'whatschat_lead', array(
				'labels' => array( 
                    'name'          => 'Leads', 
                    'singular_name' => 'Lead', 
                    'menu_name'     => 'Leads',
                    'edit_item'     => 'Informações do Lead' 
                ),
				'public' => false, 'show_ui' => true, 'show_in_menu' => false, 'supports' => array( 'title' ), 'capability_type' => 'post', 'map_meta_cap' => true,
			)
		);
	}

    /**
     * INJEÇÃO SÊNIOR: Renderiza o quadro de métricas de conversão com suporte a Elementos (v2.8.0)
     */
    public function render_analytics_dashboard() {
        if ( ! $this->is_leads_screen() || 'post' === get_current_screen()->base ) return;

        // Cálculo de Métricas Totais
        $total_leads      = wp_count_posts('whatschat_lead')->publish;
        $widget_views     = (int) get_option('whatschat_total_widget_views', 0);
        
        // Novo: Soma de Cliques em Elementos (Shortcodes)
        $elem_posts = get_posts(array('post_type' => 'whatschat_element', 'numberposts' => -1, 'post_status' => 'publish'));
        $total_elem_clicks = 0;
        foreach($elem_posts as $ep) { $total_elem_clicks += (int)get_post_meta($ep->ID, '_wc_el_clicks_total', true); }

        $standalone_views = 0;
        $st_forms = get_posts(array('post_type' => 'whatschat_st_form', 'numberposts' => -1));
        foreach($st_forms as $st) { $standalone_views += (int) get_post_meta($st->ID, '_wc_st_views', true); }

        $total_views = $widget_views + $standalone_views;
        $conv_rate   = ($total_views > 0) ? round(($total_leads / $total_views) * 100, 2) : 0;

        echo '<div class="whatschat-admin" style="margin-bottom:20px;">';
        echo '  <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:20px;">';
        
        $stats = array(
            array('label' => 'Total de Leads', 'value' => $total_leads, 'icon' => 'ri-user-received-2-line', 'color' => '#25D366'),
            array('label' => 'Cliques Shorts', 'value' => $total_elem_clicks, 'icon' => 'ri-links-line', 'color' => '#f59e0b'), // Métrica Solicitada Novos Itens
            array('label' => 'Total Visualizações', 'value' => $total_views, 'icon' => 'ri-eye-line', 'color' => '#2271b1'),
            array('label' => 'Taxa de Conversão', 'value' => $conv_rate . '%', 'icon' => 'ri-pie-chart-line', 'color' => '#7c3aed'),
        );

        foreach($stats as $s) {
            echo '<div class="whatschat-card" style="padding:20px; display:flex; align-items:center; gap:15px; margin:0;">';
            echo '  <div style="font-size:32px; color:'.$s['color'].'; background:'.$s['color'].'10; width:60px; height:60px; border-radius:12px; display:flex; align-items:center; justify-content:center;"><i class="'.$s['icon'].'"></i></div>';
            echo '  <div><div style="font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase;">'.$s['label'].'</div>';
            echo '  <div style="font-size:24px; font-weight:800; color:#1e293b;">'.$s['value'].'</div></div>';
            echo '</div>';
        }

        echo '  </div>';
        echo '</div>';
    }

	protected function is_leads_screen() {
		if ( ! is_admin() ) return false;
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return ( $screen && 'whatschat_lead' === $screen->post_type );
	}

	public function render_admin_header() {
		if ( ! $this->is_leads_screen() ) return;
		$screen = get_current_screen();
		$subtitle = 'Veja os leads capturados e o rastro de cliques do Site.';
		if ( 'post' === $screen->base ) { $subtitle = 'Informações consolidadas do evento/ação do canal.'; }

		echo '<div class="whatschat-admin"><div class="whatschat-header"><div><h1>WhatsChat</h1><p>' . esc_html( $subtitle ) . '</p></div></div></div>';
		echo '<div class="whatschat-admin"><div class="whatschat-card" style="padding:18px 18px 6px;">';
	}

	public function close_admin_wrapper() { if ( ! $this->is_leads_screen() ) return; echo '</div></div>'; }

	public static function create_lead( $form_data, $message, $context = array() ) {
                                  // Log de Prioridade Enterprise: Identificando Fonte do lead (Campo Otimizado)
        $brand_tag = isset($form_data['TIPO']) ? $form_data['TIPO'] : 'Formulário Site'; 
		$title = sprintf( '%s - %s', $brand_tag, current_time( 'd/m/Y H:i' ) );
        
        if ( is_array($form_data) && !isset($form_data['TIPO']) ) {
            foreach($form_data as $val) { if(!empty($val)) { $title = 'Lead - ' . sanitize_text_field($val); break; } }
        }

		$post_id = wp_insert_post( array( 'post_type' => 'whatschat_lead', 'post_status' => 'publish', 'post_title' => $title ) );
		if ( $post_id ) {
			update_post_meta( $post_id, '_whatschat_form_data', $form_data );
			update_post_meta( $post_id, '_whatschat_message', $message );
			update_post_meta( $post_id, '_whatschat_current_url', $context['current_url'] ?? '' );
			update_post_meta( $post_id, '_whatschat_current_title', $context['current_title'] ?? '' );
			update_post_meta( $post_id, '_whatschat_ip', $context['ip'] ?? '' );
			update_post_meta( $post_id, '_whatschat_form_id', $context['form_id'] ?? 0 );
		}
		return $post_id;
	}

	public function columns( $columns ) {
		return array( 'cb' => $columns['cb'], 'title' => 'Monitor WhatsChat (Ações)', 'page_title' => 'Origem da Ação', 'ip' => 'IP Localizado', 'date' => 'Timestamp' );
	}

	public function column_content( $column, $post_id ) {
		if ( 'page_title' === $column ) echo '<small>'.esc_html( get_post_meta( $post_id, '_whatschat_current_title', true ) ).'</small>';
		if ( 'ip' === $column ) echo esc_html( get_post_meta( $post_id, '_whatschat_ip', true ) );
	}

	public function meta_boxes() { add_meta_box( 'whatschat_lead_details', 'Detalhes do Registro de Lead', array( $this, 'render_meta_box' ), 'whatschat_lead', 'normal', 'high' ); }

	public function render_meta_box( $post ) {
		$form_data = get_post_meta( $post->ID, '_whatschat_form_data', true );
		$message   = get_post_meta( $post->ID, '_whatschat_message', true );
		$url       = get_post_meta( $post->ID, '_whatschat_current_url', true );
		$title     = get_post_meta( $post->ID, '_whatschat_current_title', true );
		$ip        = get_post_meta( $post->ID, '_whatschat_ip', true );
        $form_id   = get_post_meta( $post->ID, '_whatschat_form_id', true );

		echo '<p><strong>Ação Iniciada em:</strong> '.esc_html($url ?: 'URL Direta/Remota').'</p>';
		echo '<p><strong>Contexto:</strong> '.esc_html($title).'</p>';
		echo '<p><strong>Monitor de Rede (IP):</strong> '.esc_html($ip).'</p>';

		echo '<h4>Dados Brutos (Coletados)</h4>';
        if ( !empty($form_data) && is_array($form_data) ) {
            foreach($form_data as $lbl => $val) { echo "<div style='margin-bottom:4px;'><strong style='text-transform: capitalize;'>".esc_html($lbl).":</strong> ".esc_html($val ?: 'N/D')."</div>"; }
        } else {
             _e('Nenhum dado capturado além da identidade básica.','whatschat');
        }

		echo '<h4>Mensagem Configurada no Ato (Auditável)</h4>';
		echo '<pre style="white-space: pre-wrap; font-family:monospace; background:#1e293b; padding:15px; border-radius:8px; border:1px solid #334155; color:#e2e8f0; font-size:12px;">' . esc_html( $message ) . '</pre>';
	}

	public function export_button() {
		if ( 'whatschat_lead' !== $GLOBALS['typenow'] || ! whatschat_has_feature('csv_export') ) return;
		echo '<a href="'.wp_nonce_url(admin_url('edit.php?post_type=whatschat_lead&wc_export=csv'), 'wc_export').'" class="dashicons-before dashicons-migrate p-r-4 button-secondary"> Exportar .CSV</a> ';
		echo '<a href="'.wp_nonce_url(admin_url('edit.php?post_type=whatschat_lead&wc_export=xlsx'), 'wc_export').'" class="button">Relatórios Excel</a>';
	}

	public function handle_exports() {
		if ( !isset($_GET['wc_export']) || !current_user_can('manage_options') ) return;
		check_admin_referer('wc_export');
		$posts = get_posts( array( 'post_type' => 'whatschat_lead', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
		
        if ( 'pdf' === $_GET['wc_export'] ) { $this->render_detailed_pdf($posts); exit; }

		$filename = "leads-export-whatschat-" . date('Y-m-d') . ".csv";
		header("Content-Encoding: UTF-8");
        header("Content-type: text/csv; charset=UTF-8");
		header("Content-Disposition: attachment; filename=$filename");
        echo "\xEF\xBB\xBF"; // UTF-8 BOM
		echo "Timestamp;Identificação;Contexto (Título);Caminho URL;IP;Mensagem Atribuída\n";
		foreach($posts as $p) {
			echo "\"{$p->post_date}\";\"{$p->post_title}\";\"".get_post_meta($p->ID, '_whatschat_current_title', true)."\";\"".get_post_meta($p->ID, '_whatschat_current_url', true)."\";\"".get_post_meta($p->ID, '_whatschat_ip', true)."\";\"".str_replace("\n", " ", get_post_meta($p->ID, '_whatschat_message', true))."\"\n";
		}
		exit;
	}

    protected function render_detailed_pdf($posts) {
        /* Estendível: Original preserved as html printing sandbox */
        echo '<html><head><style>body{font-family:sans-serif;padding:30px;} .lead-box{border:1px solid #ddd; padding:20px; margin-bottom:20px; page-break-inside:avoid;} h2{border-bottom:2px solid #25D366; padding-bottom:5px; color:#2d3748;} pre{background:#f8f9fa; padding:10px; border:1px solid #eee;}</style></head><body>';
        echo '<h1>WhatsChat - Relatório de Atividade Diária</h1>';
        foreach($posts as $p) {
            echo '<div class="lead-box"><h2>'.$p->post_title.'</h2>';
            $this->render_meta_box($p);
            echo '</div>';
        }
        echo '<script>window.print();</script></body></html>';
    }

    public function hide_add_new_button() {
		$screen = get_current_screen();
		if ( ! $screen || 'whatschat_lead' !== $screen->post_type ) return;
		echo '<style>.page-title-action, .wrap a[href*="post-new.php?post_type=whatschat_lead"] { display:none !important; }</style>';
	}
	public function remove_row_actions( $actions, $post ) {
		if ( 'whatschat_lead' === $post->post_type ) unset( $actions['inline hide-if-no-js'] );
		return $actions;
	}
	public function rename_edit_to_view( $actions, $post ) {
		if ( 'whatschat_lead' !== $post->post_type ) return $actions;
		if ( isset( $actions['edit'] ) ) {
			$actions['edit'] = str_replace( array('Editar', 'Edit'), 'Gerenciar / Vistoriar', $actions['edit'] );
		}
		return $actions;
	}
    public function admin_head_sticky_publish() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'whatschat_lead' !== $screen->post_type ) return;
		echo '<style>#postbox-container-1 { position: sticky; top: 160px; z-index:9; } @media (max-width: 850px) { #postbox-container-1 { position: static; } }</style>';
	}
}