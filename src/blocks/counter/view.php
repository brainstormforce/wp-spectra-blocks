<?php
/**
 * View for rendering the counter block.
 *
 * @since 3.0.0
 *
 * @package Spectra\Blocks\Counter
 */

use SpectraBlocks\Helpers\Renderer;
use SpectraBlocks\Helpers\HtmlSanitizer;

// Add prefix, suffix, and separator data attributes to wrapper attributes before sanitization.
$additional_attributes = sprintf(
	' data-counter-start="%s" data-counter-end="%s" data-counter-prefix="%s" data-counter-suffix="%s" data-counter-separator="%s"',
	esc_attr( $counter_start_value ),
	esc_attr( $counter_end_value ),
	esc_attr( $counter_prefix_value ),
	esc_attr( $counter_suffix_value ),
	esc_attr( $counter_separator_value )
);
$wrapper_attributes   .= $additional_attributes;

?>
<?php
if ( 'circular' === $counter_style ) :
	// Parse progress size (apply default only when used, following icon pattern).
	$size_value = (int) str_replace( 'px', '', $progress_size ? $progress_size : '300px' );
	if ( $size_value <= 0 ) {
		$size_value = 300; // Fallback for invalid values.
	}
	// Calculate radius: half the size minus half the stroke width (stroke is centered on the path).
	$radius        = ( $size_value / 2 ) - ( ( $progress_stroke_width ? $progress_stroke_width : 8 ) / 2 );
	$circumference = 2 * M_PI * $radius;

	/*
	 * The two `stroke` presentation attributes below are emitted only when a
	 * value survives to render. `progressColor` / `progressBackgroundColor` are
	 * per-device now, so `remove_conflicting_core_attributes()` strips them from
	 * `$attributes` on `render_block_data` — before `WP_Block` resolves
	 * `providesContext` — and they are usually empty here.
	 *
	 * Nothing is lost: `style.scss` paints `stroke` from the same custom
	 * property, a CSS rule outranks a presentation attribute, and
	 * `ResponsiveAttributeCSS` emits that property per band. The guard just
	 * keeps an invalid `stroke=""` out of the markup.
	 */
	// The ring paints the counter's start, as its number does; the view script fills it from there.
	// Its total resolves as the script's does (`view.js`): the total, else the end, else 100, then
	// at least the start and the end, so it is never 0.
	$ring_start   = is_numeric( $start_number ) ? floatval( $start_number ) : 0;
	$ring_end     = is_numeric( $end_number ) ? floatval( $end_number ) : 100;
	$ring_total   = is_numeric( $total_number ) && $total_number > 0 ? floatval( $total_number ) : ( $ring_end > 0 ? $ring_end : 100 );
	$ring_total   = max( $ring_total, abs( $ring_start ), abs( $ring_end ) );
	$start_offset = ( ( 100 - max( 0, min( 100, ( $ring_start / $ring_total ) * 100 ) ) ) / 100 ) * $circumference;
	?>
	<div <?php echo spectra_blocks_esc_attributes( $wrapper_attributes ); ?>>
		<div class="spectra-counter-circular-wrapper">
			<div class="spectra-counter-progress">
				<svg width="<?php echo esc_attr( $progress_size ? $progress_size : '300px' ); ?>" height="<?php echo esc_attr( $progress_size ? $progress_size : '300px' ); ?>">
					<circle 
						class="spectra-counter-progress-bg"
						cx="50%" 
						cy="50%" 
						r="<?php echo esc_attr( $radius ); ?>"
						<?php if ( $progress_background_color ) : ?>
							stroke="<?php echo esc_attr( $progress_background_color ); ?>"
						<?php endif; ?>
						stroke-width="<?php echo esc_attr( $progress_stroke_width ? $progress_stroke_width : 8 ); ?>"
						fill="none"
					/>
					<circle 
						class="spectra-counter-progress-circle"
						cx="50%" 
						cy="50%" 
						r="<?php echo esc_attr( $radius ); ?>"
						<?php if ( $progress_color ) : ?>
							stroke="<?php echo esc_attr( $progress_color ); ?>"
						<?php endif; ?>
						stroke-width="<?php echo esc_attr( $progress_stroke_width ? $progress_stroke_width : 8 ); ?>"
						fill="none"
						stroke-linecap="butt"
						stroke-dasharray="<?php echo esc_attr( $circumference ); ?>"
						stroke-dashoffset="<?php echo esc_attr( $start_offset ); ?>"
					/>
				</svg>
			</div>
			<div class="spectra-counter-content">
				<?php HtmlSanitizer::render( $content ); ?>
			</div>
		</div>
	</div>
	<?php
else :
	?>
	<div <?php echo spectra_blocks_esc_attributes( $wrapper_attributes ); ?>>
		<?php HtmlSanitizer::render( $content ); ?>
	</div>
<?php endif; ?>
