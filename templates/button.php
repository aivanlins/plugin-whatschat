<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings   = whatschat_get_settings();
$button     = $settings['button'] ?? array();
$visibility = $settings['visibility'] ?? array();

$side       = ( ( $button['position_side'] ?? 'right' ) === 'left' ) ? 'left' : 'right';
$icon_class = ! empty( $button['custom_button_icon'] ) ? $button['custom_button_icon'] : ( $button['button_icon'] ?? 'ri-whatsapp-line' );

$style  = $side . ':' . absint( $button['offset_x'] ?? 20 ) . 'px;';
$style .= 'bottom:' . absint( $button['offset_y'] ?? 20 ) . 'px;';
$style .= '--whatschat-primary:' . esc_attr( $button['primary_color'] ?? '#25D366' ) . ';';
$style .= '--whatschat-secondary:' . esc_attr( $button['secondary_color'] ?? '#ffffff' ) . ';';
?>
<div class="whatschat-wrapper whatschat-device-<?php echo esc_attr( $visibility['device'] ?? 'all' ); ?>">
	<button
		id="whatschat-toggle"
		class="whatschat-button whatschat-<?php echo esc_attr( $button['style'] ?? 'rounded' ); ?>"
		style="<?php echo esc_attr( $style ); ?>"
		aria-expanded="false"
		aria-controls="whatschat-box"
		aria-label="<?php esc_attr_e( 'Abrir WhatsApp', 'whatschat' ); ?>"
		type="button"
	>
		<span class="whatschat-button-icon whatschat-icon-open" aria-hidden="true">
			<i class="<?php echo esc_attr( $icon_class ); ?>"></i>
		</span>
		<span class="whatschat-button-icon whatschat-icon-close" aria-hidden="true">
			<i class="ri-close-line"></i>
		</span>
	</button>
</div>