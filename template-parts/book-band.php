<?php
/**
 * "Book" section near the end of a page, with live free times.
 */

defined( 'ABSPATH' ) || exit;

$services = kavi_services( true );
$slots    = $services ? kavi_next_slots( $services[0]['duration'] ) : array();
$today    = current_datetime()->format( 'Y-m-d' );
$tomorrow = current_datetime()->modify( '+1 day' )->format( 'Y-m-d' );
?>
<section class="book-band" aria-labelledby="book-band-title">
	<div class="wrap book-band__grid">
		<div>
			<h2 class="display" id="book-band-title" data-lines><?php kavi_e( 'A chair is free. Want it?' ); ?></h2>
			<?php if ( $slots ) : ?>
				<p class="book-band__lead"><?php kavi_e( 'The next free times:' ); ?></p>
				<ul class="next-slots">
					<?php
					foreach ( $slots as $slot ) :
						$day = kavi_t( $today === $slot['date'] ? 'Today' : ( $tomorrow === $slot['date'] ? 'Tomorrow' : kavi_day( $slot['date'] )->format( 'l' ) ) );
						?>
						<li>
							<a class="next-slot" href="<?php echo esc_url( add_query_arg( array( 'date' => $slot['date'], 'time' => $slot['time'] ), kavi_page_url( 'booking' ) ) ); ?>">
								<span><?php echo esc_html( $day ); ?></span>
								<strong><?php echo esc_html( $slot['time'] ); ?></strong>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p class="book-band__actions">
				<a class="button" href="<?php echo esc_url( kavi_page_url( 'booking' ) ); ?>"><?php kavi_e( 'See all times' ); ?></a>
				<a class="text-link" href="<?php echo esc_url( kavi_phone_href() ); ?>"><?php kavi_e( 'or call %s', kavi_opt( 'phone' ) ); ?></a>
			</p>
		</div>
		<div class="book-band__hours">
			<div class="book-band__head">
				<h3><?php kavi_e( 'Opening hours' ); ?></h3>
				<?php kavi_open_line(); ?>
			</div>
			<?php kavi_hours_table(); ?>
		</div>
	</div>
</section>
