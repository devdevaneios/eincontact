<?php
/**
 * EinContact: carrega as classes do módulo (XoopsModules\Eincontact\Nome => class/Nome.php)
 *
 * @author Albert E. Souza (Einsoft)
 */

spl_autoload_register(static function (string $class): void {
	$prefix = 'XoopsModules\\Eincontact\\';

	if (str_starts_with($class, $prefix)) {
		$file = dirname(__DIR__) . '/class/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

		if (is_file($file)) {
			require_once $file;
		}
	}
});
