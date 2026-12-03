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
	 * Description: Noyau de test (Framework, Security, Doctrine SQLite, auditor-bundle, API Platform, bundle testé) avec plusieurs
	 *              variantes de configuration.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Fixtures;

	use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
	use DH\AuditorBundle\DHAuditorBundle;
	use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
	use SocioLink\AuditBundle\SocioLinkAuditBundle;
	use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
	use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
	use Symfony\Bundle\SecurityBundle\SecurityBundle;
	use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
	use Symfony\Component\HttpKernel\Kernel as BaseKernel;
	use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

	/**
	 * Noyau de test : FrameworkBundle, SecurityBundle (HTTP Basic, trois utilisateurs), Doctrine ORM sur SQLite en mémoire,
	 * auditor-bundle, API Platform et le bundle testé. L'environnement choisit la variante :
	 *   - « test »          : fournisseur d'auteur de l'application (TestActorProvider), exclusion de Journal ;
	 *   - « default_actor » : aucun fournisseur d'application, donc celui par défaut ;
	 *   - « prefixed »      : préfixe de route, sécurité et taille de page personnalisés ;
	 *   - « state_chain »   : API Platform sans use_symfony_listeners (chaîne de providers native, sécurité comprise) ;
	 *   - « app_resources » : projet avec sa propre ressource dans src/ApiResource, sans api_platform.mapping.paths.
	 */
	final class TestKernel extends BaseKernel {
		use MicroKernelTrait;

		/** Mot de passe de tous les utilisateurs de test */
		public const string PASSWORD = 'secret';

		public function registerBundles(): iterable {
			yield new FrameworkBundle();
			yield new SecurityBundle();
			yield new DoctrineBundle();
			yield new DHAuditorBundle();
			yield new ApiPlatformBundle();
			yield new SocioLinkAuditBundle();
		}

		/**
		 * Racine du projet ; variante « app_resources » : une application de test qui range une ressource dans son
		 * src/ApiResource (chemin par défaut d'API Platform).
		 */
		public function getProjectDir(): string {
			return $this->environment === 'app_resources' ? __DIR__ . '/App' : dirname(__DIR__, 2);
		}

		public function getCacheDir(): string {
			return sys_get_temp_dir() . '/sociolink_audit_bundle/' . $this->environment . '/cache';
		}

		public function getLogDir(): string {
			return sys_get_temp_dir() . '/sociolink_audit_bundle/' . $this->environment . '/log';
		}

		protected function configureContainer(ContainerConfigurator $container): void {
			$hash = password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]);

			$container->extension('framework', [
				'secret' => 'test',
				'test' => true,
				'http_method_override' => false,
				'handle_all_throwables' => true,
				'php_errors' => ['log' => true],
				'router' => ['utf8' => true],
			]);

			$container->extension('security', [
				'password_hashers' => ['Symfony\Component\Security\Core\User\InMemoryUser' => ['algorithm' => 'auto', 'cost' => 4]],
				'providers' => ['users' => ['memory' => ['users' => [
					'admin' => ['password' => $hash, 'roles' => ['ROLE_SOCIOLINK_ADMIN']],
					'reader' => ['password' => $hash, 'roles' => ['ROLE_AUDIT_READ']],
					'nobody' => ['password' => $hash, 'roles' => ['ROLE_USER']],
				]]]],
				'firewalls' => ['main' => ['stateless' => true, 'provider' => 'users', 'http_basic' => ['realm' => 'test']]],
			]);

			$container->extension('doctrine', [
				/* SQLite en mémoire par défaut ; AUDIT_TEST_DATABASE_URL rejoue la suite sur une vraie base (PostgreSQL des APIs) */
				'dbal' => is_string($url = getenv('AUDIT_TEST_DATABASE_URL')) && $url !== '' ? ['url' => $url] : ['driver' => 'pdo_sqlite', 'memory' => true],
				'orm' => ['mappings' => ['Fixtures' => [
					'type' => 'attribute',
					'is_bundle' => false,
					'dir' => __DIR__ . '/Entity',
					'prefix' => 'SocioLink\AuditBundle\Tests\Fixtures\Entity',
				]]],
			]);

			$container->extension('dh_auditor', [
				'providers' => ['doctrine' => ['viewer' => false]],
			]);

			$container->extension('api_platform', [
				'title' => 'Audit test',
				'version' => '1.0.0',
				'formats' => ['jsonld' => ['application/ld+json'], 'json' => ['application/json']],
				'error_formats' => ['jsonproblem' => ['application/problem+json']],
				'use_symfony_listeners' => $this->environment !== 'state_chain',
				'defaults' => [
					'stateless' => true,
					'pagination_items_per_page' => 15,
					'extra_properties' => ['rfc_7807_compliant_errors' => true],
				],
				'graphql' => ['enabled' => false],
			]);

			$bundle = ['excluded_entities' => ['Journal'], 'ignored_fields' => ['entities' => ['Document' => ['internalNote']]]];

			if ($this->environment === 'prefixed') {
				$bundle = [
					'excluded_entities' => ['Journal'],
					'route_prefix' => '/internal',
					'security' => "is_granted('ROLE_USER')",
					'max_items_per_page' => 2,
					'system_actor' => 'e5d46200-3cca-44ca-9e47-104564e0d075',
				];
			}

			$container->extension('sociolink_audit', $bundle);

			if ($this->environment !== 'default_actor') {
				$container->services()->set(TestActorProvider::class)->autowire()->autoconfigure();
			}
		}

		protected function configureRoutes(RoutingConfigurator $routes): void {
			$routes->import('.', 'api_platform')->prefix('/api');
		}
	}
