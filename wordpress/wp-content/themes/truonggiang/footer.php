<?php
/**
 * Site footer. Closes <main> opened in header.php.
 *
 * @package truonggiang
 */
?>
</main>

<footer class="site-footer">
	<?php truonggiang_coffee_mark(); ?>
	<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> — <?php esc_html_e( 'built with curiosity & cà phê sữa đá', 'truonggiang' ); ?></span>
</footer>

<?php wp_footer(); ?>
</body>
</html>
