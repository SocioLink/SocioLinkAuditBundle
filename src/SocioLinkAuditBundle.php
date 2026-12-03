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
	 * Creation Date: 03/12/2026 18:04
	 *
	 * Description: Point d'entrée du bundle sociolink/audit-bundle : arbre de configuration sociolink_audit, branchement de
	 *              dh_auditor (auteur, pare-feu, données complémentaires), enregistrement
	 *              des services.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle;

	use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
	use ApiPlatform\State\Pagination\Pagination;
	use DH\Auditor\Provider\Doctrine\DoctrineProvider;
	use SocioLink\AuditBundle\Actor\ActorResolver;
	use SocioLink\AuditBundle\Actor\AuditActorProviderInterface;
	use SocioLink\AuditBundle\Actor\AuditExtraDataProvider;
	use SocioLink\AuditBundle\Actor\AuditSecurityProvider;
	use SocioLink\AuditBundle\Actor\AuditUserProvider;
	use SocioLink\AuditBundle\Actor\DefaultAuditActorProvider;
	use SocioLink\AuditBundle\Catalogue\AuditCatalogue;
	use SocioLink\AuditBundle\Command\AuditCatalogueCommand;
	use SocioLink\AuditBundle\DependencyInjection\Compiler\AuditWiringPass;
	use SocioLink\AuditBundle\Metadata\AuditResourceMetadataFactory;
	use SocioLink\AuditBundle\Query\AuditCriteriaFactory;
	use SocioLink\AuditBundle\Reader\AuditReader;
	use SocioLink\AuditBundle\Sanitizer\DiffNormalizer;
	use SocioLink\AuditBundle\Sanitizer\SensitiveFieldFilter;
	use SocioLink\AuditBundle\State\AuditEntryFactory;
	use SocioLink\AuditBundle\State\AuditEntryProvider;
	use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
	use Symfony\Component\DependencyInjection\Compiler\PassConfig;
	use Symfony\Component\DependencyInjection\ContainerBuilder;
	use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
	use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

	use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

	/**
	 * Bundle `sociolink/audit-bundle` : expose en lecture seule, par API Platform, l'historique que damienharper/auditor
	 * enregistre. Il apporte la ressource AuditEntry, le catalogue calculé des entités auditées, l'enregistrement explicite de
	 * l'auteur (interface AuditActorProviderInterface) et le masquage des champs sensibles.
	 *
	 * Configuration (`config/packages/sociolink_audit.yaml`), toutes les clés sont facultatives :
	 *
	 *     sociolink_audit:
	 *         security: "is_granted('ROLE_SOCIOLINK_ADMIN') or is_granted('ROLE_AUDIT_READ')"
	 *         route_prefix: ''            # '' => /api/audits (préfixe d'API Platform)
	 *         excluded_entities: []       # noms courts ou classes complètes
	 *         ignored_fields:
	 *             global: [...]           # liste par défaut : password, token, secret, apikey…
	 *             entities: { Profile: [ssn] }
	 *         system_actor: system        # auteur en ligne de commande
	 *         max_items_per_page: 150
	 *         actor_provider: null        # service AuditActorProviderInterface (sinon autoconfiguré)
	 */
	final class SocioLinkAuditBundle extends AbstractBundle {
		/** Alias de l'extension : racine de configuration. */
		protected string $extensionAlias = 'sociolink_audit';

		/** Expression de sécurité par défaut */
		public const string DEFAULT_SECURITY = "is_granted('ROLE_SOCIOLINK_ADMIN') or is_granted('ROLE_AUDIT_READ')";

		/**
		 * Déclare l'arbre de configuration `sociolink_audit`.
		 */
		public function configure(DefinitionConfigurator $definition): void {
			$definition->rootNode()
				->children()
					->scalarNode('security')
						->defaultValue(self::DEFAULT_SECURITY)->cannotBeEmpty()
						->info('Expression de sécurité API Platform exigée pour lire les audits (403 sinon).')
					->end()
					->scalarNode('route_prefix')
						->defaultValue('')
						->info('Préfixe des routes, ajouté après celui d\'API Platform ; vide = /api/audits.')
						->validate()
							->ifTrue(static fn(mixed $value): bool => !is_string($value) || ($value !== '' && preg_match('#^/?[A-Za-z0-9._~/-]+$#', $value) !== 1))
							->thenInvalid('route_prefix : un chemin comme « /internal » est attendu.')
						->end()
					->end()
					->arrayNode('excluded_entities')
						->info('Entités dont l\'historique n\'est pas exposé : nom court (Profile) ou classe complète.')
						->scalarPrototype()->cannotBeEmpty()->end()
						->defaultValue([])
					->end()
					->arrayNode('ignored_fields')
						->addDefaultsIfNotSet()
						->info('Champs jamais exposés dans les différences (masqués à la lecture).')
						->children()
							->arrayNode('global')
								->info('Champs masqués pour toutes les entités, par nom exact ou fin de nom, sans tenir compte de la casse ni des séparateurs. Les renseigner REMPLACE la liste par défaut.')
								->scalarPrototype()->cannotBeEmpty()->end()
								->defaultValue(SensitiveFieldFilter::DEFAULT_GLOBAL)
							->end()
							->arrayNode('entities')
								->info('Champs masqués en plus pour une entité : nom court => liste de champs.')
								->useAttributeAsKey('entity')
								->arrayPrototype()->scalarPrototype()->cannotBeEmpty()->end()->end()
								->defaultValue([])
							->end()
						->end()
					->end()
					->scalarNode('system_actor')
						->defaultValue('system')->cannotBeEmpty()
						->info('Identifiant de l\'auteur enregistré hors requête HTTP (commande, tâche planifiée).')
					->end()
					->integerNode('max_items_per_page')
						->defaultValue(150)->min(1)
						->info('Taille maximale d\'une page (itemsPerPage).')
					->end()
					->scalarNode('actor_provider')
						->defaultNull()
						->info('Identifiant du service qui implémente AuditActorProviderInterface ; sans valeur, l\'unique implémentation de l\'application, sinon celle par défaut.')
					->end()
				->end();
		}

		/**
		 * Branche auditor-bundle (fournisseurs d'auteur, de pare-feu et de données complémentaires), sans que l'application
		 * ait à toucher à `dh_auditor`. La configuration de l'application garde la priorité : elle peut remplacer ces valeurs.
		 *
		 * Rien n'est ajouté à `api_platform.mapping.paths` : API Platform découvre seul le dossier src/ApiResource de chaque
		 * bundle, et une liste non vide lui fait abandonner les chemins par défaut de l'application (défaut de la 1.0.0 :
		 * toutes ses ressources disparaissaient).
		 */
		public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void {
			if ($builder->hasExtension('dh_auditor')) {
				$container->extension('dh_auditor', [
					'user_provider' => AuditUserProvider::class,
					'security_provider' => AuditSecurityProvider::class,
					'extra_data_provider' => AuditExtraDataProvider::class,
				]);
			}
		}

		/**
		 * Enregistre les services du bundle avec les valeurs de configuration.
		 *
		 * @param array{
		 *     security: string, route_prefix: string, excluded_entities: list<string>,
		 *     ignored_fields: array{global: list<string>, entities: array<string, list<string>>},
		 *     system_actor: string, max_items_per_page: int, actor_provider: string|null
		 * } $config
		 */
		public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void {
			$builder->setParameter('sociolink_audit.actor_provider_id', $config['actor_provider']);
			$builder->registerForAutoconfiguration(AuditActorProviderInterface::class)->addTag(AuditWiringPass::TAG);

			$prefix = trim($config['route_prefix'], '/');

			$services = $container->services()->defaults()->autowire()->autoconfigure();

			$services->set(DefaultAuditActorProvider::class);
			$services->set(ActorResolver::class)->args([service(AuditWiringPass::PROVIDER_ALIAS), service('request_stack'), $config['system_actor']]);
			$services->set(AuditUserProvider::class);
			$services->set(AuditSecurityProvider::class)->args([service(ActorResolver::class), service('request_stack'), service('security.firewall.map')]);
			$services->set(AuditExtraDataProvider::class);

			$services->set(AuditCatalogue::class)->args([service(DoctrineProvider::class), $config['excluded_entities']]);
			$services->set(SensitiveFieldFilter::class)->args([$config['ignored_fields']['global'], $config['ignored_fields']['entities']]);
			$services->set(DiffNormalizer::class);
			$services->set(AuditCriteriaFactory::class);
			$services->set(AuditReader::class);
			$services->set(AuditEntryFactory::class);
			$services->set(AuditEntryProvider::class)->args([service(AuditReader::class), service(AuditCatalogue::class), service(AuditCriteriaFactory::class), service(AuditEntryFactory::class), service(Pagination::class)]);
			$services->set(AuditCatalogueCommand::class);

			/* Priorité 100 : après les fabriques qui calculent les routes et les URI (≥ 200), avant le cache (-10) */
			$services->set(AuditResourceMetadataFactory::class)
				->decorate('api_platform.metadata.resource.metadata_collection_factory', null, 100)
				->args([service('.inner'), $config['security'], $prefix === '' ? '' : '/' . $prefix, $config['max_items_per_page']]);
		}

		/**
		 * Enregistre la passe de compilation du bundle.
		 */
		public function build(ContainerBuilder $container): void {
			parent::build($container);

			/* Priorité 100 : avant l'enregistrement des contrôleurs, pour que le contrôleur retiré ne soit plus référencé */
			$container->addCompilerPass(new AuditWiringPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 100);
		}
	}
