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
	 * Creation Date: 03/12/2026 18:01
	 *
	 * Description: Page de résultats d'audit : lignes de la page et total toutes pages confondues.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Reader;

	/**
	 * Une page de résultats : les lignes de la page, du plus récent au plus ancien, et le nombre total de lignes qui
	 * répondent aux critères (toutes pages confondues).
	 */
	final readonly class AuditPage {
		/**
		 * @param list<AuditRecord> $records Lignes de la page
		 * @param int               $total   Nombre total de lignes correspondant aux critères
		 */
		public function __construct(public array $records, public int $total) {}
	}
