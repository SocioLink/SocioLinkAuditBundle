<?php

	/*
	 * Copyright (c) 2026, SocioLINK SAS.
	 * All rights reserved.
	 *
	 * This source code is proprietary and confidential.
	 * Unauthorized copying, distribution, modification, publication,
	 * or use of this source code, in whole or in part, is strictly prohibited
	 * without the prior written authorization of the copyright owner.
	 *
	 * Author: Xavier KONGOLO <xsompwe@gmail.com>
	 * Creation Date: 03/12/2026 18:07
	 *
	 * Description: Amorçage de PHPUnit : autoload et purge du cache compilé du noyau de test.
	 */

	declare(strict_types=1);

	require dirname(__DIR__) . '/vendor/autoload.php';

	/* Cache du noyau de test vidé au début de chaque exécution : une modification du bundle ne doit jamais être masquée par un conteneur compilé périmé */
	$cache = sys_get_temp_dir() . '/sociolink_audit_bundle';
	if (is_dir($cache)) {
		$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($cache, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
		foreach ($iterator as $file) {
			$file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
		}
	}
