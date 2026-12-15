<?php
/**
 * Home page. Set it under Settings > Reading > "A static page" (any page works, the content is in this template).
 *
 * @package truonggiang
 */

get_header();

$skills       = truonggiang_get_skills();
$experience   = truonggiang_get_experience();
$projects_url = get_post_type_archive_link( 'project' );
$coffee_image = get_theme_file_uri( 'assets/images/vietnamese-coffee.jpg' );
$coffee_webp  = get_theme_file_uri( 'assets/images/vietnamese-coffee.webp' );
?>

<section class="hero container">
	<div class="hero__copy">
		<span class="badge mono">🪷 <?php esc_html_e( 'Xin chào · Open to new opportunities', 'truonggiang' ); ?></span>
		<h1 class="hero__title">
			<?php // The name and role for search engines and screen readers. The visible tagline below stays as designed. ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Truong Giang Nguyen, Full-Stack Software Engineer from Việt Nam.', 'truonggiang' ); ?></span>
			Hi, I'm Giang.<br>
			I <span class="text-gradient">build</span> software that <span class="text-gradient">ships</span>.
		</h1>
		<p class="hero__lead"><?php esc_html_e( 'Kỹ sư phần mềm from Việt Nam — focused on clean architecture, great user experience and products that scale.', 'truonggiang' ); ?></p>
		<div class="hero__actions">
			<a class="brutal-btn btn-primary" href="<?php echo esc_url( (string) $projects_url ); ?>"<?php echo truonggiang_track_attrs( 'cta_click', 'view_projects', 'hero' ); ?>><?php esc_html_e( 'See my work', 'truonggiang' ); ?> →</a>
			<a class="brutal-btn btn-card" href="<?php echo esc_url( truonggiang_contact_url() ); ?>"<?php echo truonggiang_track_attrs( 'cta_click', 'hire', 'hero' ); ?>><?php esc_html_e( 'Hire me', 'truonggiang' ); ?></a>
		</div>
	</div>

	<div class="hero__visual">
		<div class="drum-rings spin-slow hero__rings"></div>
		<div class="hero__orb"></div>
		<div class="hero__core"><span class="text-gradient">G</span></div>
		<?php truonggiang_dragon( 'hero' ); ?>
		<?php truonggiang_vietnam_map(); ?>
		<div class="hero__top-badge wobble">★ <?php esc_html_e( 'Made in Việt Nam', 'truonggiang' ); ?></div>
		<div class="hero__caption mono"><?php esc_html_e( 'Rồng Việt · strength & aspiration', 'truonggiang' ); ?></div>
	</div>
</section>

<?php if ( $skills ) : ?>
	<div class="marquee">
		<div class="marquee__track">
			<div class="marquee__set">
				<?php foreach ( $skills as $skill ) : ?>
					<span><?php echo esc_html( $skill ); ?> <span class="lime">✦</span></span>
				<?php endforeach; ?>
			</div>
			<?php // The second copy makes the scroll loop seamless. Screen readers skip it. ?>
			<div class="marquee__set" aria-hidden="true">
				<?php foreach ( $skills as $skill ) : ?>
					<span><?php echo esc_html( $skill ); ?> <span class="lime">✦</span></span>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
<?php endif; ?>

<section class="container about" aria-labelledby="about-title">
	<h2 id="about-title" class="section-title"><?php esc_html_e( 'About & Tech Stack', 'truonggiang' ); ?></h2>
	<p class="about__text"><?php esc_html_e( 'I\'m Truong Giang Nguyen, a full-stack software engineer from Việt Nam. I build fintech and e-commerce systems: payment platforms, checkout and search, and the web and API layers around them.', 'truonggiang' ); ?></p>
	<?php if ( $skills ) : ?>
		<ul class="chip-list about__stack" aria-label="<?php esc_attr_e( 'Tech stack', 'truonggiang' ); ?>">
			<?php foreach ( $skills as $skill ) : ?>
				<li class="chip chip--card"><?php echo esc_html( $skill ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>

<section class="coffee-break">
	<div class="container coffee-break__inner">
		<figure class="coffee-break__figure">
			<picture>
				<source type="image/webp" srcset="<?php echo esc_url( $coffee_webp ); ?>">
				<img class="coffee-break__image" src="<?php echo esc_url( $coffee_image ); ?>" alt="<?php esc_attr_e( 'Vietnamese iced coffee with condensed milk, a stainless steel phin filter and a red ceramic saucer', 'truonggiang' ); ?>" width="1536" height="1024" loading="lazy">
			</picture>
			<figcaption class="coffee-break__caption mono"><?php esc_html_e( 'CÀ PHÊ SỮA ĐÁ · A little taste of Việt Nam', 'truonggiang' ); ?></figcaption>
		</figure>
		<div>
			<div class="coffee-break__eyebrow mono"><?php truonggiang_coffee_mark(); ?> <?php esc_html_e( 'The coffee break', 'truonggiang' ); ?></div>
			<h2 class="coffee-break__title">
				<?php esc_html_e( 'Good code.', 'truonggiang' ); ?><br>
				<span class="coffee"><?php esc_html_e( 'Slow coffee.', 'truonggiang' ); ?></span>
			</h2>
			<p class="coffee-break__text"><?php esc_html_e( 'A phin filter, a little condensed milk, and time to think. A Vietnamese ritual between the lines of code.', 'truonggiang' ); ?></p>
			<a class="coffee-break__link" href="<?php echo esc_url( truonggiang_blog_url() ); ?>"<?php echo truonggiang_track_attrs( 'cta_click', 'view_blog', 'coffee_break' ); ?>><?php esc_html_e( 'Notes over coffee', 'truonggiang' ); ?> <span aria-hidden="true">→</span></a>
		</div>
	</div>
</section>

<?php if ( $experience ) : ?>
	<section class="container experience">
		<h2 class="section-title"><?php esc_html_e( 'Experience', 'truonggiang' ); ?></h2>
		<div class="experience__list">
			<?php foreach ( $experience as $item ) : ?>
				<div class="brutal-card experience__item">
					<span class="experience__year mono"><?php echo esc_html( $item['year'] ); ?></span>
					<div>
						<h3 class="experience__role">
							<?php echo esc_html( $item['role'] ); ?>
							<?php if ( $item['org'] ) : ?>
								<span class="muted">@ <?php echo esc_html( $item['org'] ); ?></span>
							<?php endif; ?>
						</h3>
						<?php $points = truonggiang_experience_points( $item['note'] ); ?>
						<?php if ( $points ) : ?>
							<ul class="experience__points">
								<?php foreach ( $points as $point ) : ?>
									<li><?php echo esc_html( $point ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php
get_footer();
