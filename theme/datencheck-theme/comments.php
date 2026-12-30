<?php
defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) {
	return;
}
// Ohne Kommentare bleibt das Formular zu, bis es jemand öffnet. Daneben steht der Knopf zum Teilen.
$dct_zu = ! have_comments() && comments_open();
?>
<section id="kommentare" class="kommentare<?php echo $dct_zu ? ' kommentare--zu' : ''; ?>">
	<?php echo $dct_zu ? '' : dct_teilen(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>
	<?php if ( have_comments() ) : ?>
		<h2 class="kommentare__titel">
			<?php
			$anzahl = (int) get_comments_number();
			// Wer gerade geschrieben hat, sieht den eigenen Kommentar schon, bevor er freigegeben ist.
			echo esc_html( array( 'Dein Kommentar', '1 Kommentar' )[ $anzahl ] ?? $anzahl . ' Kommentare' );
			?>
		</h2>
		<ol class="kommentare__liste">
			<?php
			wp_list_comments( array(
				'style'      => 'ol',
				'short_ping' => true,
				'callback'   => 'dct_kommentar',
			) );
			?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php
	echo $dct_zu ? '<details class="kommentare__neu"><summary>Kommentieren</summary>' : '';
	comment_form( array(
		'title_reply'          => 'Mitdiskutieren',
		'title_reply_to'       => '%s antworten',
		'cancel_reply_link'    => 'Doch nicht antworten',
		'label_submit'         => 'Kommentar senden',
		'comment_notes_before' => '<p class="kommentare__hinweis">Felder mit * sind Pflicht. Deine E-Mail-Adresse wird nicht veröffentlicht. Bitte bleib sachlich, auch wenn es um Gladbach geht.</p>',
	) );
	echo $dct_zu ? '</details>' . dct_teilen() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text
	?>
</section>
