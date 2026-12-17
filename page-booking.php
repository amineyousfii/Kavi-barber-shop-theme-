<?php
/**
 * Booking. Also shows a single booking when opened from the private link in the confirmation.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification -- Read-only links.
$token   = isset( $_GET['manage'] ) ? sanitize_text_field( wp_unslash( $_GET['manage'] ) ) : '';
$chosen  = isset( $_GET['service'] ) ? absint( $_GET['service'] ) : 0;
// phpcs:enable
$manage  = '' !== $token;
$booking = $manage ? kavi_booking_by_token( $token ) : null;
if ( $manage ) {
	nocache_headers();
}

get_header();

if ( $manage ) :
	$cancelled = $booking && 'cancelled' === $booking['status'];
	get_template_part(
		'template-parts/page-banner',
		null,
		array(
			'title' => kavi_t( ! $booking ? 'We could not find that booking' : ( $cancelled ? 'This booking is cancelled' : 'Your booking' ) ),
			'text'  => $booking ? '' : kavi_t( 'The link may be incomplete. Call us on %s and we will look it up.', kavi_opt( 'phone' ) ),
		)
	);
	?>
	<section class="section booking-view">
		<div class="wrap booking-view__grid">
			<?php if ( $booking ) : ?>
				<div class="ticket" data-ticket>
					<p class="ticket__shop">Kavi Kavi</p>
					<dl class="ticket__rows">
						<div><dt><?php kavi_e( 'Service' ); ?></dt><dd><?php echo esc_html( $booking['service'] ); ?></dd></div>
						<div><dt><?php kavi_e( 'Day' ); ?></dt><dd><?php echo esc_html( ucfirst( kavi_format_day( $booking['begin'] ) ) ); ?></dd></div>
						<div><dt><?php kavi_e( 'Time' ); ?></dt><dd><?php echo esc_html( kavi_t( '%1$s to %2$s', $booking['time'], $booking['end']->format( 'H:i' ) ) ); ?></dd></div>
						<div><dt><?php kavi_e( 'Name' ); ?></dt><dd><?php echo esc_html( $booking['name'] ); ?></dd></div>
					</dl>
					<p class="ticket__foot"><?php echo esc_html( $booking['ref'] ); ?></p>
					<p class="ticket__stamp is-on" data-stamp><?php kavi_e( $cancelled ? 'Cancelled' : ( 'pending' === $booking['status'] ? 'Waiting' : 'Booked' ) ); ?></p>
				</div>
				<div class="prose" data-cancel-box>
					<?php if ( $cancelled ) : ?>
						<p><?php kavi_e( 'You can choose another time whenever you like.' ); ?></p>
						<p><a class="button" href="<?php echo esc_url( kavi_page_url( 'booking' ) ); ?>"><?php kavi_e( 'Choose another time' ); ?></a></p>
					<?php elseif ( kavi_can_cancel( $booking ) ) : ?>
						<p><?php kavi_e( 'Plans changed? Cancel here and the time opens up for someone else. To move your booking, cancel it and choose another time.' ); ?></p>
						<p><button class="button" type="button" data-cancel="<?php echo esc_attr( $token ); ?>"><?php kavi_e( 'Cancel this booking' ); ?></button></p>
						<p class="form-error" role="alert" data-cancel-error hidden></p>
					<?php elseif ( $booking['end'] < current_datetime() ) : ?>
						<p><?php kavi_e( 'This visit is in the past. Thank you for coming.' ); ?></p>
						<p><a class="button" href="<?php echo esc_url( kavi_page_url( 'testimonials' ) ); ?>"><?php kavi_e( 'Tell us how it went' ); ?></a></p>
					<?php else : ?>
						<p><?php echo kavi_t( 'It is too close to the appointment to cancel online. Call us on %s.', kavi_phone_link() ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<p class="prose"><a class="button" href="<?php echo esc_url( kavi_page_url( 'booking' ) ); ?>"><?php kavi_e( 'Make a new booking' ); ?></a></p>
			<?php endif; ?>
		</div>
	</section>
	<?php
	get_footer();
	return;
endif;

get_template_part( 'template-parts/page-banner' );
$services            = kavi_services( true );
list( $first, $max ) = kavi_booking_range();
?>

<section class="section booking" data-booking data-first="<?php echo esc_attr( $first ); ?>" data-last="<?php echo esc_attr( $max ); ?>">
	<noscript>
		<div class="wrap prose"><p><?php echo kavi_t( 'Online booking needs JavaScript. Call us on %s and we will book you in.', kavi_phone_link() ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p></div>
	</noscript>

	<div class="wrap booking__grid">
		<form class="booking__steps" novalidate data-booking-form>

			<fieldset class="step" data-step="service">
				<legend class="step__title"><span class="step__number">1</span> <?php kavi_e( 'What do you need?' ); ?></legend>
				<div class="choices">
					<?php foreach ( $services as $service ) : ?>
						<label class="choice">
							<input type="radio" name="service" value="<?php echo esc_attr( $service['id'] ); ?>" data-name="<?php echo esc_attr( $service['name'] ); ?>" data-duration="<?php echo esc_attr( $service['duration'] ); ?>" data-price="<?php echo esc_attr( null !== $service['price'] ? kavi_format_price( $service['price'] ) : '' ); ?>"<?php checked( $chosen, $service['id'] ); ?>>
							<span class="choice__photo"><?php echo kavi_image( $service['image'], '(min-width: 900px) 220px, 96px', array( 'alt' => '', 'size' => 'medium_large' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="choice__body">
								<span class="choice__name"><?php echo esc_html( $service['name'] ); ?></span>
								<span class="choice__facts"><?php echo esc_html( $service['duration'] ); ?> min<?php echo null !== $service['price'] ? ', ' . esc_html( kavi_format_price( $service['price'] ) ) : ''; ?></span>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<section class="step is-waiting" data-step="when" aria-labelledby="step-when" inert>
				<h2 class="step__title" id="step-when" tabindex="-1"><span class="step__number">2</span> <?php kavi_e( 'When suits you?' ); ?></h2>
				<div class="when">
					<div class="calendar" data-calendar>
						<div class="calendar__head">
							<button class="round-button round-button--dark" type="button" data-month-prev aria-label="<?php kavi_e( 'Previous month' ); ?>"><?php echo kavi_icon( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
							<p class="calendar__month" data-month-name aria-live="polite"></p>
							<button class="round-button round-button--dark" type="button" data-month-next aria-label="<?php kavi_e( 'Next month' ); ?>"><?php echo kavi_icon( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
						</div>
						<div class="calendar__weekdays" aria-hidden="true"><span><?php kavi_e( 'Mon' ); ?></span><span><?php kavi_e( 'Tue' ); ?></span><span><?php kavi_e( 'Wed' ); ?></span><span><?php kavi_e( 'Thu' ); ?></span><span><?php kavi_e( 'Fri' ); ?></span><span><?php kavi_e( 'Sat' ); ?></span><span><?php kavi_e( 'Sun' ); ?></span></div>
						<div class="calendar__days" data-days role="group" aria-label="<?php kavi_e( 'Choose a day' ); ?>"></div>
						<p class="calendar__key"><span class="key key--open"><?php kavi_e( 'Free' ); ?></span><span class="key key--full"><?php kavi_e( 'Full' ); ?></span><span class="key key--closed"><?php kavi_e( 'Closed' ); ?></span></p>
					</div>
					<div class="times" data-times>
						<h3 class="times__day" data-times-day><?php kavi_e( 'Choose a day first' ); ?></h3>
						<div class="times__board" data-board></div>
						<p class="form-error" role="alert" data-when-error hidden></p>
					</div>
				</div>
			</section>

			<section class="step is-waiting" data-step="details" aria-labelledby="step-details" inert>
				<h2 class="step__title" id="step-details" tabindex="-1"><span class="step__number">3</span> <?php kavi_e( 'Who is coming?' ); ?></h2>
				<div class="fields">
					<p class="field">
						<label for="booking-name"><?php kavi_e( 'Name' ); ?></label>
						<input id="booking-name" name="name" type="text" autocomplete="name" maxlength="80" required>
					</p>
					<p class="field">
						<label for="booking-phone"><?php kavi_e( 'Phone' ); ?></label>
						<input id="booking-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" maxlength="30" required>
					</p>
					<p class="field">
						<label for="booking-email"><?php kavi_e( 'Email' ); ?></label>
						<input id="booking-email" name="email" type="email" autocomplete="email" maxlength="120" required>
					</p>
					<p class="field field--wide">
						<label for="booking-note"><?php kavi_e( 'Anything we should know?' ); ?> <span class="field__optional"><?php kavi_e( 'Optional' ); ?></span></label>
						<textarea id="booking-note" name="note" rows="3" maxlength="500"></textarea>
					</p>
					<p class="field field--trap" aria-hidden="true">
						<label for="booking-website"><?php kavi_e( 'Website' ); ?></label>
						<input id="booking-website" name="website" type="text" tabindex="-1" autocomplete="off">
					</p>
				</div>
				<p class="form-error" role="alert" data-form-error hidden></p>
				<p class="booking__submit">
					<button class="button button--big" type="submit" data-submit><?php kavi_e( 'Confirm booking' ); ?></button>
				</p>
				<p class="booking__privacy">
					<?php kavi_e( 'We use these details only for this appointment.' ); ?>
					<?php if ( get_privacy_policy_url() ) : ?>
						<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php kavi_e( 'How we handle them' ); ?></a>
					<?php endif; ?>
				</p>
			</section>
		</form>

		<div class="booking__done prose" data-done hidden>
			<h2 class="display" tabindex="-1" data-done-title></h2>
			<p data-done-text></p>
			<div class="booking__done-actions">
				<a class="button" data-done-calendar download="kavi-kavi.ics" href="#"><?php kavi_e( 'Add to my calendar' ); ?></a>
				<a class="button button--outline" href="<?php echo esc_url( kavi_directions_url() ); ?>" target="_blank" rel="noopener"><?php kavi_e( 'Get directions' ); ?></a>
			</div>
			<p><a data-done-manage href="#"><?php kavi_e( 'See or cancel this booking' ); ?></a></p>
		</div>

		<aside class="booking__ticket" aria-label="<?php kavi_e( 'Your booking so far' ); ?>">
			<div class="ticket" data-ticket>
				<p class="ticket__shop">Kavi Kavi</p>
				<dl class="ticket__rows">
					<div><dt><?php kavi_e( 'Service' ); ?></dt><dd data-ticket-row="service"><?php kavi_e( 'Not chosen yet' ); ?></dd></div>
					<div><dt><?php kavi_e( 'Day' ); ?></dt><dd data-ticket-row="day"><?php kavi_e( 'Not chosen yet' ); ?></dd></div>
					<div><dt><?php kavi_e( 'Time' ); ?></dt><dd data-ticket-row="time"><?php kavi_e( 'Not chosen yet' ); ?></dd></div>
					<div data-ticket-price hidden><dt><?php kavi_e( 'Price' ); ?></dt><dd data-ticket-row="price"></dd></div>
				</dl>
				<p class="ticket__foot" data-ticket-foot><?php echo esc_html( kavi_opt( 'street' ) ); ?></p>
				<p class="ticket__stamp" data-stamp aria-hidden="true"><?php kavi_e( 'Booked' ); ?></p>
			</div>
			<p class="booking__help"><?php echo kavi_t( 'Rather talk? Call %s.', kavi_phone_link() ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		</aside>
	</div>
</section>

<?php
get_footer();
