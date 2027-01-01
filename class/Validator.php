<?php
/**
 * EinContact: confere o que o visitante enviou contra os campos configurados
 *
 * @author Albert E. Souza (Einsoft)
 */

namespace XoopsModules\Eincontact;

final class Validator
{
	public array $errors = [];
	public array $values = [];  // nome do campo => texto enviado; na lista múltipla, as escolhas válidas
	public array $lines = [];   // [rótulo, texto] para a mensagem, na ordem do formulário
	public array $files = [];   // anexos aceitos
	public string $sector = ''; // e-mail do setor escolhido, tirado da configuração

	// $input e $files são $_POST e $_FILES; $verify traz os erros do código da imagem, mostrados no lugar do campo
	public function __construct(array $fields, private array $input, array $files, int $max_size, array $verify = [])
	{
		foreach ($fields as $field) {
			match ($field['type']) {
				'text', 'password', 'textarea', 'widetextarea', 'radio' => $this->text($field),
				'checkbox' => $this->boxes($field),
				'select'   => $this->choice($field),
				'selrecip' => $this->sector($field),
				'file'     => $this->file($field, $files[$field['fieldname']] ?? [], $max_size),
				'verify'   => array_push($this->errors, ...$verify),
				default    => null,
			};
		}

		// Vão para o cabeçalho do e-mail: sem quebra de linha, seja qual for o tipo do campo
		foreach (array_intersect_key($this->values, ['fm_name' => 1, 'fm_email' => 1]) as $value) {
			if (self::hasBreak(implode(', ', (array)$value))) {
				$this->errors[] = _MD_DDFM_INVALIDINPUT;
			}
		}
	}

	private function text(array $field): void
	{
		$type = $field['type'];
		$value = $this->read($field['fieldname']);
		$check = $type === 'text' && $value !== '' ? strtolower($field['ver']) : '';

		$error = match (true) {
			$value === null => _MD_DDFM_INVALIDINPUT,
			$value === '' && self::isTrue($field['req']) => _MD_DDFM_MISSINGFIELD,
			// strlen conta bytes: letra com acento vale dois
			$type !== 'radio' && strlen($value) > (int)$field['max'] => $field['max'] . ' ' . _MD_DDFM_MAXCHARLIMIT,
			in_array($type, ['text', 'password'], true) && self::hasBreak($value) => _MD_DDFM_INVALIDINPUT,
			$check === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL) => _MD_DDFM_INVALIDEMAIL,
			$check === 'url' && !self::isUrl($value) => _MD_DDFM_INVALIDURL,
			$type === 'password' && self::isTrue($field['confirm'])
				&& $value !== $this->read($field['fieldname'] . 'c') => _MD_DDFM_NOMATCH,
			default => '',
		};

		$this->fail($error, $field);
		$this->keep($field, $field['fieldname'], $value ?? '');
	}

	private function boxes(array $field): void
	{
		$marked = [];

		foreach ($field['boxes'] as $box) {
			$value = $this->read($box['name']);

			if ($value === null) {
				$this->fail(_MD_DDFM_INVALIDINPUT, $field);
			} elseif ($value !== '') {
				$marked[] = $value;
			} elseif ($box['required']) {
				$this->fail(_MD_DDFM_MISSINGFIELD, $field);
			}

			$this->values[$box['name']] = $value ?? '';
		}

		$this->lines[] = [$field['label'], implode(', ', $marked)];
	}

	// Com uma escolha só, a primeira opção é o aviso ("Escolha") e não vale como resposta
	private function choice(array $field): void
	{
		$multi = self::isTrue($field['multi']);
		$options = array_values(array_filter($field['options'], fn($o) => !str_starts_with($o, '#')));
		$hint = $multi ? '' : ($options[0] ?? '');
		$raw = $this->input[$field['fieldname']] ?? '';
		$sent = array_filter(is_array($raw) ? $raw : [trim($raw)], fn($v) => $v !== '' && $v !== $hint);
		$valid = array_filter($sent, fn($v) => in_array($v, $options, true));

		if ((is_array($raw) && !$multi) || count($valid) < count($sent)) {
			$this->fail(_MD_DDFM_INVALIDINPUT, $field);
		} elseif (!$sent && self::isTrue($field['req'])) {
			$this->fail(_MD_DDFM_MISSINGFIELD, $field);
		}

		$this->keep($field, $field['fieldname'], $multi ? array_unique($valid) : implode('', $valid));
	}

	private function sector(array $field): void
	{
		$value = $this->read('fm_selrecip');
		$email = $field['sectors'][$value ?? ''] ?? null;

		if ($value === '' || $value === $field['hint']) {
			$this->fail(_MD_DDFM_MISSINGFIELD, $field);
		} elseif ($email === null) {
			$this->fail(_MD_DDFM_INVALIDINPUT, $field);
		} elseif (filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$this->sector = $email;
		}

		$this->keep($field, 'fm_selrecip', $email === null ? '' : $value);
	}

	private function file(array $field, array $file, int $max_size): void
	{
		$error = Upload::error($field, $file, $max_size);
		$name = $error === '' ? ($file['name'] ?? '') : '';

		if ($error !== '') {
			$this->errors[] = $error;
		} elseif ($name !== '') {
			$this->files[] = ['file' => $name, 'tmpfile' => $file['tmp_name']];
			$this->lines[] = [_MD_DDFM_ATTACHED, $name];
		}

		$this->values[$field['fieldname']] = $name;
	}

	// Texto enviado, sem espaços nas pontas; null quando veio uma lista no lugar
	private function read(string $name): ?string
	{
		$value = $this->input[$name] ?? '';
		return is_string($value) ? trim($value) : null;
	}

	private function keep(array $field, string $name, string|array $value): void
	{
		$this->values[$name] = $value;
		$this->lines[] = [$field['label'], implode(', ', (array)$value)];
	}

	private function fail(string $phrase, array $field): void
	{
		if ($phrase !== '') {
			$this->errors[] = $phrase . " '" . $field['label'] . "'";
		}
	}

	private static function isTrue(string $option): bool
	{
		return strtolower($option) === 'true';
	}

	private static function hasBreak(string $text): bool
	{
		return preg_match('/[\r\n]|%0[ad]/i', $text) === 1;
	}

	// Confere só o formato. O servidor nunca acessa o que o visitante digitou
	private static function isUrl(string $link): bool
	{
		if (!preg_match('/^[a-z][a-z0-9+.-]*:(?!\d)/i', $link)) {
			$link = 'http://' . $link; // sem esquema: example.com ou example.com:8080
		}

		return preg_match('/^https?:/i', $link)
			&& filter_var($link, FILTER_VALIDATE_URL)
			&& str_contains((string)parse_url($link, PHP_URL_HOST), '.');
	}
}
