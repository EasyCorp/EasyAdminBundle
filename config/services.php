<?php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EasyCorp\Bundle\EasyAdminBundle\Ai\GuidelinesFileWriter;
use EasyCorp\Bundle\EasyAdminBundle\Ai\SkillInstaller;
use EasyCorp\Bundle\EasyAdminBundle\ArgumentResolver\AdminContextResolver;
use EasyCorp\Bundle\EasyAdminBundle\ArgumentResolver\BatchActionDtoResolver;
use EasyCorp\Bundle\EasyAdminBundle\Asset\AssetPackage;
use EasyCorp\Bundle\EasyAdminBundle\Command\InstallAiSkillCommand;
use EasyCorp\Bundle\EasyAdminBundle\Command\MakeAdminDashboardCommand;
use EasyCorp\Bundle\EasyAdminBundle\Command\MakeCrudControllerCommand;
use EasyCorp\Bundle\EasyAdminBundle\Command\UpdateAiSkillCommand;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Menu\MenuItemMatcherInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityPaginatorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityRepositoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityUpdaterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\NestedAssociationResolverInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Registry\AdminControllerRegistryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Security\CrudPermissionCheckerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Translation\EntityTranslationIdGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\DataCollector\EasyAdminDataCollector;
use EasyCorp\Bundle\EasyAdminBundle\DependencyInjection\EasyAdminExtension;
use EasyCorp\Bundle\EasyAdminBundle\EasyAdminBundle;
use EasyCorp\Bundle\EasyAdminBundle\EventListener\AdminRouterSubscriber;
use EasyCorp\Bundle\EasyAdminBundle\EventListener\CrudResponseListener;
use EasyCorp\Bundle\EasyAdminBundle\EventListener\ExceptionListener;
use EasyCorp\Bundle\EasyAdminBundle\EventListener\TranslatableComponentAttributesListener;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ActionFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\AdminContextFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ControllerFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\EntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FieldFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FilterFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FormFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FormLayoutFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\MenuFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\PaginatorFactory;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\ArrayConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\AssociationConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\AvatarConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\BooleanConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\ChoiceConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\CollectionConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\ColorConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\CommonPostConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\CommonPreConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\CountryConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\CurrencyConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\DateTimeConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\EmailConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\EmptyDataConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\FileConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\FormConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\IdConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\ImageConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\IntegerConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\LanguageConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\LocaleConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\MoneyConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\NumberConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\PasswordConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\PercentConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\SlugConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\TelephoneConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\TextConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\TimezoneConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\UrlConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\ChoiceConfigurator as ChoiceFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\CommonConfigurator as CommonFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\ComparisonConfigurator as ComparisonFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\CountryConfigurator as CountryFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\CurrencyConfigurator as CurrencyFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\DateTimeConfigurator as DateTimeFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\EntityConfigurator as EntityFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\LanguageConfigurator as LanguageFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\LocaleConfigurator as LocaleFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\NullConfigurator as NullFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\NumericConfigurator as NumericFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\TextConfigurator as TextFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Filter\Configurator\TimezoneConfigurator as TimezoneFilterConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Form\DataAccessor\NestedPropertyPathAccessors;
use EasyCorp\Bundle\EasyAdminBundle\Form\Extension\CollectionTypeExtension;
use EasyCorp\Bundle\EasyAdminBundle\Form\Extension\EaCrudFormTypeExtension;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\CrudAutocompleteType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\CrudFormType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\EaMoneyType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FileUploadType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FiltersFormType;
use EasyCorp\Bundle\EasyAdminBundle\Intl\IntlFormatter;
use EasyCorp\Bundle\EasyAdminBundle\Maker\ClassMaker;
use EasyCorp\Bundle\EasyAdminBundle\Menu\MenuItemMatcher;
use EasyCorp\Bundle\EasyAdminBundle\Orm\EntityPaginator;
use EasyCorp\Bundle\EasyAdminBundle\Orm\EntityRepository;
use EasyCorp\Bundle\EasyAdminBundle\Orm\EntityUpdater;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Provider\ComponentDefaultsProvider;
use EasyCorp\Bundle\EasyAdminBundle\Provider\FieldProvider;
use EasyCorp\Bundle\EasyAdminBundle\Registry\AdminControllerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Registry\CrudFormControllerFinder;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminRouteGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminRouteLoader;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Security\AuthorizationChecker;
use EasyCorp\Bundle\EasyAdminBundle\Security\AutocompleteContextSigner;
use EasyCorp\Bundle\EasyAdminBundle\Security\CrudPermissionChecker;
use EasyCorp\Bundle\EasyAdminBundle\Security\SecurityVoter;
use EasyCorp\Bundle\EasyAdminBundle\Translation\EntityTranslationIdGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Alert;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Avatar;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Badge;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Button;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Flag;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Icon;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Pagination;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Slider;
use EasyCorp\Bundle\EasyAdminBundle\Twig\EasyAdminTwigExtension;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpKernel\Controller\ControllerResolverInterface;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Http\AccessMapInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\UX\TwigComponent\Event\PreMountEvent;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()->private()
        ->instanceof(FieldConfiguratorInterface::class)->tag(EasyAdminExtension::TAG_FIELD_CONFIGURATOR)
        ->instanceof(FilterConfiguratorInterface::class)->tag(EasyAdminExtension::TAG_FILTER_CONFIGURATOR);

    $services
        ->set(MakeAdminDashboardCommand::class)->public()
            ->arg(0, service(ClassMaker::class))
            ->arg(1, param('kernel.project_dir'))
            ->arg(2, null)
            ->arg(3, tagged_iterator(EasyAdminExtension::TAG_DASHBOARD_CONTROLLER))
            ->arg(4, service('router'))
            ->tag('console.command')

        ->set(MakeCrudControllerCommand::class)->public()
            ->arg(0, param('kernel.project_dir'))
            ->arg(1, service(ClassMaker::class))
            ->arg(2, service('doctrine'))
            ->tag('console.command')

        ->set(InstallAiSkillCommand::class)->public()
            ->arg(0, service(SkillInstaller::class))
            ->arg(1, service(GuidelinesFileWriter::class))
            ->tag('console.command')

        ->set(UpdateAiSkillCommand::class)->public()
            ->arg(0, service(SkillInstaller::class))
            ->arg(1, service(GuidelinesFileWriter::class))
            ->tag('console.command')

        ->set(SkillInstaller::class)
            ->arg(0, param('kernel.project_dir'))
            ->arg(1, \dirname(__DIR__).'/skills')
            ->arg(2, \dirname(__DIR__).'/src/Resources/ai/guidelines.md')
            ->arg(3, EasyAdminBundle::VERSION)

        ->set(GuidelinesFileWriter::class)

        ->set(ClassMaker::class)
            ->arg(0, service(KernelInterface::class))
            ->arg(1, param('kernel.project_dir'))

        ->set(EasyAdminDataCollector::class)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, service('router'))
            ->tag('data_collector', ['id' => 'easyadmin', 'template' => '@EasyAdmin/inspector/data_collector.html.twig'])

        ->set(ExceptionListener::class)
            ->arg(0, '%kernel.debug%')
            ->arg(1, service(AdminContextProvider::class))
            ->arg(2, service('twig'))
            ->arg(3, service('logger')->nullOnInvalid())
            ->tag('kernel.event_listener', ['event' => 'kernel.exception', 'priority' => -64])

        ->set(EasyAdminTwigExtension::class)
            // I don't know if we truly need the locator to get a new instance of the
            // service whenever we generate a new URL, Maybe it's enough with the route parameter
            // initialization done after generating each URL
            ->arg(0, service('service_locator_'.AdminUrlGenerator::class))
            ->arg(1, service(AdminContextProvider::class))
            ->arg(2, service('translator'))
            ->tag('twig.extension')

        ->set(EaCrudFormTypeExtension::class)
            ->arg(0, service(AdminContextProvider::class))
            ->tag('form.type_extension')

        ->set(CollectionTypeExtension::class)
            ->tag('form.type_extension')

        ->set(AuthorizationChecker::class)
            ->arg(0, new Reference('security.authorization_checker', ContainerInterface::NULL_ON_INVALID_REFERENCE))

        ->set(IntlFormatter::class)

        ->set(AdminContextProvider::class)
            ->arg(0, service('request_stack'))

        ->alias(AdminContextProviderInterface::class, AdminContextProvider::class)

        ->set(AdminContextResolver::class)
            ->arg(0, service(AdminContextProvider::class))
            ->tag('controller.argument_value_resolver')

        ->set(BatchActionDtoResolver::class)
            ->arg(0, service(AdminContextProvider::class))
            ->tag('controller.argument_value_resolver')

        ->set(AdminRouterSubscriber::class)
            ->arg(0, service_locator([
                AdminContextFactory::class => service(AdminContextFactory::class),
                ControllerFactory::class => service(ControllerFactory::class),
                ControllerResolverInterface::class => service('controller_resolver'),
                UrlGeneratorInterface::class => service('router'),
                RequestMatcherInterface::class => service('router'),
                CacheItemPoolInterface::class => service('cache.easyadmin'),
                AdminRouteGeneratorInterface::class => service(AdminRouteGenerator::class),
                AccessMapInterface::class => service('security.access_map')->ignoreOnInvalid(),
                AuthorizationCheckerInterface::class => service('security.authorization_checker')->ignoreOnInvalid(),
                AccessDecisionManagerInterface::class => service('security.access.decision_manager')->ignoreOnInvalid(),
                TokenStorageInterface::class => service('security.token_storage')->ignoreOnInvalid(),
            ]))
            ->tag('kernel.event_subscriber')

        ->set(ControllerFactory::class)
            ->arg(0, service('controller_resolver'))

        ->set(CrudResponseListener::class)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, service('twig'))
            ->tag('kernel.event_listener', ['event' => ViewEvent::class])

        ->set(AdminContextFactory::class)
            ->arg(0, new Reference('security.token_storage', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->arg(1, new Reference(MenuFactory::class))
            ->arg(2, new Reference(AdminControllerRegistry::class))
            ->arg(3, new Reference(EntityFactory::class))
            ->arg(4, service(AdminRouteGenerator::class))
            ->arg(5, service(ActionFactory::class))
            ->arg(6, service(EntityTranslationIdGeneratorInterface::class))
            ->arg(7, service('translator'))

        ->set(AdminUrlGenerator::class)
            // I don't know if we truly need the share() method to get a new instance of the
            // service whenever we generate a new URL. Maybe it's enough with the route parameter
            // initialization done after generating each URL
            ->share(false)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, service('router'))
            ->arg(2, service(AdminControllerRegistry::class))
            ->arg(3, service(AdminRouteGenerator::class))
            ->arg(4, service('cache.easyadmin'))
            ->arg(5, service('request_stack'))

        ->alias(AdminUrlGeneratorInterface::class, AdminUrlGenerator::class)

        ->set('service_locator_'.AdminUrlGenerator::class, ServiceLocator::class)
            ->args([[
                AdminUrlGeneratorInterface::class => service(AdminUrlGenerator::class),
                AdminUrlGenerator::class => service(AdminUrlGenerator::class),
            ]])
            ->tag('container.service_locator')

        ->set('cache.easyadmin')
            ->parent('cache.system')
            ->tag('cache.pool')

        ->set(AdminControllerRegistry::class)
            ->arg(0, service('cache.easyadmin'))
            ->arg(1, service(AdminContextProvider::class))

        ->set(CrudFormControllerFinder::class)
            ->arg(0, service('cache.easyadmin'))

        ->set(AdminRouteGenerator::class)
            ->arg(0, tagged_iterator(EasyAdminExtension::TAG_DASHBOARD_CONTROLLER))
            ->arg(1, tagged_iterator(EasyAdminExtension::TAG_CRUD_CONTROLLER))
            ->arg(2, service('cache.easyadmin'))
            ->arg(3, tagged_iterator(EasyAdminExtension::TAG_ADMIN_ROUTE_CONTROLLER))

        ->set(AdminRouteLoader::class)
            ->arg(0, service(AdminRouteGenerator::class))
            ->tag('routing.loader', ['type' => AdminRouteLoader::ROUTE_LOADER_TYPE])

        ->set(MenuFactory::class)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, service(AuthorizationChecker::class))
            ->arg(2, service('security.logout_url_generator'))
            ->arg(3, service(AdminUrlGenerator::class))
            ->arg(4, service(MenuItemMatcherInterface::class))
            ->arg(5, service(EntityTranslationIdGeneratorInterface::class))

        ->set(MenuItemMatcher::class)
            ->arg(0, service(AdminUrlGenerator::class))

        ->alias(MenuItemMatcherInterface::class, MenuItemMatcher::class)

        ->alias(AdminControllerRegistryInterface::class, AdminControllerRegistry::class)

        ->set(EntityRepository::class)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, service('doctrine'))
            ->arg(2, service(EntityFactory::class))
            ->arg(3, service(FormFactory::class))
            ->arg(4, service('event_dispatcher'))
            ->arg(5, service(AuthorizationChecker::class))
            ->arg(6, service(ControllerFactory::class))

        ->set(EntityFactory::class)
            ->arg(0, service(AuthorizationChecker::class))
            ->arg(1, service('doctrine'))
            ->arg(2, service('event_dispatcher'))

        ->set(EntityPaginator::class)
            ->arg(0, service(AdminUrlGenerator::class))
            ->arg(1, service(EntityFactory::class))
            ->arg(2, service('request_stack'))
            ->arg(3, service('twig'))

        ->alias(EntityPaginatorInterface::class, EntityPaginator::class)

        ->alias(EntityRepositoryInterface::class, EntityRepository::class)

        ->alias(NestedAssociationResolverInterface::class, EntityRepository::class)

        ->set(EntityUpdater::class)
            ->arg(0, service('property_accessor'))
            ->arg(1, service('validator'))

        ->alias(EntityUpdaterInterface::class, EntityUpdater::class)

        ->set(PaginatorFactory::class)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, service(EntityPaginatorInterface::class))

        ->set(FormFactory::class)
            ->arg(0, service('form.factory'))
            ->arg(1, service(AdminUrlGenerator::class))

        ->set(FormLayoutFactory::class)
            ->arg(0, service('translator'))

        ->set(FieldFactory::class)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, service(AuthorizationChecker::class))
            ->arg(2, tagged_iterator(EasyAdminBundle::TAG_FIELD_CONFIGURATOR))
            ->arg(3, service(FormLayoutFactory::class))

        ->set(FieldProvider::class)
            ->arg(0, service(AdminContextProvider::class))

        ->set(FilterFactory::class)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, tagged_iterator(EasyAdminBundle::TAG_FILTER_CONFIGURATOR))
            ->arg(2, service(EntityRepository::class))

        ->set(FiltersFormType::class)
            ->tag('form.type', ['alias' => 'ea_filters'])

        ->set(FileUploadType::class)
            ->arg(0, param('kernel.project_dir'))
            ->arg(1, service('filesystem'))
            ->tag('form.type')

        ->set(EaMoneyType::class)
            ->tag('form.type')

        ->set(ChoiceFilterConfigurator::class)

        ->set(CommonFilterConfigurator::class)
            ->arg(0, service(EntityTranslationIdGeneratorInterface::class))
            ->tag(EasyAdminBundle::TAG_FILTER_CONFIGURATOR, ['priority' => 9999])

        ->set(ComparisonFilterConfigurator::class)
            ->arg(0, service(EntityRepository::class))

        ->set(CountryFilterConfigurator::class)

        ->set(CurrencyFilterConfigurator::class)

        ->set(DateTimeFilterConfigurator::class)
            ->arg(0, service(EntityRepository::class))

        ->set(EntityFilterConfigurator::class)
            ->arg(0, new Reference(AdminUrlGenerator::class))
            ->arg(1, service(EntityRepository::class))

        ->set(LanguageFilterConfigurator::class)

        ->set(LocaleFilterConfigurator::class)

        ->set(NullFilterConfigurator::class)

        ->set(NumericFilterConfigurator::class)
            ->arg(0, service(EntityRepository::class))

        ->set(TextFilterConfigurator::class)
            ->arg(0, service(EntityRepository::class))

        ->set(TimezoneFilterConfigurator::class)

        ->set(ActionFactory::class)
            ->arg(0, new Reference(AdminContextProvider::class))
            ->arg(1, new Reference(AuthorizationChecker::class))
            ->arg(2, new Reference(AdminUrlGenerator::class))
            ->arg(3, new Reference('security.csrf.token_manager', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->arg(4, tagged_iterator(EasyAdminExtension::TAG_ACTIONS_EXTENSION))

        ->set(SecurityVoter::class)
            ->arg(0, service(AuthorizationChecker::class))
            ->arg(1, service(AdminContextProvider::class))
            ->tag('security.voter')

        ->set(CrudPermissionChecker::class)
            ->arg(0, service(ControllerFactory::class))
            ->arg(1, service(AdminContextFactory::class))
            ->arg(2, service(AuthorizationChecker::class))
            ->tag('kernel.reset', ['method' => 'reset'])
        ->alias(CrudPermissionCheckerInterface::class, CrudPermissionChecker::class)

        ->set(AutocompleteContextSigner::class)
            ->arg(0, service('parameter_bag'))

        ->set(CrudFormType::class)
            ->arg(0, service('form.type_guesser.doctrine'))
            ->tag('form.type', ['alias' => 'ea_crud'])

        ->set(CrudAutocompleteType::class)
            ->arg(0, service('twig'))
            ->tag('form.type', ['alias' => 'ea_autocomplete'])

        ->set(ArrayConfigurator::class)

        ->set(NestedPropertyPathAccessors::class)
            ->arg(0, service('property_accessor'))

        ->set(AssociationConfigurator::class)
            ->arg(0, new Reference(EntityFactory::class))
            ->arg(1, new Reference(AdminUrlGenerator::class))
            ->arg(2, service('request_stack'))
            ->arg(3, service(ControllerFactory::class))
            ->arg(4, new Reference(FieldFactory::class))
            ->arg(5, service(CrudPermissionCheckerInterface::class))
            ->arg(6, service(EntityRepository::class))
            ->arg(7, service(CrudPermissionChecker::class))
            ->arg(8, service(CrudFormControllerFinder::class))
            ->arg(9, service(AutocompleteContextSigner::class))
            ->arg(10, service(NestedPropertyPathAccessors::class))

        ->set(AvatarConfigurator::class)

        ->set(BooleanConfigurator::class)
            ->arg(0, service(AdminUrlGenerator::class))
            ->arg(1, new Reference(AuthorizationChecker::class))
            ->arg(2, new Reference('security.csrf.token_manager', ContainerInterface::NULL_ON_INVALID_REFERENCE))

        ->set(CommonPostConfigurator::class)
            ->arg(0, service(AdminContextProvider::class))
            ->arg(1, '%kernel.charset%')
            ->tag(EasyAdminExtension::TAG_FIELD_CONFIGURATOR, ['priority' => -9999])

        ->set(CommonPreConfigurator::class)
            ->arg(0, new Reference('property_accessor'))
            ->arg(1, service(EntityFactory::class))
            ->arg(2, service(EntityTranslationIdGeneratorInterface::class))
            ->arg(3, service(EntityRepository::class))
            ->tag(EasyAdminExtension::TAG_FIELD_CONFIGURATOR, ['priority' => 9999])

        ->set(CountryConfigurator::class)
            ->arg(0, service('twig'))

        ->set(CurrencyConfigurator::class)

        ->set(DateTimeConfigurator::class)
            ->arg(0, service(IntlFormatter::class))

        ->set(EmailConfigurator::class)

        ->set(EmptyDataConfigurator::class)

        ->set(FormConfigurator::class)

        ->set(IdConfigurator::class)

        ->set(FileConfigurator::class)
            ->arg(0, param('kernel.project_dir'))
            ->arg(1, tagged_locator('flysystem.storage', 'storage'))

        ->set(ImageConfigurator::class)
            ->arg(0, param('kernel.project_dir'))
            ->arg(1, tagged_locator('flysystem.storage', 'storage'))

        ->set(IntegerConfigurator::class)

        ->set(LanguageConfigurator::class)

        ->set(LocaleConfigurator::class)

        ->set(MoneyConfigurator::class)
            ->arg(0, service(IntlFormatter::class))
            ->arg(1, service('property_accessor'))

        ->set(NumberConfigurator::class)
        ->set(PasswordConfigurator::class)
            ->arg(0, service(IntlFormatter::class))

        ->set(PercentConfigurator::class)
            ->arg(0, service(IntlFormatter::class))

        ->set(ChoiceConfigurator::class)

        ->set(ColorConfigurator::class)

        ->set(CollectionConfigurator::class)
            ->arg(0, service('request_stack'))
            ->arg(1, service(EntityFactory::class))
            ->arg(2, service(ControllerFactory::class))
            ->arg(3, new Reference(FieldFactory::class))
            ->arg(4, service(AdminContextProvider::class))
            ->arg(5, service(EntityRepository::class))
            ->arg(6, service(CrudPermissionChecker::class))
            ->arg(7, service(CrudFormControllerFinder::class))
            ->arg(8, service(NestedPropertyPathAccessors::class))

        ->set(SlugConfigurator::class)

        ->set(TelephoneConfigurator::class)

        ->set(TextConfigurator::class)

        ->set(TimezoneConfigurator::class)

        ->set(UrlConfigurator::class)
            ->arg(0, service('form.registry'))

        ->set(EntityTranslationIdGenerator::class)

        ->alias(EntityTranslationIdGeneratorInterface::class, EntityTranslationIdGenerator::class)

        ->set(AssetPackage::class)
            ->arg(0, service('request_stack'))
            ->tag('assets.package', ['package' => AssetPackage::PACKAGE_NAME])

        ->set(Icon::class)
            ->arg(0, service(AdminContextProvider::class))
            ->tag('twig.component')

        ->set(Flag::class)
            ->tag('twig.component')

        ->set(Alert::class)
            ->tag('twig.component')

        ->set(Avatar::class)
            ->arg(0, service('translator'))
            ->tag('twig.component')

        ->set(ComponentDefaultsProvider::class)
            ->arg(0, service(AdminContextProvider::class))

        ->set(Badge::class)
            ->arg(0, service(ComponentDefaultsProvider::class))
            ->tag('twig.component')

        ->set(Pagination::class)
            ->arg(0, service(AdminContextProvider::class))
            ->tag('twig.component')

        ->set(Slider::class)
            ->tag('twig.component')

        ->set(Button::class)
            ->arg(0, service('translator'))
            ->tag('twig.component')
    ;

    if (is_subclass_of(TranslatableMessage::class, \Stringable::class)) {
        $services->set(TranslatableComponentAttributesListener::class)
            ->arg(0, service('translator'))
            ->tag('kernel.event_listener', ['event' => PreMountEvent::class]);
    }
};
