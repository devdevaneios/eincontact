<?php
/**
 * EinContact: regras do arquivo anexado
 *
 * @author Albert E. Souza (Einsoft)
 */

namespace XoopsModules\Eincontact;

final class Upload
{
	// Recebe um item de $_FILES e devolve a frase do erro, ou vazio. A extensão não prova o conteúdo
	public static function error(array $field, array $file, int $max_size): string
	{
		$status = $file['error'] ?? UPLOAD_ERR_NO_FILE;
		$name = $file['name'] ?? '';
		$label = " '" . $field['label'] . "'";

		return match (true) {
			is_array($status) => _MD_DDFM_INVALIDINPUT . $label,
			$status === UPLOAD_ERR_NO_FILE => strtolower($field['req']) === 'true' ? _MD_DDFM_MISSINGFILE . $label : '',
			$status === UPLOAD_ERR_INI_SIZE, $status === UPLOAD_ERR_FORM_SIZE => _MD_DDFM_FILETOOBIG . ' ' . $name,
			$status !== UPLOAD_ERR_OK, $file['size'] === 0 => _MD_DDFM_UPLOADERR . ' ' . $name,
			!self::isAllowed($name, $field['allowed']) => _MD_DDFM_INVALIDEXT . ' ' . $name,
			$file['size'] >= $max_size => _MD_DDFM_FILETOOBIG . ' ' . $name,
			!is_uploaded_file($file['tmp_name']) => _MD_DDFM_UPLOADERR . ' ' . $name,
			default => '',
		};
	}

	private static function isAllowed(string $name, string $allowed): bool
	{
		$extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

		return $allowed === ''
			|| ($extension !== '' && in_array($extension, array_map('trim', explode(',', strtolower($allowed))), true));
	}
}
