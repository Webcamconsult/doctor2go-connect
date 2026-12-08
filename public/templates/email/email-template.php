<?php
/**
 * Layout of the e-mails (D2GC_Email::render()). Override: copy to your theme as d2g/email/email-template.php.
 *
 * Responsive: at most 550px wide, narrower on small screens (fluid tables with padding instead of fixed widths,
 * the media query only makes the padding smaller where it is supported).
 *
 * @var string $content  HTML of the e-mail
 * @var string $logo_url logo (Settings → E-mail), can be empty
 * @var string $site_url
 * @var string $footer   footer text (HTML), can be empty
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
	<head>
	<meta http-equiv="Content-Type" content="text/html;UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<style type="text/css">
		body { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
		.d2gc-mail-body img { max-width: 100%; height: auto; }
		.d2gc-mail-body table { max-width: 100%; }
		@media only screen and (max-width: 600px) {
			.d2gc-mail-outer { padding: 0 !important; }
			.d2gc-mail-pad { padding-left: 15px !important; padding-right: 15px !important; }
		}
	</style>
	</head>
	<body style="margin: 0px; background-color: #F4F3F4; font-family: Helvetica, Arial, sans-serif; font-size:12px;" text="#444444" bgcolor="#F4F3F4" link="#21759B" alink="#21759B" vlink="#21759B" marginheight="0" topmargin="0" marginwidth="0" leftmargin="0">
	<table width="100%" cellspacing="0" cellpadding="0" border="0">
		<tbody>
		<tr>
			<td align="center">
			<!--[if mso]><table width="550" cellspacing="0" cellpadding="0" border="0" align="center"><tr><td><![endif]-->
			<table width="100%" style="max-width: 550px;" cellspacing="0" cellpadding="0" border="0" align="center" bgcolor="#ffffff">
			<tbody>
			<tr>
			<td class="d2gc-mail-outer" style="padding: 15px;">
			<table width="100%" style="border: solid 1px #d9d9d9;" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff">
				<tbody>
					<tr>
						<td class="d2gc-mail-pad" style="padding: 30px 30px 15px 30px; line-height: 32px; text-align: center; font-size: 32px; font-family: Helvetica, Arial, sans-serif; color: #444;">
							<a style="text-decoration: none;" href="<?php echo esc_url( $site_url ); ?>" target="_blank" rel="noopener">
								<?php if ( $logo_url ) { ?>
									<img style="display: inline-block; max-width: 250px; width: auto; height: auto; border: 0;" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
								<?php } else { ?>
									<?php echo esc_html( get_bloginfo( 'name' ) ); ?>
								<?php } ?>
							</a>
						</td>
					</tr>
					<tr>
						<td class="d2gc-mail-pad" style="padding: 0 30px;">
							<div class="d2gc-mail-body" style="border-top: solid 1px #d9d9d9; padding: 15px 0; color: #444; line-height: 1.6; font-size: 12px; font-family: Arial, sans-serif; word-wrap: break-word; overflow-wrap: break-word;">
								<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the e-mail itself ?>
							</div>
						</td>
					</tr>
					<?php if ( $footer ) { ?>
					<tr>
						<td class="d2gc-mail-pad" style="padding: 0 30px;">
							<div style="border-top: solid 1px #d9d9d9; padding: 15px 0; color: #999999; line-height: 1.5; font-size: 11px; font-family: Arial, sans-serif; word-wrap: break-word; overflow-wrap: break-word;">
								<?php echo wp_kses_post( $footer ); ?>
							</div>
						</td>
					</tr>
					<?php } ?>
				</tbody>
			</table>
			</td>
			</tr>
			</tbody>
			</table>
			<!--[if mso]></td></tr></table><![endif]-->
			</td>
		</tr>
		</tbody>
	</table>
	</body>
</html>
