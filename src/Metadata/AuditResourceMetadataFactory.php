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
	 * Creation Date: 03/12/2026 18:03
	 *
	 * Description: Décorateur des métadonnées API Platform : pose sur AuditEntry la sécurité, le préfixe de route et la taille
	 *              maximale de page de la configuration.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Metadata;

	use ApiPlatform\Metadata\CollectionOperationInterface;
	use ApiPlatform\Metadata\Operations;
	use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
	use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
	use SocioLink\AuditBundle\ApiResource\AuditEntry;

	/**
	 * Pose sur la ressource AuditEntry les réglages qui viennent de la configuration `sociolink_audit` et ne peuvent pas
	 * s'écrire dans un attribut PHP : expression de sécurité, préfixe de route et taille maximale de page.
	 *
	 * Pourquoi un décorateur : l'attribut #[ApiResource] est une constante de la classe ; la configuration de l'application ne
	 * peut l'atteindre que par les métadonnées. Toute autre ressource passe sans modification.
	 */
	final readonly class AuditResourceMetadataFactory implements ResourceMetadataCollectionFactoryInterface {
		/**
		 * @param ResourceMetadataCollectionFactoryInterface $decorated    Fabrique décorée
		 * @param string                                     $security      Expression de sécurité (`security`)
		 * @param string                                     $routePrefix   Préfixe de route normalisé (« » ou « /x »)
		 * @param int                                        $maxItemsPerPage Taille maximale de page
		 */
		public function __construct(
			private ResourceMetadataCollectionFactoryInterface $decorated,
			private string $security,
			private string $routePrefix,
			private int $maxItemsPerPage,
		) {}

		/**
		 * Métadonnées de la ressource ; celles d'AuditEntry sont complétées, les autres rendues telles quelles.
		 */
		public function create(string $resourceClass): ResourceMetadataCollection {
			$collection = $this->decorated->create($resourceClass);

			if ($resourceClass !== AuditEntry::class) {
				return $collection;
			}

			foreach ($collection as $index => $resource) {
				$operations = [];

				foreach ($resource->getOperations() ?? [] as $name => $operation) {
					$operation = $operation->withSecurity($this->security);

					if ($this->routePrefix !== '') {
						$operation = $operation->withRoutePrefix($this->routePrefix);
					}

					if ($operation instanceof CollectionOperationInterface) {
						$operation = $operation->withPaginationMaximumItemsPerPage($this->maxItemsPerPage);
					}

					$operations[$name] = $operation;
				}

				$collection[$index] = $resource->withOperations(new Operations($operations));
			}

			return $collection;
		}
	}
