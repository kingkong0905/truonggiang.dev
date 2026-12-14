<?php
/**
 * Inline SVG pieces ported from the life-work-portrait site: the coffee mark, the dragon, the Vietnam map and icons.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The coffee cup mark used in the logo, the footer and the coffee section.
 */
function truonggiang_coffee_mark() {
	?>
	<svg class="coffee-mark" viewBox="0 0 40 48" fill="none" aria-hidden="true" focusable="false">
		<g class="coffee-steam" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
			<path d="M14 15c-5-5 5-6 0-11" />
			<path d="M23 15c-5-5 5-6 0-11" />
		</g>
		<path d="M8 23h22v8a10 10 0 0 1-10 10h-2A10 10 0 0 1 8 31v-8Z" stroke="currentColor" stroke-width="2" />
		<path d="M30 25h3a5 5 0 0 1 0 10h-4M5 44h30" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
	</svg>
	<?php
}

/**
 * Small line icons (Lucide shapes, inlined so the theme needs no icon font).
 *
 * @param string $name One of arrow-right, arrow-left, arrow-up-right, check, layers, map-pin.
 */
function truonggiang_icon( $name ) {
	$icons = array(
		'arrow-right'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'arrow-left'     => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
		'arrow-up-right' => '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
		'check'          => '<path d="M20 6 9 17l-5-5"/>',
		'layers'         => '<path d="m12 2 10 5-10 5L2 7Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>',
		'map-pin'        => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return;
	}

	echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup above.
}

/**
 * The animated dragon. Gradient and filter ids are prefixed, so several dragons can share one page.
 *
 * @param string $prefix Unique name for this instance, for example "hero" or "loader".
 */
