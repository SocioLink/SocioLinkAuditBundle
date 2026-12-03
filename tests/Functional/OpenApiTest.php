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
	 * Creation Date: 03/12/2026 18:10
	 *
	 * Description: Tests de la documentation OpenAPI en français : opérations, erreurs, paramètres et champs.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	/**
	 * Documentation OpenAPI en français : résumé et description de chaque opération, de chaque paramètre et de chaque champ.
	 */
	final class OpenApiTest extends AuditTestCase {
		/** @var array<string, mixed> */
		private array $spec;

		protected function setUp(): void {
			parent::setUp();
			$this->spec = $this->get('/api/docs', accept: 'application/vnd.openapi+json')['body'];
		}

		public function testThreeReadOnlyOperationsAreDocumentedAndNothingElse(): void {
			$paths = array_filter($this->spec['paths'], static fn(string $path): bool => str_contains($path, 'audits'), ARRAY_FILTER_USE_KEY);

			self::assertEqualsCanonicalizing(['/api/audits', '/api/audits/transactions/{hash}', '/api/audits/{id}'], array_keys($paths));
			foreach ($paths as $item) {
				self::assertSame(['get'], array_keys($item), 'lecture seule : aucun autre verbe');
			}
		}

		public function testEachOperationHasAFrenchSummaryAndDescription(): void {
			foreach (['/api/audits', '/api/audits/transactions/{hash}', '/api/audits/{id}'] as $path) {
				$operation = $this->spec['paths'][$path]['get'];
				self::assertNotEmpty($operation['summary'], $path);
				self::assertStringContainsString('403', $operation['description'], $path);
				self::assertMatchesRegularExpression('/[éèàê]/u', $operation['description'] . $operation['summary'], $path);
			}
		}

		public function testErrorsAreDocumented(): void {
			self::assertEqualsCanonicalizing(['200', '401', '403', '422'], array_keys($this->spec['paths']['/api/audits']['get']['responses']));
			self::assertArrayHasKey('404', $this->spec['paths']['/api/audits/{id}']['get']['responses']);
			self::assertArrayHasKey('404', $this->spec['paths']['/api/audits/transactions/{hash}']['get']['responses']);
		}

		public function testEveryQueryParameterHasADescription(): void {
			$parameters = [];
			foreach ($this->spec['paths']['/api/audits']['get']['parameters'] as $parameter) {
				$parameters[$parameter['name']] = $parameter;
			}

			foreach (['entity', 'id', 'author', 'type', 'after', 'before', 'page', 'itemsPerPage'] as $name) {
				self::assertArrayHasKey($name, $parameters);
				self::assertNotEmpty($parameters[$name]['description'] ?? null, $name);
			}
		}

		public function testEveryFieldHasADescription(): void {
			$schema = $this->spec['components']['schemas']['AuditEntry'] ?? null;
			self::assertNotNull($schema, implode(',', array_keys($this->spec['components']['schemas'])));

			foreach (['id', 'entity', 'objectId', 'type', 'diffs', 'transactionHash', 'author', 'apikey', 'application', 'ip', 'createdAt'] as $field) {
				self::assertArrayHasKey($field, $schema['properties']);
				self::assertNotEmpty($schema['properties'][$field]['description'] ?? null, $field);
			}
		}
	}
