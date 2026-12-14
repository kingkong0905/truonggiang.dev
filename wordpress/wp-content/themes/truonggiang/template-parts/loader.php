<?php
/**
 * Full-screen intro with the dragon. It shows once per visit: the first page sets a session flag, and
 * header.php adds "intro-seen" to later pages. assets/js/theme.js removes the element when the intro ends.
 *
 * @package truonggiang
 */
?>
<div class="dragon-loader ai-backdrop" role="status" aria-live="polite" aria-label="<?php esc_attr_e( 'Loading the website', 'truonggiang' ); ?>">
	<div class="dragon-loader__content">
		<div class="dragon-loader__art">
			<div class="drum-rings spin-slow dragon-loader__rings"></div>
			<div class="dragon-loader__core"><span class="text-gradient">G</span></div>
			<?php truonggiang_dragon( 'loader' ); ?>
		</div>
		<p class="dragon-loader__kicker"><?php esc_html_e( 'Rồng Việt', 'truonggiang' ); ?></p>
		<h2 class="dragon-loader__title"><span class="text-gradient"><?php esc_html_e( 'Xin chào!', 'truonggiang' ); ?></span></h2>
		<p class="dragon-loader__text"><?php esc_html_e( 'Loading your experience', 'truonggiang' ); ?></p>
		<div class="dragon-loader__bar"><div class="dragon-loader__progress"></div></div>
	</div>
</div>
