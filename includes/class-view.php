<?php
/**
 * Shared settings screen controls and links.
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Renders shared settings controls and links.
 *
 * @since 1.0.0
 */
final class View {
	/**
	 * Builds the dashboard URL for a settings tab.
	 *
	 * @since 1.0.0
	 *
	 * @param string $tab Settings tab slug.
	 * @return string Admin URL for the selected tab.
	 */
	public static function url( string $tab = 'general' ): string {
		return admin_url( 'admin.php?page=olympusguard&tab=' . $tab );
	}

	/**
	 * Renders a labeled settings switch.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Setting or form identifier.
	 * @param string $label Visible label.
	 * @param string $hint Optional explanatory text.
	 * @param bool   $locked Whether new activation is blocked.
	 * @return void
	 */
	public static function toggle( string $name, string $label, string $hint = '', bool $locked = false ): void {
		$on = Config::settings()[ $name ];
		$id = 'olympusguard-' . $name;
		?>
		<div class="olympusguard-row">
			<div>
				<span id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></span>
				<?php
				if ( $hint ) :
					?>
					<small id="<?php echo esc_attr( $id . '-hint' ); ?>"><?php echo esc_html( $hint ); ?></small><?php endif; ?>
			</div>
			<span class="olympusguard-switch">
				<input type="checkbox" role="switch" name="<?php echo esc_attr( $name ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>"
				<?php
				if ( $hint ) :
					?>
					aria-describedby="<?php echo esc_attr( $id . '-hint' ); ?>"<?php endif; ?> <?php checked( $on ); ?> <?php disabled( $locked && ! $on ); ?>>
				<span aria-hidden="true"></span>
			</span>
		</div>
		<?php
	}

	/**
	 * Renders an external resource link.
	 *
	 * @since 1.0.0
	 *
	 * @param string $url External destination.
	 * @param string $label Visible label.
	 * @return void
	 */
	public static function link( string $url, string $label ): void {
		echo '<a target="_blank" rel="noopener noreferrer" href="' . esc_url( $url ) . '">' . esc_html( $label ) . ' <span aria-hidden="true">↗</span></a>';
	}
}
