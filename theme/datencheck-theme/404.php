<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="liste">
	<header class="liste__kopf">
		<h1>Diese Seite gibt es nicht</h1>
		<p class="vor">Vielleicht hat sich die Adresse geändert. Such nach dem Beitrag oder geh zurück zur <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Startseite</a>.</p>
	</header>
	<?php get_search_form(); ?>
</main>
<?php
get_footer();
