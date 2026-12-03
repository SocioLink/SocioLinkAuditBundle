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
	 * Description: Erreur de configuration du catalogue des entités auditées (nom court en double, connexions multiples).
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Catalogue;

	use LogicException;

	/**
	 * Le catalogue des entités auditées est inutilisable : deux entités de même nom court, ou plusieurs connexions de stockage.
	 * C'est une erreur de configuration de l'application, jamais une erreur du client : elle n'est pas convertie en 4xx.
	 */
	final class AuditCatalogueException extends LogicException {}
