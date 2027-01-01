<?php
/**
 * EinContact: lê a preferência "Campos do formulário"
 *
 * @author Albert E. Souza (Einsoft)
 */

namespace XoopsModules\Eincontact;

final class Fields
{
	private const KEYS = [
		'type', 'class', 'label', 'fieldname', 'req', 'max', 'rows', 'ver', 'confirm',
		'data', 'multi', 'allowed', 'default', 'legend', 'text',
	];

	/**
	 * Um campo por linha, no formato chave=valor|chave=valor. Toda chave conhecida vem preenchida.
	 * O "data" também vem lido: options (select e radio), hint e sectors (selrecip), boxes (checkbox).
	 */
	public static function parse(string $config): array
	{
		$fields = [];

		foreach (preg_split('/[\r\n]+/', $config) as $line) {
			$field = self::line($line);

			if ($field['type'] === '') {
				continue; // linha vazia ou sem tipo não é campo
			}

			switch ($field['type']) {
				case 'select':
				case 'radio':
					$field['options'] = self::options($field['data']);
					break;
				case 'selrecip':
					[$field['hint'], $field['sectors']] = self::sectors($field['data']);
					break;
				case 'checkbox':
					$field['boxes'] = self::boxes($field['data']);
					break;
			}

			$fields[] = $field;
		}

		return $fields;
	}

	private static function line(string $line): array
	{
		$field = array_fill_keys(self::KEYS, '');

		foreach (explode('|', $line) as $pair) {
			[$key, $value] = array_map('trim', explode('=', $pair, 2)) + [1 => ''];

			if (isset($field[$key])) {
				$field[$key] = $value;
			}
		}

		return $field;
	}

	// Itens com os espaços do jeito que o navegador envia: aparados e sem repetição
	private static function options(string $data): array
	{
		return array_map('trim', explode(',', preg_replace('/[ \t\r\n\f]+/', ' ', $data)));
	}

	// Separa o aviso inicial dos setores: nome => e-mail
	// Item com @ é e-mail e nunca aparece na página, mesmo com a configuração errada
	private static function sectors(string $data): array
	{
		$parts = self::options($data);
		$is_mail = fn($i) => str_contains($parts[$i] ?? '', '@');
		$sectors = [];

		for ($i = 1; $i < count($parts); $i++) {
			$name = $parts[$i];

			if ($name === '' || $is_mail($i)) {
				continue;
			}

			$sectors[$name] = '';

			// Sem @ no próximo item e com @ no seguinte: o próximo já é outro setor
			if ($is_mail($i + 1) || !$is_mail($i + 2)) {
				$sectors[$name] = $parts[++$i] ?? '';
			}
		}

		// E-mail logo depois do aviso: ordem desconhecida, então tudo vai ao e-mail geral
		if ($is_mail(1)) {
			$sectors = array_fill_keys(array_keys($sectors), '');
		}

		return [$is_mail(0) ? '' : $parts[0], $sectors];
	}

	// Cada caixa ocupa quatro itens: nome do campo, texto, marcada, obrigatória
	private static function boxes(string $data): array
	{
		$boxes = [];

		foreach (array_chunk(self::options($data), 4) as $item) {
			[$name, $text, $checked, $required] = $item + ['', '', '', ''];

			if ($name !== '') {
				$boxes[] = [
					'name'     => $name,
					'text'     => $text,
					'checked'  => strtolower($checked) === 'true',
					'required' => strtolower($required) === 'true',
				];
			}
		}

		return $boxes;
	}
}
