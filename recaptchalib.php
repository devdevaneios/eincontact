<?php
/*
 * reCAPTCHA v2. Mantém os nomes de função da biblioteca v1, que o Google desativou.
 * Documentação: https://developers.google.com/recaptcha/docs/display
 */

class ReCaptchaResponse {
        public $is_valid = false;
        public $error = '';
}

/* HTML do desafio, para dentro do formulário */
function recaptcha_get_html ($pubkey)
{
	if ($pubkey == '') {
		return '<p>To use reCAPTCHA you must get an API key from <a href="https://www.google.com/recaptcha/admin">https://www.google.com/recaptcha/admin</a></p>';
	}

	return '<script src="https://www.google.com/recaptcha/api.js" async defer></script>'
		. '<div class="g-recaptcha" data-sitekey="' . htmlspecialchars($pubkey, ENT_QUOTES) . '"></div>';
}

/* Pergunta ao Google se a resposta vale. Sem chave, sem resposta ou sem conexão: não vale. */
function recaptcha_check_answer ($privkey, $remoteip, $response)
{
	$result = new ReCaptchaResponse();

	if ($privkey == '' || !is_string($response) || $response == '') {
		$result->error = 'missing-input';
		return $result;
	}

	$context = stream_context_create(array('http' => array(
		'method'  => 'POST',
		'header'  => 'Content-Type: application/x-www-form-urlencoded',
		'content' => http_build_query(array('secret' => $privkey, 'response' => $response, 'remoteip' => $remoteip)),
		'timeout' => 10,
	)));
	$answer = json_decode((string)@file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context), true);

	$result->is_valid = ($answer['success'] ?? false) === true;
	$result->error = implode(', ', $answer['error-codes'] ?? array());

	return $result;
}
