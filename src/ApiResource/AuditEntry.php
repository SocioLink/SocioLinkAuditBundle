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
	 * Creation Date: 03/12/2026 18:02
	 *
	 * Description: Ressource API Platform en lecture seule (REST) qui expose l'historique d'auditor : recherche, entrée unique,
	 *              transaction ; pas de GraphQL.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\ApiResource;

	use ApiPlatform\Metadata\ApiProperty;
	use ApiPlatform\Metadata\ApiResource;
	use ApiPlatform\Metadata\Get;
	use ApiPlatform\Metadata\GetCollection;
	use ApiPlatform\Metadata\Link;
	use ApiPlatform\Metadata\QueryParameter;
	use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
	use ApiPlatform\OpenApi\Model\Parameter as OpenApiParameter;
	use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
	use DateTimeImmutable;
	use SocioLink\AuditBundle\OpenApi\AuditEntryOpenApi;
	use SocioLink\AuditBundle\State\AuditEntryProvider;

	/**
	 * Entrée de l'historique d'un objet : ressource API Platform en lecture seule, sans table, alimentée par
	 * AuditEntryProvider à partir des tables « *_audit » de damienharper/auditor.
	 *
	 * Opérations (REST seulement, aucune opération GraphQL) :
	 *   - GET /audits?entity=Profile&id={uuid} : historique d'un objet ;
	 *   - GET /audits?author={uuid}            : modifications d'un auteur, toutes entités ;
	 *   - GET /audits/{id}                     : une entrée (identifiant « Entité-numéro », ex. « Profile-42 ») ;
	 *   - GET /audits/transactions/{hash}      : toutes les entrées d'une même transaction.
	 * Le préfixe de route, l'expression de sécurité et la taille maximale de page ne sont PAS fixés ici : ils viennent de la
	 * configuration `sociolink_audit` et sont posés par AuditResourceMetadataFactory.
	 */
	#[ApiResource(
		shortName: 'AuditEntry',
		description: AuditEntryOpenApi::RESOURCE_DESC,
		operations: [
			new Get(
				uriTemplate: '/audits/{id}',
				openapi: new OpenApiOperation(summary: AuditEntryOpenApi::GET_SUMMARY, description: AuditEntryOpenApi::GET_DESC, responses: ['200' => new OpenApiResponse(description: AuditEntryOpenApi::OK_ENTRY), '401' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_401), '403' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_403), '404' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_404_ENTRY), '422' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_422_ID)]),
				paginationEnabled: false,
				name: AuditEntry::OPERATION_GET,
				provider: AuditEntryProvider::class,
			),
			new GetCollection(
				uriTemplate: '/audits',
				openapi: new OpenApiOperation(summary: AuditEntryOpenApi::LIST_SUMMARY, description: AuditEntryOpenApi::LIST_DESC, parameters: [new OpenApiParameter(name: 'page', in: 'query', description: AuditEntryOpenApi::PARAM_PAGE, required: false, schema: ['type' => 'integer', 'minimum' => 1, 'default' => 1]), new OpenApiParameter(name: 'itemsPerPage', in: 'query', description: AuditEntryOpenApi::PARAM_ITEMS_PER_PAGE, required: false, schema: ['type' => 'integer', 'minimum' => 1, 'default' => 15])], responses: ['200' => new OpenApiResponse(description: AuditEntryOpenApi::OK_LIST), '401' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_401), '403' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_403), '422' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_422)]),
				paginationClientItemsPerPage: true,
				name: AuditEntry::OPERATION_LIST,
				provider: AuditEntryProvider::class,
				parameters: [
					'entity' => new QueryParameter(schema: ['type' => 'string', 'pattern' => '^[A-Za-z][A-Za-z0-9_]*$'], description: AuditEntryOpenApi::PARAM_ENTITY, required: false),
					'id' => new QueryParameter(schema: ['type' => 'string'], description: AuditEntryOpenApi::PARAM_ID, required: false),
					'author' => new QueryParameter(schema: ['type' => 'string'], description: AuditEntryOpenApi::PARAM_AUTHOR, required: false),
					'type' => new QueryParameter(schema: ['type' => 'string'], description: AuditEntryOpenApi::PARAM_TYPE, required: false),
					'after' => new QueryParameter(schema: ['type' => 'string'], description: AuditEntryOpenApi::PARAM_AFTER, required: false),
					'before' => new QueryParameter(schema: ['type' => 'string'], description: AuditEntryOpenApi::PARAM_BEFORE, required: false),
				],
			),
			new GetCollection(
				uriTemplate: '/audits/transactions/{hash}',
				uriVariables: ['hash' => new Link(fromClass: AuditEntry::class, identifiers: ['transactionHash'])],
				openapi: new OpenApiOperation(summary: AuditEntryOpenApi::TRANSACTION_SUMMARY, description: AuditEntryOpenApi::TRANSACTION_DESC, parameters: [new OpenApiParameter(name: 'page', in: 'query', description: AuditEntryOpenApi::PARAM_PAGE, required: false, schema: ['type' => 'integer', 'minimum' => 1, 'default' => 1]), new OpenApiParameter(name: 'itemsPerPage', in: 'query', description: AuditEntryOpenApi::PARAM_ITEMS_PER_PAGE, required: false, schema: ['type' => 'integer', 'minimum' => 1, 'default' => 15])], responses: ['200' => new OpenApiResponse(description: AuditEntryOpenApi::OK_TRANSACTION), '401' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_401), '403' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_403), '404' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_404_TRANSACTION), '422' => new OpenApiResponse(description: AuditEntryOpenApi::ERR_422_ID)]),
				paginationClientItemsPerPage: true,
				name: AuditEntry::OPERATION_TRANSACTION,
				provider: AuditEntryProvider::class,
			),
		],
		/* Les champs inconnus restent présents à null : le contrat de la réponse ne change pas selon les données */
		normalizationContext: ['skip_null_values' => false],
		graphQlOperations: [],
	)]
	final class AuditEntry {
		/** Nom de l'opération « une entrée » */
		public const string OPERATION_GET = 'sociolink_audit_get';

		/** Nom de l'opération « recherche » (objet, entité ou auteur) */
		public const string OPERATION_LIST = 'sociolink_audit_list';

		/** Nom de l'opération « transaction » */
		public const string OPERATION_TRANSACTION = 'sociolink_audit_transaction';

		/**
		 * @param string                    $id              Identifiant public : « clé d'entité-numéro d'audit » (ex. « Profile-42 »)
		 * @param string                    $entity          Clé de l'entité auditée (nom court de la classe)
		 * @param string                    $objectId        Identifiant de l'objet audité
		 * @param string                    $type            insert, update, remove, associate ou dissociate
		 * @param array<string, mixed>      $diffs           Différences avant / après par champ, champs sensibles retirés
		 * @param string|null               $transactionHash Empreinte de la transaction (toutes les écritures d'un même flush)
		 * @param string|null               $author          Identifiant de l'auteur
		 * @param string|null               $apikey          Référence de la clé d'API utilisée
		 * @param string|null               $application     Application d'origine de l'écriture
		 * @param string|null               $ip              Adresse IP de l'auteur
		 * @param DateTimeImmutable|null    $createdAt       Date de la modification
		 */
		public function __construct(
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_ID, identifier: true, example: 'Profile-42')]
			public readonly string $id,
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_ENTITY, example: 'Profile')]
			public readonly string $entity,
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_OBJECT_ID, example: '0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e')]
			public readonly string $objectId,
			#[ApiProperty(
				description: AuditEntryOpenApi::FIELD_TYPE,
				schema: [
					'type' => 'string',
					'description' => AuditEntryOpenApi::FIELD_TYPE,
					'enum' => ['insert', 'update', 'remove', 'associate', 'dissociate'],
					'x-enumDescriptions' => [
						'insert' => 'Création de l\'objet',
						'update' => 'Modification de champs',
						'remove' => 'Suppression de l\'objet',
						'associate' => 'Association d\'une relation',
						'dissociate' => 'Dissociation d\'une relation',
					],
					'example' => 'update',
				],
			)]
			public readonly string $type,
			#[ApiProperty(
				description: AuditEntryOpenApi::FIELD_DIFFS,
				schema: ['type' => 'object', 'additionalProperties' => true, 'description' => AuditEntryOpenApi::FIELD_DIFFS],
				example: ['displayName' => ['old' => 'Régie A', 'new' => 'Régie B']],
			)]
			public readonly array $diffs,
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_TRANSACTION_HASH, identifier: false, example: 'a94a8fe5ccb19ba61c4c0873d391e987982fbbd3')]
			public readonly ?string $transactionHash,
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_AUTHOR, example: 'e5d46200-3cca-44ca-9e47-104564e0d075')]
			public readonly ?string $author,
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_APIKEY, example: 'key_8f3a2c')]
			public readonly ?string $apikey,
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_APPLICATION, example: 'sociolink-web')]
			public readonly ?string $application,
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_IP, example: '192.0.2.10')]
			public readonly ?string $ip,
			#[ApiProperty(description: AuditEntryOpenApi::FIELD_CREATED_AT, example: '2026-12-01T08:30:00+00:00')]
			public readonly ?DateTimeImmutable $createdAt,
		) {}
	}
