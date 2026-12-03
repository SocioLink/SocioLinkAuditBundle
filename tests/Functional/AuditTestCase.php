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
	 * Creation Date: 03/12/2026 18:05
	 *
	 * Description: Socle des tests fonctionnels : base SQLite vide, requêtes HTTP au noyau, écritures sous une requête simulée.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use Doctrine\ORM\EntityManagerInterface;
	use Doctrine\ORM\Tools\SchemaTool;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;
	use SocioLink\AuditBundle\Tests\Fixtures\TestKernel;
	use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
	use Symfony\Component\HttpFoundation\Request;
	use Symfony\Component\HttpFoundation\RequestStack;
	use Symfony\Component\HttpKernel\KernelInterface;

	/**
	 * Socle des tests fonctionnels : noyau de test à base SQLite vide à chaque test (tables métier ET tables d'audit), requêtes
	 * HTTP passées directement au noyau, écritures sous une requête simulée pour que l'auteur soit enregistré.
	 */
	abstract class AuditTestCase extends KernelTestCase {
		/** Environnement du noyau de test (voir TestKernel) */
		protected static string $variant = 'test';

		protected static function getKernelClass(): string {
			return TestKernel::class;
		}

		protected function setUp(): void {
			self::bootKernel(['environment' => static::$variant, 'debug' => false]);

			$em = $this->em();
			/* Le schéma est créé après le chargement des métadonnées : CreateSchemaListener ajoute alors les tables « *_audit » */
			$tool     = new SchemaTool($em);
			$metadata = $em->getMetadataFactory()->getAllMetadata();
			/* Une vraie base (AUDIT_TEST_DATABASE_URL) garde ses tables d'un test à l'autre : elles sont recréées vides */
			$tool->dropSchema($metadata);
			$tool->createSchema($metadata);
		}

		protected function tearDown(): void {
			parent::tearDown();
			self::ensureKernelShutdown();
		}

		protected function em(): EntityManagerInterface {
			return self::getContainer()->get('doctrine.orm.entity_manager');
		}

		/**
		 * Exécute des écritures comme le ferait l'application pendant une requête HTTP authentifiée : une requête est empilée
		 * (avec ses en-têtes X-Test-*) le temps du rappel, puis retirée.
		 *
		 * @param array<string, string> $headers En-têtes X-Test-Author, X-Test-Apikey, X-Test-Application, X-Test-Ip
		 * @param array<string, string> $server  Variables serveur de la requête simulée (ex. REMOTE_ADDR)
		 */
		protected function writeAs(array $headers, callable $callback, array $server = []): mixed {
			$request = Request::create('/api/write', 'POST', [], [], [], $server);
			foreach ($headers as $name => $value) {
				$request->headers->set($name, $value);
			}

			$stack = self::getContainer()->get(RequestStack::class);
			$stack->push($request);

			try {
				return $callback($this->em());
			} finally {
				$stack->pop();
			}
		}

		/**
		 * Passe une requête GET au noyau et décode la réponse JSON.
		 *
		 * @param array<string, string> $query Paramètres de requête
		 *
		 * @return array{status: int, body: array<mixed>, headers: array<string, list<string|null>>}
		 */
		protected function get(string $path, string $user = 'admin', array $query = [], string $accept = 'application/json'): array {
			$server = ['HTTP_ACCEPT' => $accept];
			if ($user !== '') {
				$server['PHP_AUTH_USER'] = $user;
				$server['PHP_AUTH_PW'] = TestKernel::PASSWORD;
			}

			$kernel = self::$kernel;
			\assert($kernel instanceof KernelInterface);
			$response = $kernel->handle(Request::create($path, 'GET', $query, [], [], $server));

			$body = json_decode((string)$response->getContent(), true);

			return ['status' => $response->getStatusCode(), 'body' => is_array($body) ? $body : [], 'headers' => $response->headers->all()];
		}

		/**
		 * Crée et enregistre un profil sous un auteur donné ; renvoie le profil.
		 */
		protected function createProfile(string $name = 'Régie A', string $author = '0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e'): Profile {
			return $this->writeAs(['X-Test-Author' => $author], function (EntityManagerInterface $em) use ($name): Profile {
				$profile = new Profile($name);
				$em->persist($profile);
				$em->flush();

				return $profile;
			});
		}

		/**
		 * Fixe la date d'une ligne d'audit (les écritures de test sont toutes « maintenant »).
		 */
		protected function setAuditDate(string $table, int $number, string $date): void {
			$this->em()->getConnection()->executeStatement(sprintf('UPDATE %s SET created_at = ? WHERE id = ?', $table), [$date, $number]);
		}

		/**
		 * Lit la colonne brute `diffs` d'une ligne d'audit : prouve que le masquage se fait à la lecture, pas à l'écriture.
		 */
		protected function rawDiffs(string $table, int $number): string {
			return (string)$this->em()->getConnection()->fetchOne(sprintf('SELECT diffs FROM %s WHERE id = ?', $table), [$number]);
		}
	}
