<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings = whatschat_get_settings();
$general  = $settings['general'] ?? array();

// Busca as Regiões cadastradas no CPT
$regions_query = get_posts(
	array(
		'post_type'   => 'whatschat_region',
		'post_status' => 'publish',
		'numberposts' => -1,
		'orderby'     => 'title',
		'order'       => 'ASC',
	)
);

if ( empty( $regions_query ) ) {
	return;
}

$title   = ! empty( $general['region_popup_title'] ) ? $general['region_popup_title'] : __( 'Selecione sua região', 'whatschat' );
$desc    = ! empty( $general['region_popup_desc'] ) ? $general['region_popup_desc'] : __( 'Para um atendimento personalizado, escolha a cidade mais próxima de você:', 'whatschat' );
$primary = $settings['button']['primary_color'] ?? '#25D366';
?>

<div id="whatschat-region-overlay" class="whatschat-region-overlay" style="display:none;">
	<div class="whatschat-region-modal">
		<div class="whatschat-region-header" style="background: <?php echo esc_attr( $primary ); ?>;">
			<strong><?php echo esc_html( $title ); ?></strong>
			<span><?php echo esc_html( $desc ); ?></span>
		</div>
		
		<div class="whatschat-region-body">
			<div class="whatschat-region-select-wrapper">
				<select id="whatschat-region-dropdown" class="whatschat-region-select">
					<option value=""><?php esc_html_e( '-- Selecione sua cidade --', 'whatschat' ); ?></option>
					<?php foreach ( $regions_query as $region ) : ?>
						<option value="<?php echo esc_attr( $region->ID ); ?>">
							<?php echo esc_html( $region->post_title ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<i class="ri-map-pin-2-line"></i>
			</div>

			<button type="button" id="whatschat-confirm-region" class="whatschat-region-btn" style="background: <?php echo esc_attr( $primary ); ?>;">
				<?php esc_html_e( 'Confirmar e Continuar', 'whatschat' ); ?>
			</button>
		</div>
	</div>
</div>

<style>
.whatschat-region-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.85);
    z-index: 9999999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    backdrop-filter: blur(5px);
}
.whatschat-region-modal {
    background: #fff;
    width: 100%;
    max-width: 400px;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
    animation: wsFadeUp 0.4s ease;
}
@keyframes wsFadeUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.whatschat-region-header {
    padding: 30px 25px;
    color: #fff;
    text-align: center;
}
.whatschat-region-header strong {
    display: block;
    font-size: 20px;
    margin-bottom: 10px;
    letter-spacing: -0.5px;
}
.whatschat-region-header span {
    font-size: 14px;
    opacity: 0.9;
    line-height: 1.5;
}
.whatschat-region-body {
    padding: 30px 25px;
}
.whatschat-region-select-wrapper {
    position: relative;
    margin-bottom: 20px;
}
.whatschat-region-select-wrapper i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 20px;
    color: #8d98a5;
    pointer-events: none;
}
.whatschat-region-select {
    width: 100% !important;
    height: 54px !important;
    padding: 0 20px 0 45px !important;
    border: 2px solid #edf2f7 !important;
    border-radius: 14px !important;
    background: #f8fafc !important;
    font-size: 15px !important;
    font-weight: 600 !important;
    color: #2d3748 !important;
    appearance: none !important;
    cursor: pointer;
    transition: border-color 0.2s;
}
.whatschat-region-select:focus {
    outline: none;
    border-color: <?php echo esc_attr( $primary ); ?> !important;
}
.whatschat-region-btn {
    width: 100%;
    height: 54px;
    border: 0;
    border-radius: 14px;
    color: #fff;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.2s, filter 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
}
.whatschat-region-btn:hover {
    filter: brightness(1.1);
    transform: translateY(-2px);
}
.whatschat-region-btn:active {
    transform: scale(0.98);
}
body.whatschat-lock {
    overflow: hidden !important;
    height: 100vh !important;
}
</style>
