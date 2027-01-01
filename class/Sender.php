<?php
/**
 * EinContact: envia a mensagem pela classe de e-mail do XOOPS
 *
 * @author Albert E. Souza (Einsoft)
 */

namespace XoopsModules\Eincontact;

use XoopsMultiMailer;

require_once XOOPS_ROOT_PATH . '/class/mail/xoopsmultimailer.php';

final class Sender
{
	/**
	 * O remetente é o site, e a resposta vai ao visitante.
	 * XoopsMultiMailer já lê a configuração de e-mail do XOOPS: método, SMTP e endereço do remetente.
	 */
	public static function send(string $recipients, string $name, string $email, string $subject, string $text, array $files): bool
	{
		// Campo de e-mail sem ver=email aceita qualquer texto: sem endereço de verdade, sai sem resposta
		$email = XoopsMultiMailer::validateAddress($email) ? $email : '';

		try {
			$config = xoops_getHandler('config')->getConfigsByCat(XOOPS_CONF_MAILER);

			$mail = new XoopsMultiMailer();
			$mail->FromName = ($config['fromname'] ?? '') ?: $GLOBALS['xoopsConfig']['sitename'];
			$mail->Subject = $subject;
			$mail->Body = $text;

			foreach (self::recipients($recipients) as [$kind, $address]) {
				match ($kind) {
					'to'  => $mail->addAddress($address),
					'cc'  => $mail->addCC($address),
					'bcc' => $mail->addBCC($address),
				};
			}

			if ($email !== '') {
				$mail->addReplyTo($email, $name);
			}

			foreach ($files as $file) {
				$mail->addAttachment($file['tmpfile'], $file['file']);
			}

			return $mail->send();
		} catch (\Exception $e) {
			// O servidor pode citar o visitante na resposta: o endereço dele fica fora do registro
			$reason = 'EinContact: message not sent. ' . trim(preg_replace('/\s+/', ' ', str_replace($email, '[visitor]', $e->getMessage())));
			trigger_error($reason, E_USER_WARNING); // debug do XOOPS
			error_log($reason); // o XOOPS não repassa o aviso ao log do PHP

			return false;
		}
	}

	/**
	 * Lê "a@x.com, Nome <b@x.com>" ou "to=a@x.com|cc=b@x.com|bcc=c@x.com"; o que não é endereço fica de fora
	 *
	 * @return array lista de [to|cc|bcc, endereço]
	 */
	private static function recipients(string $text): array
	{
		$found = [];

		foreach (explode('|', $text) as $part) {
			preg_match('/^\s*(?:(to|cc|bcc)\s*=)?(.*)$/is', $part, $match);

			foreach (explode(',', $match[2]) as $address) {
				$address = trim(preg_replace('/^.*<(.*)>.*$/s', '$1', $address));

				if (XoopsMultiMailer::validateAddress($address)) {
					$found[] = [strtolower($match[1]) ?: 'to', $address];
				}
			}
		}

		return $found;
	}
}