function truonggiang_dragon( $prefix = 'dragon' ) {
	$id  = 'dragon-' . sanitize_html_class( $prefix );
	$svg = <<<'SVG'
<div class="dragon-scene" aria-hidden="true">
	<svg class="dragon-svg" viewBox="0 0 520 520" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
		<defs>
			<linearGradient id="__ID__-body" x1="96" y1="420" x2="406" y2="112" gradientUnits="userSpaceOnUse">
				<stop stop-color="var(--secondary)" />
				<stop offset="0.48" stop-color="var(--primary)" />
				<stop offset="1" stop-color="var(--secondary)" />
			</linearGradient>
			<linearGradient id="__ID__-gold" x1="120" y1="390" x2="400" y2="120" gradientUnits="userSpaceOnUse">
				<stop stop-color="var(--lime)" />
				<stop offset="1" stop-color="var(--secondary)" />
			</linearGradient>
			<filter id="__ID__-shadow" x="-30%" y="-30%" width="160%" height="160%">
				<feDropShadow dx="0" dy="10" stdDeviation="8" flood-color="var(--primary)" flood-opacity="0.18" />
			</filter>
		</defs>

		<g class="dragon-float" filter="url(#__ID__-shadow)">
			<path d="M104 401C43 368 57 299 129 302C201 305 223 393 299 370C376 347 371 274 307 266C245 258 207 218 231 164C250 122 299 104 345 126" stroke="url(#__ID__-body)" stroke-width="30" stroke-linecap="round" />
			<path d="M104 401C43 368 57 299 129 302C201 305 223 393 299 370C376 347 371 274 307 266C245 258 207 218 231 164C250 122 299 104 345 126" stroke="color-mix(in oklab, var(--primary-foreground) 48%, transparent)" stroke-width="4" stroke-linecap="round" stroke-dasharray="2 17" />
			<path d="M104 401C78 413 59 435 58 460C82 444 105 440 126 444C117 430 109 416 104 401Z" fill="url(#__ID__-gold)" />
			<path d="M92 392C65 378 52 356 59 332" stroke="var(--primary)" stroke-width="5" stroke-linecap="round" />

			<g fill="var(--secondary)">
				<path d="M117 285L127 266L139 290Z" />
				<path d="M161 302L176 284L183 315Z" />
				<path d="M209 338L229 324L229 355Z" />
				<path d="M268 358L280 337L291 361Z" />
				<path d="M342 333L363 316L361 348Z" />
				<path d="M344 277L355 254L366 280Z" />
				<path d="M279 255L275 232L299 245Z" />
				<path d="M225 213L205 201L225 187Z" />
				<path d="M243 153L225 137L251 131Z" />
			</g>

			<g class="dragon-leg" stroke="var(--primary)" stroke-width="10" stroke-linecap="round" stroke-linejoin="round">
				<path d="M292 360C280 390 287 411 316 415L333 405" />
				<path d="M326 411L342 416M326 411L335 426" stroke-width="5" />
			</g>
			<g class="dragon-leg dragon-leg-delay" stroke="var(--primary)" stroke-width="10" stroke-linecap="round" stroke-linejoin="round">
				<path d="M245 241C217 251 207 272 224 291L244 287" />
				<path d="M229 291L231 307M229 291L215 302" stroke-width="5" />
			</g>

			<g class="dragon-head">
				<path d="M329 123C341 94 380 86 403 104L427 101L420 120C442 135 435 162 412 166L399 187L373 170L348 171C327 166 316 144 329 123Z" fill="url(#__ID__-body)" stroke="var(--secondary)" stroke-width="3" />
				<path d="M344 105C330 85 334 67 350 54C347 73 356 83 369 94" fill="url(#__ID__-gold)" />
				<path d="M370 94C366 70 378 56 397 51C385 65 386 79 393 99" fill="url(#__ID__-gold)" />
				<path d="M397 133C416 126 437 131 447 145C429 141 418 147 411 159" fill="var(--primary)" />
				<path d="M350 160C366 183 391 190 413 176C400 197 366 201 345 174Z" fill="var(--secondary)" />
				<path d="M407 146L420 151L408 155Z" fill="var(--primary-foreground)" />
				<path d="M361 119C370 109 383 109 392 118C381 116 373 120 368 129Z" fill="var(--primary-foreground)" />
				<circle cx="377" cy="117" r="5" fill="var(--foreground)" />
				<circle cx="379" cy="115" r="1.5" fill="var(--primary-foreground)" />
				<path d="M346 130C334 125 326 129 319 140" stroke="var(--secondary)" stroke-width="5" stroke-linecap="round" />
				<path d="M399 107L411 88L414 110M415 113L433 100L429 121" stroke="var(--secondary)" stroke-width="5" stroke-linecap="round" />
				<g class="dragon-whiskers" stroke="var(--lime)" stroke-width="3" stroke-linecap="round">
					<path d="M416 144C454 126 478 135 481 158C484 180 464 188 450 178" />
					<path d="M408 156C449 162 460 187 447 209" />
				</g>
				<path d="M352 165C337 184 338 200 349 210M362 171C352 193 358 207 369 213" stroke="var(--secondary)" stroke-width="4" stroke-linecap="round" />
			</g>
		</g>

		<g class="dragon-pearl">
			<circle cx="461" cy="99" r="22" fill="var(--card)" stroke="var(--secondary)" stroke-width="2" />
			<circle cx="461" cy="99" r="13" fill="url(#__ID__-gold)" opacity="0.85" />
			<path d="M455 92C459 87 466 87 470 91" stroke="var(--primary-foreground)" stroke-width="3" stroke-linecap="round" opacity="0.75" />
			<circle cx="461" cy="99" r="29" stroke="var(--secondary)" stroke-dasharray="2 7" opacity="0.5" />
		</g>

		<g class="cloud-drift" stroke="var(--secondary)" stroke-width="3" stroke-linecap="round" opacity="0.55">
			<path d="M48 205H104C117 205 117 187 104 187C105 169 80 165 73 180C62 170 43 179 48 205Z" />
			<path d="M62 217H94" />
		</g>
		<g class="cloud-drift cloud-drift-reverse" stroke="var(--primary)" stroke-width="3" stroke-linecap="round" opacity="0.4">
			<path d="M382 426H452C466 426 468 406 452 405C450 385 423 382 416 399C402 388 381 400 382 426Z" />
			<path d="M401 438H439" />
		</g>
	</svg>
</div>
SVG;

	// The ids are unique per instance; the markup itself is static.
	echo str_replace( '__ID__', $id, $svg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Projects a longitude and latitude onto the map. Same formula as projectPoint() in the reference site.
 *
 * @param float $longitude Longitude.
 * @param float $latitude  Latitude.
 * @return array{x: float, y: float}
 */
function truonggiang_map_point( $longitude, $latitude ) {
	return array(
		'x' => 40 + ( $longitude - 100 ) * 34,
		'y' => 25 + ( 24 - $latitude ) * 34,
	);
}

/**
 * The Vietnam map: a button over the hero that opens a native <dialog> with the illustrated map.
 */
function truonggiang_vietnam_map() {
	?>
	<button type="button" class="map-trigger" data-open-dialog="vietnam-map" aria-label="<?php esc_attr_e( 'Open Vietnam map', 'truonggiang' ); ?>" title="<?php esc_attr_e( 'Vietnam map', 'truonggiang' ); ?>">
		<span class="map-trigger__pin"><?php truonggiang_icon( 'map-pin' ); ?></span>
	</button>

	<dialog id="vietnam-map" class="map-dialog" aria-labelledby="vietnam-map-heading">
		<div class="map-dialog__head">
			<h2 id="vietnam-map-heading" class="map-dialog__title"><?php esc_html_e( 'Việt Nam', 'truonggiang' ); ?></h2>
			<button type="button" class="map-dialog__close" data-close-dialog aria-label="<?php esc_attr_e( 'Close map', 'truonggiang' ); ?>">&times;</button>
		</div>
		<p class="map-dialog__desc"><?php esc_html_e( 'From Hà Nội to Hồ Chí Minh City · Hoàng Sa & Trường Sa', 'truonggiang' ); ?></p>
		<?php truonggiang_map_svg(); ?>
		<p class="map-dialog__note mono"><?php esc_html_e( 'Illustrative map · Island groups shown schematically, not maritime boundaries.', 'truonggiang' ); ?></p>
	</dialog>
	<?php
}

/**
 * The map SVG itself. The mainland outline is precomputed from the reference site's Natural Earth data
 * (public domain), so PHP does not need the coordinates.
 */
function truonggiang_map_svg() {
	$mainland = 'M313.71,108.22 L268.31,137.31 L239.98,169.43 L232.51,193.02 L258.51,228.86 L290.31,273.29 L321.16,294.29 L341.82,321.59 L357.40,384.52 L352.80,444.33 L324.45,466.72 L285.51,488.61 L257.77,516.95 L215.38,548.61 L203.04,526.80 L212.59,503.77 L187.37,484.46 L216.80,470.76 L252.49,468.30 L237.56,447.70 L294.71,421.53 L298.89,380.79 L291.01,358.12 L297.19,324.13 L288.63,300.11 L262.90,276.45 L241.48,246.50 L213.22,206.32 L172.48,185.98 L182.24,173.76 L203.97,164.85 L190.79,135.20 L148.93,134.94 L133.67,104.05 L113.79,77.20 L132.04,68.90 L159.15,69.07 L192.21,65.15 L221.19,47.03 L237.58,59.79 L268.66,65.99 L263.29,85.58 L279.48,99.40 L313.71,108.22 Z';
	$places   = array(
		array(
			'name'  => 'Hà Nội',
			'lon'   => 105.8342,
			'lat'   => 21.0278,
			'city'  => true,
		),
		array(
			'name'  => 'Hồ Chí Minh',
			'lon'   => 106.6297,
			'lat'   => 10.8231,
			'city'  => true,
		),
		array(
			'name'  => 'Hoàng Sa',
			'lon'   => 112.0,
			'lat'   => 16.5,
			'city'  => false,
		),
		array(
			'name'  => 'Trường Sa',
			'lon'   => 114.0,
			'lat'   => 10.8,
			'city'  => false,
		),
	);
	$island_offsets = array( array( 0, 0 ), array( -18, -10 ), array( 15, -17 ), array( -8, 18 ), array( 22, 10 ) );
	?>
	<svg viewBox="0 0 640 640" role="img" aria-labelledby="vietnam-map-title vietnam-map-description" class="map-svg">
		<title id="vietnam-map-title"><?php esc_html_e( 'Vietnam map with Hà Nội, Hồ Chí Minh City, Hoàng Sa and Trường Sa', 'truonggiang' ); ?></title>
		<desc id="vietnam-map-description"><?php esc_html_e( 'An illustrative map showing the mainland, two highlighted cities, and the Hoàng Sa and Trường Sa archipelagos shown as approximate island groups.', 'truonggiang' ); ?></desc>
		<rect width="640" height="640" rx="8" fill="var(--map-water)" />
		<g stroke="var(--border)" opacity="0.35">
			<?php foreach ( array( 120, 240, 360, 480, 600 ) as $n ) : ?>
				<path d="M<?php echo esc_attr( $n ); ?> 0V640M0 <?php echo esc_attr( $n ); ?>H640" />
			<?php endforeach; ?>
		</g>
		<text x="530" y="65" text-anchor="middle" fill="var(--muted-foreground)" font-size="14">N ↑</text>
		<path d="<?php echo esc_attr( $mainland ); ?>" fill="var(--map-land)" stroke="var(--primary)" stroke-width="2" class="map-land-reveal" />
		<text x="462" y="380" text-anchor="middle" fill="var(--muted-foreground)" font-size="16" font-style="italic"><?php esc_html_e( 'Biển Đông', 'truonggiang' ); ?></text>

		<?php
		foreach ( $places as $place ) :
			$point = truonggiang_map_point( $place['lon'], $place['lat'] );
			$x     = $point['x'];
			$y     = $point['y'];
			?>
			<?php if ( $place['city'] ) : ?>
				<g class="map-marker-reveal">
					<circle cx="<?php echo esc_attr( sprintf( '%.2f', $x ) ); ?>" cy="<?php echo esc_attr( sprintf( '%.2f', $y ) ); ?>" r="17" fill="var(--primary)" opacity="0.15" class="map-city-pulse" />
					<circle cx="<?php echo esc_attr( sprintf( '%.2f', $x ) ); ?>" cy="<?php echo esc_attr( sprintf( '%.2f', $y ) ); ?>" r="6" fill="var(--primary)" stroke="var(--primary-foreground)" stroke-width="2" />
					<path d="M<?php echo esc_attr( sprintf( '%.2f', $x - 9 ) ); ?> <?php echo esc_attr( sprintf( '%.2f', $y ) ); ?>H<?php echo esc_attr( sprintf( '%.2f', $x - 44 ) ); ?>" stroke="var(--primary)" stroke-width="1.5" />
					<text x="<?php echo esc_attr( sprintf( '%.2f', $x - 50 ) ); ?>" y="<?php echo esc_attr( sprintf( '%.2f', $y + 5 ) ); ?>" text-anchor="end" fill="var(--foreground)" font-size="18" font-weight="700"><?php echo esc_html( $place['name'] ); ?></text>
				</g>
			<?php else : ?>
				<g class="map-marker-reveal">
					<?php foreach ( $island_offsets as $offset ) : ?>
						<ellipse cx="<?php echo esc_attr( sprintf( '%.2f', $x + $offset[0] ) ); ?>" cy="<?php echo esc_attr( sprintf( '%.2f', $y + $offset[1] ) ); ?>" rx="4" ry="2.5" fill="var(--secondary)" stroke="var(--map-label)" />
					<?php endforeach; ?>
					<text x="<?php echo esc_attr( sprintf( '%.2f', $x ) ); ?>" y="<?php echo esc_attr( sprintf( '%.2f', $y + 48 ) ); ?>" text-anchor="middle" fill="var(--foreground)" font-size="20" font-weight="700"><?php echo esc_html( $place['name'] ); ?></text>
					<text x="<?php echo esc_attr( sprintf( '%.2f', $x ) ); ?>" y="<?php echo esc_attr( sprintf( '%.2f', $y + 69 ) ); ?>" text-anchor="middle" fill="var(--map-label)" font-size="14"><?php esc_html_e( '(Việt Nam)', 'truonggiang' ); ?></text>
				</g>
			<?php endif; ?>
		<?php endforeach; ?>

		<g transform="translate(52 583)">
			<circle r="5" fill="var(--primary)" />
			<text x="13" y="5" fill="var(--foreground)" font-size="14"><?php esc_html_e( 'Highlighted cities', 'truonggiang' ); ?></text>
		</g>
	</svg>
	<?php
}
