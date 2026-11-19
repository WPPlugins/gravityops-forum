<?php

// Functions and constants

namespace {
if(!defined('FILTER_VALIDATE_BOOL') && defined('GOFRM_FILTER_VALIDATE_BOOL')) {
    define('FILTER_VALIDATE_BOOL', GOFRM_FILTER_VALIDATE_BOOL);
}    if(!function_exists('\\trigger_deprecation')){
        function trigger_deprecation(...$args) {
            return \gofrm_trigger_deprecation(...func_get_args());
        }
    }

}


namespace GOFRM {

    use BrianHenryIE\Strauss\Types\AutoloadAliasInterface;

    /**
     * @see AutoloadAliasInterface
     *
     * @phpstan-type ClassAliasArray array{'type':'class',isabstract:bool,classname:string,namespace?:string,extends:string,implements:array<string>}
     * @phpstan-type InterfaceAliasArray array{'type':'interface',interfacename:string,namespace?:string,extends:array<string>}
     * @phpstan-type TraitAliasArray array{'type':'trait',traitname:string,namespace?:string,use:array<string>}
     * @phpstan-type EnumAliasArray array{'type':'enum',enumname:string,namespace?:string,concrete:string}
     * @phpstan-type AutoloadAliasArray array<string,ClassAliasArray|InterfaceAliasArray|TraitAliasArray|EnumAliasArray>
     */
    class AliasAutoloader
    {
        private string $includeFilePath;

        /**
         * @var AutoloadAliasArray
         */
        private array $autoloadAliases = array (
  'Dflydev\\DotAccessData\\Data' => 
  array (
    'type' => 'class',
    'classname' => 'Data',
    'isabstract' => false,
    'namespace' => 'Dflydev\\DotAccessData',
    'extends' => 'GOFRM\\Dflydev\\DotAccessData\\Data',
    'implements' => 
    array (
      0 => 'Dflydev\\DotAccessData\\DataInterface',
      1 => 'ArrayAccess',
    ),
  ),
  'Dflydev\\DotAccessData\\Exception\\DataException' => 
  array (
    'type' => 'class',
    'classname' => 'DataException',
    'isabstract' => false,
    'namespace' => 'Dflydev\\DotAccessData\\Exception',
    'extends' => 'GOFRM\\Dflydev\\DotAccessData\\Exception\\DataException',
    'implements' => 
    array (
    ),
  ),
  'Dflydev\\DotAccessData\\Exception\\InvalidPathException' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidPathException',
    'isabstract' => false,
    'namespace' => 'Dflydev\\DotAccessData\\Exception',
    'extends' => 'GOFRM\\Dflydev\\DotAccessData\\Exception\\InvalidPathException',
    'implements' => 
    array (
    ),
  ),
  'Dflydev\\DotAccessData\\Exception\\MissingPathException' => 
  array (
    'type' => 'class',
    'classname' => 'MissingPathException',
    'isabstract' => false,
    'namespace' => 'Dflydev\\DotAccessData\\Exception',
    'extends' => 'GOFRM\\Dflydev\\DotAccessData\\Exception\\MissingPathException',
    'implements' => 
    array (
    ),
  ),
  'Dflydev\\DotAccessData\\Util' => 
  array (
    'type' => 'class',
    'classname' => 'Util',
    'isabstract' => false,
    'namespace' => 'Dflydev\\DotAccessData',
    'extends' => 'GOFRM\\Dflydev\\DotAccessData\\Util',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Abilities\\AbilityGroup' => 
  array (
    'type' => 'class',
    'classname' => 'AbilityGroup',
    'isabstract' => true,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Abilities',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Abilities\\AbilityGroup',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Abilities\\AbilityRegistrar' => 
  array (
    'type' => 'class',
    'classname' => 'AbilityRegistrar',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Abilities',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Abilities\\AbilityRegistrar',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\AdminShell' => 
  array (
    'type' => 'class',
    'classname' => 'AdminShell',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\AdminShell',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\CampaignNotice' => 
  array (
    'type' => 'class',
    'classname' => 'CampaignNotice',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\CampaignNotice',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\DefaultCapability' => 
  array (
    'type' => 'class',
    'classname' => 'DefaultCapability',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\DefaultCapability',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\DocsRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'DocsRenderer',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\DocsRenderer',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\GridRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'GridRenderer',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\GridRenderer',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\NewsletterPanel' => 
  array (
    'type' => 'class',
    'classname' => 'NewsletterPanel',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\NewsletterPanel',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\ReviewPrompter' => 
  array (
    'type' => 'class',
    'classname' => 'ReviewPrompter',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\ReviewPrompter',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\SettingsForm' => 
  array (
    'type' => 'class',
    'classname' => 'SettingsForm',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\SettingsForm',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\SuiteMenu' => 
  array (
    'type' => 'class',
    'classname' => 'SuiteMenu',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\SuiteMenu',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\SurveyPrompter' => 
  array (
    'type' => 'class',
    'classname' => 'SurveyPrompter',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\SurveyPrompter',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Admin\\TrustedLogin' => 
  array (
    'type' => 'class',
    'classname' => 'TrustedLogin',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Admin',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Admin\\TrustedLogin',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\AdminAssetHelper' => 
  array (
    'type' => 'class',
    'classname' => 'AdminAssetHelper',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\AdminAssetHelper',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\CampaignValidator' => 
  array (
    'type' => 'class',
    'classname' => 'CampaignValidator',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\CampaignValidator',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\CatalogCache' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogCache',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\CatalogCache',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\CatalogClient' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogClient',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\CatalogClient',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\CatalogRefreshResult' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogRefreshResult',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\CatalogRefreshResult',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\CatalogSignatureVerifier' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogSignatureVerifier',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\CatalogSignatureVerifier',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\CatalogTrust' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogTrust',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\CatalogTrust',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\CatalogValidator' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogValidator',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\CatalogValidator',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\ProductNormalizer' => 
  array (
    'type' => 'class',
    'classname' => 'ProductNormalizer',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\ProductNormalizer',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\ProductRegistryValidator' => 
  array (
    'type' => 'class',
    'classname' => 'ProductRegistryValidator',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\ProductRegistryValidator',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\Schema' => 
  array (
    'type' => 'class',
    'classname' => 'Schema',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\Schema',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\SuiteConfigValidator' => 
  array (
    'type' => 'class',
    'classname' => 'SuiteConfigValidator',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\SuiteConfigValidator',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Catalog\\UrlValidator' => 
  array (
    'type' => 'class',
    'classname' => 'UrlValidator',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Catalog',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Catalog\\UrlValidator',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Config' => 
  array (
    'type' => 'class',
    'classname' => 'Config',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Config',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\SuiteCatalog' => 
  array (
    'type' => 'class',
    'classname' => 'SuiteCatalog',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\SuiteCatalog',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\SuiteCore' => 
  array (
    'type' => 'class',
    'classname' => 'SuiteCore',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\SuiteCore',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Updates\\FreemiusUpdateProvider' => 
  array (
    'type' => 'class',
    'classname' => 'FreemiusUpdateProvider',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Updates',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Updates\\FreemiusUpdateProvider',
    'implements' => 
    array (
      0 => 'GravityOps\\Core\\SuiteCore\\Updates\\UpdateProviderInterface',
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Updates\\NoUpdateProvider' => 
  array (
    'type' => 'class',
    'classname' => 'NoUpdateProvider',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Updates',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Updates\\NoUpdateProvider',
    'implements' => 
    array (
      0 => 'GravityOps\\Core\\SuiteCore\\Updates\\UpdateProviderInterface',
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Updates\\UpdateProviderRegistry' => 
  array (
    'type' => 'class',
    'classname' => 'UpdateProviderRegistry',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Updates',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Updates\\UpdateProviderRegistry',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Updates\\WordPressOrgUpdateProvider' => 
  array (
    'type' => 'class',
    'classname' => 'WordPressOrgUpdateProvider',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Updates',
    'extends' => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Updates\\WordPressOrgUpdateProvider',
    'implements' => 
    array (
      0 => 'GravityOps\\Core\\SuiteCore\\Updates\\UpdateProviderInterface',
    ),
  ),
  'GravityOps\\Core\\Utils\\AssetHelper' => 
  array (
    'type' => 'class',
    'classname' => 'AssetHelper',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Utils',
    'extends' => 'GOFRM\\GravityOps\\Core\\Utils\\AssetHelper',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\SampleAbilities' => 
  array (
    'type' => 'class',
    'classname' => 'SampleAbilities',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\SampleAbilities',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\AbilityRegistrarTest' => 
  array (
    'type' => 'class',
    'classname' => 'AbilityRegistrarTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\AbilityRegistrarTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\CampaignNoticeTest' => 
  array (
    'type' => 'class',
    'classname' => 'CampaignNoticeTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\CampaignNoticeTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\CampaignValidatorTest' => 
  array (
    'type' => 'class',
    'classname' => 'CampaignValidatorTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\CampaignValidatorTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\CatalogClientTest' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogClientTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\CatalogClientTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\CatalogSignatureTest' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogSignatureTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\CatalogSignatureTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\CatalogStaticContractTest' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogStaticContractTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\CatalogStaticContractTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\CatalogValidatorTest' => 
  array (
    'type' => 'class',
    'classname' => 'CatalogValidatorTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\CatalogValidatorTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\NewsletterPanelTest' => 
  array (
    'type' => 'class',
    'classname' => 'NewsletterPanelTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\NewsletterPanelTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\UpdateProvidersTest' => 
  array (
    'type' => 'class',
    'classname' => 'UpdateProvidersTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\UpdateProvidersTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\AdminShellFeedsTest' => 
  array (
    'type' => 'class',
    'classname' => 'AdminShellFeedsTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\AdminShellFeedsTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\DocsRendererTest' => 
  array (
    'type' => 'class',
    'classname' => 'DocsRendererTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\DocsRendererTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\FeedbackPrompterTest' => 
  array (
    'type' => 'class',
    'classname' => 'FeedbackPrompterTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\FeedbackPrompterTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\PreElectionHooksTest' => 
  array (
    'type' => 'class',
    'classname' => 'PreElectionHooksTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\PreElectionHooksTest',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Tests\\Unit\\SuiteMenuUpdatesTest' => 
  array (
    'type' => 'class',
    'classname' => 'SuiteMenuUpdatesTest',
    'isabstract' => false,
    'namespace' => 'GravityOps\\Core\\Tests\\Unit',
    'extends' => 'GOFRM\\GravityOps\\Core\\Tests\\Unit\\SuiteMenuUpdatesTest',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\CommonMarkConverter' => 
  array (
    'type' => 'class',
    'classname' => 'CommonMarkConverter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark',
    'extends' => 'GOFRM\\League\\CommonMark\\CommonMarkConverter',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Delimiter\\Bracket' => 
  array (
    'type' => 'class',
    'classname' => 'Bracket',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Delimiter',
    'extends' => 'GOFRM\\League\\CommonMark\\Delimiter\\Bracket',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Delimiter\\Delimiter' => 
  array (
    'type' => 'class',
    'classname' => 'Delimiter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Delimiter',
    'extends' => 'GOFRM\\League\\CommonMark\\Delimiter\\Delimiter',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Delimiter\\DelimiterInterface',
    ),
  ),
  'League\\CommonMark\\Delimiter\\DelimiterParser' => 
  array (
    'type' => 'class',
    'classname' => 'DelimiterParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Delimiter',
    'extends' => 'GOFRM\\League\\CommonMark\\Delimiter\\DelimiterParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Delimiter\\DelimiterStack' => 
  array (
    'type' => 'class',
    'classname' => 'DelimiterStack',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Delimiter',
    'extends' => 'GOFRM\\League\\CommonMark\\Delimiter\\DelimiterStack',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorCollection' => 
  array (
    'type' => 'class',
    'classname' => 'DelimiterProcessorCollection',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Delimiter\\Processor',
    'extends' => 'GOFRM\\League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorCollection',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorCollectionInterface',
    ),
  ),
  'League\\CommonMark\\Delimiter\\Processor\\StaggeredDelimiterProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'StaggeredDelimiterProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Delimiter\\Processor',
    'extends' => 'GOFRM\\League\\CommonMark\\Delimiter\\Processor\\StaggeredDelimiterProcessor',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorInterface',
    ),
  ),
  'League\\CommonMark\\Environment\\Environment' => 
  array (
    'type' => 'class',
    'classname' => 'Environment',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Environment',
    'extends' => 'GOFRM\\League\\CommonMark\\Environment\\Environment',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Environment\\EnvironmentInterface',
      1 => 'League\\CommonMark\\Environment\\EnvironmentBuilderInterface',
      2 => 'Psr\\EventDispatcher\\ListenerProviderInterface',
    ),
  ),
  'League\\CommonMark\\Event\\AbstractEvent' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractEvent',
    'isabstract' => true,
    'namespace' => 'League\\CommonMark\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Event\\AbstractEvent',
    'implements' => 
    array (
      0 => 'Psr\\EventDispatcher\\StoppableEventInterface',
    ),
  ),
  'League\\CommonMark\\Event\\DocumentParsedEvent' => 
  array (
    'type' => 'class',
    'classname' => 'DocumentParsedEvent',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Event\\DocumentParsedEvent',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Event\\DocumentPreParsedEvent' => 
  array (
    'type' => 'class',
    'classname' => 'DocumentPreParsedEvent',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Event\\DocumentPreParsedEvent',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Event\\DocumentPreRenderEvent' => 
  array (
    'type' => 'class',
    'classname' => 'DocumentPreRenderEvent',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Event\\DocumentPreRenderEvent',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Event\\DocumentRenderedEvent' => 
  array (
    'type' => 'class',
    'classname' => 'DocumentRenderedEvent',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Event\\DocumentRenderedEvent',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Event\\ListenerData' => 
  array (
    'type' => 'class',
    'classname' => 'ListenerData',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Event\\ListenerData',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Exception\\AlreadyInitializedException' => 
  array (
    'type' => 'class',
    'classname' => 'AlreadyInitializedException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Exception',
    'extends' => 'GOFRM\\League\\CommonMark\\Exception\\AlreadyInitializedException',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Exception\\IOException' => 
  array (
    'type' => 'class',
    'classname' => 'IOException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Exception',
    'extends' => 'GOFRM\\League\\CommonMark\\Exception\\IOException',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Exception\\InvalidArgumentException' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidArgumentException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Exception',
    'extends' => 'GOFRM\\League\\CommonMark\\Exception\\InvalidArgumentException',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Exception\\LogicException' => 
  array (
    'type' => 'class',
    'classname' => 'LogicException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Exception',
    'extends' => 'GOFRM\\League\\CommonMark\\Exception\\LogicException',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Exception\\MissingDependencyException' => 
  array (
    'type' => 'class',
    'classname' => 'MissingDependencyException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Exception',
    'extends' => 'GOFRM\\League\\CommonMark\\Exception\\MissingDependencyException',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Exception\\UnexpectedEncodingException' => 
  array (
    'type' => 'class',
    'classname' => 'UnexpectedEncodingException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Exception',
    'extends' => 'GOFRM\\League\\CommonMark\\Exception\\UnexpectedEncodingException',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Extension\\Attributes\\AttributesExtension' => 
  array (
    'type' => 'class',
    'classname' => 'AttributesExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Attributes',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Attributes\\AttributesExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Attributes\\Event\\AttributesListener' => 
  array (
    'type' => 'class',
    'classname' => 'AttributesListener',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Attributes\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Attributes\\Event\\AttributesListener',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Attributes\\Node\\Attributes' => 
  array (
    'type' => 'class',
    'classname' => 'Attributes',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Attributes\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Attributes\\Node\\Attributes',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Attributes\\Node\\AttributesInline' => 
  array (
    'type' => 'class',
    'classname' => 'AttributesInline',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Attributes\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Attributes\\Node\\AttributesInline',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Attributes\\Parser\\AttributesBlockContinueParser' => 
  array (
    'type' => 'class',
    'classname' => 'AttributesBlockContinueParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Attributes\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Attributes\\Parser\\AttributesBlockContinueParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Attributes\\Parser\\AttributesBlockStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'AttributesBlockStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Attributes\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Attributes\\Parser\\AttributesBlockStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Attributes\\Parser\\AttributesInlineParser' => 
  array (
    'type' => 'class',
    'classname' => 'AttributesInlineParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Attributes\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Attributes\\Parser\\AttributesInlineParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Attributes\\Util\\AttributesHelper' => 
  array (
    'type' => 'class',
    'classname' => 'AttributesHelper',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Attributes\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Attributes\\Util\\AttributesHelper',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Autolink\\AutolinkExtension' => 
  array (
    'type' => 'class',
    'classname' => 'AutolinkExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Autolink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Autolink\\AutolinkExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Autolink\\EmailAutolinkParser' => 
  array (
    'type' => 'class',
    'classname' => 'EmailAutolinkParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Autolink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Autolink\\EmailAutolinkParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Autolink\\UrlAutolinkParser' => 
  array (
    'type' => 'class',
    'classname' => 'UrlAutolinkParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Autolink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Autolink\\UrlAutolinkParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\CommonMarkCoreExtension' => 
  array (
    'type' => 'class',
    'classname' => 'CommonMarkCoreExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\CommonMarkCoreExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Delimiter\\Processor\\EmphasisDelimiterProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'EmphasisDelimiterProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Delimiter\\Processor',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Delimiter\\Processor\\EmphasisDelimiterProcessor',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Delimiter\\Processor\\CacheableDelimiterProcessorInterface',
      1 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\BlockQuote' => 
  array (
    'type' => 'class',
    'classname' => 'BlockQuote',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\BlockQuote',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\FencedCode' => 
  array (
    'type' => 'class',
    'classname' => 'FencedCode',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\FencedCode',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\StringContainerInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\Heading' => 
  array (
    'type' => 'class',
    'classname' => 'Heading',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\Heading',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\HtmlBlock' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlBlock',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\HtmlBlock',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\RawMarkupContainerInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\IndentedCode' => 
  array (
    'type' => 'class',
    'classname' => 'IndentedCode',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\IndentedCode',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\StringContainerInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\ListBlock' => 
  array (
    'type' => 'class',
    'classname' => 'ListBlock',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\ListBlock',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\Block\\TightBlockInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\ListData' => 
  array (
    'type' => 'class',
    'classname' => 'ListData',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\ListData',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\ListItem' => 
  array (
    'type' => 'class',
    'classname' => 'ListItem',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\ListItem',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\ThematicBreak' => 
  array (
    'type' => 'class',
    'classname' => 'ThematicBreak',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Block\\ThematicBreak',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\AbstractWebResource' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractWebResource',
    'isabstract' => true,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\AbstractWebResource',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Code' => 
  array (
    'type' => 'class',
    'classname' => 'Code',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Code',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Emphasis' => 
  array (
    'type' => 'class',
    'classname' => 'Emphasis',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Emphasis',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\Inline\\DelimitedInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\HtmlInline' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlInline',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\HtmlInline',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\RawMarkupContainerInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Image' => 
  array (
    'type' => 'class',
    'classname' => 'Image',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Image',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Link' => 
  array (
    'type' => 'class',
    'classname' => 'Link',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Link',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Strong' => 
  array (
    'type' => 'class',
    'classname' => 'Strong',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Node\\Inline\\Strong',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\Inline\\DelimitedInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\BlockQuoteParser' => 
  array (
    'type' => 'class',
    'classname' => 'BlockQuoteParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\BlockQuoteParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\BlockQuoteStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'BlockQuoteStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\BlockQuoteStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\FencedCodeParser' => 
  array (
    'type' => 'class',
    'classname' => 'FencedCodeParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\FencedCodeParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\FencedCodeStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'FencedCodeStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\FencedCodeStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\HeadingParser' => 
  array (
    'type' => 'class',
    'classname' => 'HeadingParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\HeadingParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockContinueParserWithInlinesInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\HeadingStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'HeadingStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\HeadingStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\HtmlBlockParser' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlBlockParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\HtmlBlockParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\HtmlBlockStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlBlockStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\HtmlBlockStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\IndentedCodeParser' => 
  array (
    'type' => 'class',
    'classname' => 'IndentedCodeParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\IndentedCodeParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\IndentedCodeStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'IndentedCodeStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\IndentedCodeStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ListBlockParser' => 
  array (
    'type' => 'class',
    'classname' => 'ListBlockParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ListBlockParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ListBlockStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'ListBlockStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ListBlockStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
      1 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ListItemParser' => 
  array (
    'type' => 'class',
    'classname' => 'ListItemParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ListItemParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ThematicBreakParser' => 
  array (
    'type' => 'class',
    'classname' => 'ThematicBreakParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ThematicBreakParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ThematicBreakStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'ThematicBreakStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Block\\ThematicBreakStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\AutolinkParser' => 
  array (
    'type' => 'class',
    'classname' => 'AutolinkParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\AutolinkParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\BacktickParser' => 
  array (
    'type' => 'class',
    'classname' => 'BacktickParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\BacktickParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\BangParser' => 
  array (
    'type' => 'class',
    'classname' => 'BangParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\BangParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\CloseBracketParser' => 
  array (
    'type' => 'class',
    'classname' => 'CloseBracketParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\CloseBracketParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
      1 => 'League\\CommonMark\\Environment\\EnvironmentAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\EntityParser' => 
  array (
    'type' => 'class',
    'classname' => 'EntityParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\EntityParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\EscapableParser' => 
  array (
    'type' => 'class',
    'classname' => 'EscapableParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\EscapableParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\HtmlInlineParser' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlInlineParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\HtmlInlineParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\OpenBracketParser' => 
  array (
    'type' => 'class',
    'classname' => 'OpenBracketParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Parser\\Inline\\OpenBracketParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\BlockQuoteRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'BlockQuoteRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\BlockQuoteRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\FencedCodeRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'FencedCodeRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\FencedCodeRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\HeadingRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'HeadingRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\HeadingRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\HtmlBlockRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlBlockRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\HtmlBlockRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\IndentedCodeRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'IndentedCodeRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\IndentedCodeRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\ListBlockRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'ListBlockRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\ListBlockRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\ListItemRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'ListItemRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\ListItemRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\ThematicBreakRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'ThematicBreakRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Block\\ThematicBreakRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\CodeRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'CodeRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\CodeRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\EmphasisRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'EmphasisRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\EmphasisRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\HtmlInlineRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlInlineRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\HtmlInlineRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\ImageRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'ImageRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\ImageRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\LinkRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'LinkRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\LinkRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\StrongRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'StrongRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\CommonMark\\Renderer\\Inline\\StrongRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DefaultAttributes\\ApplyDefaultAttributesProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'ApplyDefaultAttributesProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DefaultAttributes',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DefaultAttributes\\ApplyDefaultAttributesProcessor',
    'implements' => 
    array (
      0 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DefaultAttributes\\DefaultAttributesExtension' => 
  array (
    'type' => 'class',
    'classname' => 'DefaultAttributesExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DefaultAttributes',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DefaultAttributes\\DefaultAttributesExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\DescriptionListExtension' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionListExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\DescriptionListExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Event\\ConsecutiveDescriptionListMerger' => 
  array (
    'type' => 'class',
    'classname' => 'ConsecutiveDescriptionListMerger',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Event\\ConsecutiveDescriptionListMerger',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Event\\LooseDescriptionHandler' => 
  array (
    'type' => 'class',
    'classname' => 'LooseDescriptionHandler',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Event\\LooseDescriptionHandler',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Node\\Description' => 
  array (
    'type' => 'class',
    'classname' => 'Description',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Node\\Description',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\Block\\TightBlockInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Node\\DescriptionList' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionList',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Node\\DescriptionList',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Node\\DescriptionTerm' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionTerm',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Node\\DescriptionTerm',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Parser\\DescriptionContinueParser' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionContinueParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Parser\\DescriptionContinueParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Parser\\DescriptionListContinueParser' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionListContinueParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Parser\\DescriptionListContinueParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Parser\\DescriptionStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Parser\\DescriptionStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Parser\\DescriptionTermContinueParser' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionTermContinueParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Parser\\DescriptionTermContinueParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockContinueParserWithInlinesInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Renderer\\DescriptionListRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionListRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Renderer\\DescriptionListRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Renderer\\DescriptionRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Renderer\\DescriptionRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DescriptionList\\Renderer\\DescriptionTermRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'DescriptionTermRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DescriptionList\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DescriptionList\\Renderer\\DescriptionTermRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DisallowedRawHtml\\DisallowedRawHtmlExtension' => 
  array (
    'type' => 'class',
    'classname' => 'DisallowedRawHtmlExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DisallowedRawHtml',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DisallowedRawHtml\\DisallowedRawHtmlExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\DisallowedRawHtml\\DisallowedRawHtmlRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'DisallowedRawHtmlRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\DisallowedRawHtml',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\DisallowedRawHtml\\DisallowedRawHtmlRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\Bridge\\OscaroteroEmbedAdapter' => 
  array (
    'type' => 'class',
    'classname' => 'OscaroteroEmbedAdapter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Embed\\Bridge',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\Bridge\\OscaroteroEmbedAdapter',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\Embed\\EmbedAdapterInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\DomainFilteringAdapter' => 
  array (
    'type' => 'class',
    'classname' => 'DomainFilteringAdapter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Embed',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\DomainFilteringAdapter',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\Embed\\EmbedAdapterInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\Embed' => 
  array (
    'type' => 'class',
    'classname' => 'Embed',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Embed',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\Embed',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\EmbedExtension' => 
  array (
    'type' => 'class',
    'classname' => 'EmbedExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Embed',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\EmbedExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\EmbedParser' => 
  array (
    'type' => 'class',
    'classname' => 'EmbedParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Embed',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\EmbedParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockContinueParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\EmbedProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'EmbedProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Embed',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\EmbedProcessor',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\EmbedRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'EmbedRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Embed',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\EmbedRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\EmbedStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'EmbedStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Embed',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\EmbedStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\ExternalLink\\ExternalLinkExtension' => 
  array (
    'type' => 'class',
    'classname' => 'ExternalLinkExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\ExternalLink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\ExternalLink\\ExternalLinkExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\ExternalLink\\ExternalLinkProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'ExternalLinkProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\ExternalLink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\ExternalLink\\ExternalLinkProcessor',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Event\\AnonymousFootnotesListener' => 
  array (
    'type' => 'class',
    'classname' => 'AnonymousFootnotesListener',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Event\\AnonymousFootnotesListener',
    'implements' => 
    array (
      0 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Event\\FixOrphanedFootnotesAndRefsListener' => 
  array (
    'type' => 'class',
    'classname' => 'FixOrphanedFootnotesAndRefsListener',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Event\\FixOrphanedFootnotesAndRefsListener',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Event\\GatherFootnotesListener' => 
  array (
    'type' => 'class',
    'classname' => 'GatherFootnotesListener',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Event\\GatherFootnotesListener',
    'implements' => 
    array (
      0 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Event\\NumberFootnotesListener' => 
  array (
    'type' => 'class',
    'classname' => 'NumberFootnotesListener',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Event',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Event\\NumberFootnotesListener',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\FootnoteExtension' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\FootnoteExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Node\\Footnote' => 
  array (
    'type' => 'class',
    'classname' => 'Footnote',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Node\\Footnote',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Reference\\ReferenceableInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Node\\FootnoteBackref' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteBackref',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Node\\FootnoteBackref',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Reference\\ReferenceableInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Node\\FootnoteContainer' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteContainer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Node\\FootnoteContainer',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Node\\FootnoteRef' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteRef',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Node\\FootnoteRef',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Reference\\ReferenceableInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Parser\\AnonymousFootnoteRefParser' => 
  array (
    'type' => 'class',
    'classname' => 'AnonymousFootnoteRefParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Parser\\AnonymousFootnoteRefParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
      1 => 'League\\CommonMark\\Environment\\EnvironmentAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Parser\\FootnoteParser' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Parser\\FootnoteParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Parser\\FootnoteRefParser' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteRefParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Parser\\FootnoteRefParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
      1 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Parser\\FootnoteStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Parser\\FootnoteStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Renderer\\FootnoteBackrefRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteBackrefRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Renderer\\FootnoteBackrefRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Renderer\\FootnoteContainerRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteContainerRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Renderer\\FootnoteContainerRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Renderer\\FootnoteRefRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteRefRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Renderer\\FootnoteRefRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Footnote\\Renderer\\FootnoteRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'FootnoteRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Footnote\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Footnote\\Renderer\\FootnoteRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\Data\\LibYamlFrontMatterParser' => 
  array (
    'type' => 'class',
    'classname' => 'LibYamlFrontMatterParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter\\Data',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\Data\\LibYamlFrontMatterParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\FrontMatter\\Data\\FrontMatterDataParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\Data\\SymfonyYamlFrontMatterParser' => 
  array (
    'type' => 'class',
    'classname' => 'SymfonyYamlFrontMatterParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter\\Data',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\Data\\SymfonyYamlFrontMatterParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\FrontMatter\\Data\\FrontMatterDataParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\Exception\\InvalidFrontMatterException' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidFrontMatterException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter\\Exception',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\Exception\\InvalidFrontMatterException',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\FrontMatterExtension' => 
  array (
    'type' => 'class',
    'classname' => 'FrontMatterExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\FrontMatterExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\FrontMatterParser' => 
  array (
    'type' => 'class',
    'classname' => 'FrontMatterParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\FrontMatterParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\FrontMatter\\FrontMatterParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\Input\\MarkdownInputWithFrontMatter' => 
  array (
    'type' => 'class',
    'classname' => 'MarkdownInputWithFrontMatter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter\\Input',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\Input\\MarkdownInputWithFrontMatter',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\FrontMatter\\FrontMatterProviderInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\Listener\\FrontMatterPostRenderListener' => 
  array (
    'type' => 'class',
    'classname' => 'FrontMatterPostRenderListener',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter\\Listener',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\Listener\\FrontMatterPostRenderListener',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\Listener\\FrontMatterPreParser' => 
  array (
    'type' => 'class',
    'classname' => 'FrontMatterPreParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter\\Listener',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\Listener\\FrontMatterPreParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\Output\\RenderedContentWithFrontMatter' => 
  array (
    'type' => 'class',
    'classname' => 'RenderedContentWithFrontMatter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter\\Output',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\Output\\RenderedContentWithFrontMatter',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\FrontMatter\\FrontMatterProviderInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\GithubFlavoredMarkdownExtension' => 
  array (
    'type' => 'class',
    'classname' => 'GithubFlavoredMarkdownExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\GithubFlavoredMarkdownExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\HeadingPermalink\\HeadingPermalink' => 
  array (
    'type' => 'class',
    'classname' => 'HeadingPermalink',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\HeadingPermalink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\HeadingPermalink\\HeadingPermalink',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\HeadingPermalink\\HeadingPermalinkExtension' => 
  array (
    'type' => 'class',
    'classname' => 'HeadingPermalinkExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\HeadingPermalink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\HeadingPermalink\\HeadingPermalinkExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\HeadingPermalink\\HeadingPermalinkProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'HeadingPermalinkProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\HeadingPermalink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\HeadingPermalink\\HeadingPermalinkProcessor',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Environment\\EnvironmentAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\HeadingPermalink\\HeadingPermalinkRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'HeadingPermalinkRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\HeadingPermalink',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\HeadingPermalink\\HeadingPermalinkRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Highlight\\HighlightExtension' => 
  array (
    'type' => 'class',
    'classname' => 'HighlightExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Highlight',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Highlight\\HighlightExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Highlight\\Mark' => 
  array (
    'type' => 'class',
    'classname' => 'Mark',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Highlight',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Highlight\\Mark',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\Inline\\DelimitedInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Highlight\\MarkDelimiterProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'MarkDelimiterProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Highlight',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Highlight\\MarkDelimiterProcessor',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Delimiter\\Processor\\CacheableDelimiterProcessorInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Highlight\\MarkRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'MarkRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Highlight',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Highlight\\MarkRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\InlinesOnly\\ChildRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'ChildRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\InlinesOnly',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\InlinesOnly\\ChildRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\InlinesOnly\\InlinesOnlyExtension' => 
  array (
    'type' => 'class',
    'classname' => 'InlinesOnlyExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\InlinesOnly',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\InlinesOnly\\InlinesOnlyExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Mention\\Generator\\CallbackGenerator' => 
  array (
    'type' => 'class',
    'classname' => 'CallbackGenerator',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Mention\\Generator',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Mention\\Generator\\CallbackGenerator',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\Mention\\Generator\\MentionGeneratorInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Mention\\Generator\\StringTemplateLinkGenerator' => 
  array (
    'type' => 'class',
    'classname' => 'StringTemplateLinkGenerator',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Mention\\Generator',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Mention\\Generator\\StringTemplateLinkGenerator',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\Mention\\Generator\\MentionGeneratorInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Mention\\Mention' => 
  array (
    'type' => 'class',
    'classname' => 'Mention',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Mention',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Mention\\Mention',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Mention\\MentionExtension' => 
  array (
    'type' => 'class',
    'classname' => 'MentionExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Mention',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Mention\\MentionExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Mention\\MentionParser' => 
  array (
    'type' => 'class',
    'classname' => 'MentionParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Mention',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Mention\\MentionParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\NormalizeHeadings\\NormalizeHeadingsExtension' => 
  array (
    'type' => 'class',
    'classname' => 'NormalizeHeadingsExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\NormalizeHeadings',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\NormalizeHeadings\\NormalizeHeadingsExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\NormalizeHeadings\\NormalizeHeadingsProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'NormalizeHeadingsProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\NormalizeHeadings',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\NormalizeHeadings\\NormalizeHeadingsProcessor',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Environment\\EnvironmentAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\SmartPunct\\DashParser' => 
  array (
    'type' => 'class',
    'classname' => 'DashParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\SmartPunct',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\SmartPunct\\DashParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\SmartPunct\\EllipsesParser' => 
  array (
    'type' => 'class',
    'classname' => 'EllipsesParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\SmartPunct',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\SmartPunct\\EllipsesParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\SmartPunct\\Quote' => 
  array (
    'type' => 'class',
    'classname' => 'Quote',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\SmartPunct',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\SmartPunct\\Quote',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\SmartPunct\\QuoteParser' => 
  array (
    'type' => 'class',
    'classname' => 'QuoteParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\SmartPunct',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\SmartPunct\\QuoteParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\SmartPunct\\QuoteProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'QuoteProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\SmartPunct',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\SmartPunct\\QuoteProcessor',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\SmartPunct\\ReplaceUnpairedQuotesListener' => 
  array (
    'type' => 'class',
    'classname' => 'ReplaceUnpairedQuotesListener',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\SmartPunct',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\SmartPunct\\ReplaceUnpairedQuotesListener',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\SmartPunct\\SmartPunctExtension' => 
  array (
    'type' => 'class',
    'classname' => 'SmartPunctExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\SmartPunct',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\SmartPunct\\SmartPunctExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Strikethrough\\Strikethrough' => 
  array (
    'type' => 'class',
    'classname' => 'Strikethrough',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Strikethrough',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Strikethrough\\Strikethrough',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\Inline\\DelimitedInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Strikethrough\\StrikethroughDelimiterProcessor' => 
  array (
    'type' => 'class',
    'classname' => 'StrikethroughDelimiterProcessor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Strikethrough',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Strikethrough\\StrikethroughDelimiterProcessor',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Delimiter\\Processor\\CacheableDelimiterProcessorInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Strikethrough\\StrikethroughExtension' => 
  array (
    'type' => 'class',
    'classname' => 'StrikethroughExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Strikethrough',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Strikethrough\\StrikethroughExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Strikethrough\\StrikethroughRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'StrikethroughRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Strikethrough',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Strikethrough\\StrikethroughRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\Table' => 
  array (
    'type' => 'class',
    'classname' => 'Table',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\Table',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableCell' => 
  array (
    'type' => 'class',
    'classname' => 'TableCell',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableCell',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableCellRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TableCellRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableCellRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableExtension' => 
  array (
    'type' => 'class',
    'classname' => 'TableExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableParser' => 
  array (
    'type' => 'class',
    'classname' => 'TableParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockContinueParserWithInlinesInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TableRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableRow' => 
  array (
    'type' => 'class',
    'classname' => 'TableRow',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableRow',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableRowRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TableRowRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableRowRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableSection' => 
  array (
    'type' => 'class',
    'classname' => 'TableSection',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableSection',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableSectionRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TableSectionRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableSectionRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Table\\TableStartParser' => 
  array (
    'type' => 'class',
    'classname' => 'TableStartParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\Table',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\Table\\TableStartParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\Node\\TableOfContents' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContents',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\Node\\TableOfContents',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\Node\\TableOfContentsPlaceholder' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsPlaceholder',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\Node\\TableOfContentsPlaceholder',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\Node\\TableOfContentsReference' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsReference',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\Node\\TableOfContentsReference',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\AsIsNormalizerStrategy' => 
  array (
    'type' => 'class',
    'classname' => 'AsIsNormalizerStrategy',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents\\Normalizer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\AsIsNormalizerStrategy',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\NormalizerStrategyInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\FlatNormalizerStrategy' => 
  array (
    'type' => 'class',
    'classname' => 'FlatNormalizerStrategy',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents\\Normalizer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\FlatNormalizerStrategy',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\NormalizerStrategyInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\RelativeNormalizerStrategy' => 
  array (
    'type' => 'class',
    'classname' => 'RelativeNormalizerStrategy',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents\\Normalizer',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\RelativeNormalizerStrategy',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\NormalizerStrategyInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsBuilder' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsBuilder',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsBuilder',
    'implements' => 
    array (
      0 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsExtension' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsGenerator' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsGenerator',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsGenerator',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsGeneratorInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsPlaceholderParser' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsPlaceholderParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsPlaceholderParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsPlaceholderRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsPlaceholderRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsPlaceholderRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsReferenceRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsReferenceRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsReferenceRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsRenderCache' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsRenderCache',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsRenderCache',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TableOfContentsRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TaskList\\TaskListExtension' => 
  array (
    'type' => 'class',
    'classname' => 'TaskListExtension',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TaskList',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TaskList\\TaskListExtension',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Extension\\ExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TaskList\\TaskListItemMarker' => 
  array (
    'type' => 'class',
    'classname' => 'TaskListItemMarker',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TaskList',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TaskList\\TaskListItemMarker',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Extension\\TaskList\\TaskListItemMarkerParser' => 
  array (
    'type' => 'class',
    'classname' => 'TaskListItemMarkerParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TaskList',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TaskList\\TaskListItemMarkerParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TaskList\\TaskListItemMarkerRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TaskListItemMarkerRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Extension\\TaskList',
    'extends' => 'GOFRM\\League\\CommonMark\\Extension\\TaskList\\TaskListItemMarkerRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\GithubFlavoredMarkdownConverter' => 
  array (
    'type' => 'class',
    'classname' => 'GithubFlavoredMarkdownConverter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark',
    'extends' => 'GOFRM\\League\\CommonMark\\GithubFlavoredMarkdownConverter',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Input\\MarkdownInput' => 
  array (
    'type' => 'class',
    'classname' => 'MarkdownInput',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Input',
    'extends' => 'GOFRM\\League\\CommonMark\\Input\\MarkdownInput',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Input\\MarkdownInputInterface',
    ),
  ),
  'League\\CommonMark\\MarkdownConverter' => 
  array (
    'type' => 'class',
    'classname' => 'MarkdownConverter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark',
    'extends' => 'GOFRM\\League\\CommonMark\\MarkdownConverter',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\ConverterInterface',
      1 => 'League\\CommonMark\\MarkdownConverterInterface',
    ),
  ),
  'League\\CommonMark\\Node\\Block\\AbstractBlock' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractBlock',
    'isabstract' => true,
    'namespace' => 'League\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Block\\AbstractBlock',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\Block\\Document' => 
  array (
    'type' => 'class',
    'classname' => 'Document',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Block\\Document',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\Block\\Paragraph' => 
  array (
    'type' => 'class',
    'classname' => 'Paragraph',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Block\\Paragraph',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\Inline\\AbstractInline' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractInline',
    'isabstract' => true,
    'namespace' => 'League\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Inline\\AbstractInline',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\Inline\\AbstractStringContainer' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractStringContainer',
    'isabstract' => true,
    'namespace' => 'League\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Inline\\AbstractStringContainer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\StringContainerInterface',
    ),
  ),
  'League\\CommonMark\\Node\\Inline\\AdjacentTextMerger' => 
  array (
    'type' => 'class',
    'classname' => 'AdjacentTextMerger',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Inline\\AdjacentTextMerger',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\Inline\\Newline' => 
  array (
    'type' => 'class',
    'classname' => 'Newline',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Inline\\Newline',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\Inline\\Text' => 
  array (
    'type' => 'class',
    'classname' => 'Text',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Inline\\Text',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\Node' => 
  array (
    'type' => 'class',
    'classname' => 'Node',
    'isabstract' => true,
    'namespace' => 'League\\CommonMark\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Node',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\NodeIterator' => 
  array (
    'type' => 'class',
    'classname' => 'NodeIterator',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\NodeIterator',
    'implements' => 
    array (
      0 => 'IteratorAggregate',
    ),
  ),
  'League\\CommonMark\\Node\\NodeWalker' => 
  array (
    'type' => 'class',
    'classname' => 'NodeWalker',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\NodeWalker',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\NodeWalkerEvent' => 
  array (
    'type' => 'class',
    'classname' => 'NodeWalkerEvent',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\NodeWalkerEvent',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Node\\Query\\AndExpr' => 
  array (
    'type' => 'class',
    'classname' => 'AndExpr',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node\\Query',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Query\\AndExpr',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\Query\\ExpressionInterface',
    ),
  ),
  'League\\CommonMark\\Node\\Query\\OrExpr' => 
  array (
    'type' => 'class',
    'classname' => 'OrExpr',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node\\Query',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\Query\\OrExpr',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Node\\Query\\ExpressionInterface',
    ),
  ),
  'League\\CommonMark\\Node\\StringContainerHelper' => 
  array (
    'type' => 'class',
    'classname' => 'StringContainerHelper',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Node',
    'extends' => 'GOFRM\\League\\CommonMark\\Node\\StringContainerHelper',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Normalizer\\SlugNormalizer' => 
  array (
    'type' => 'class',
    'classname' => 'SlugNormalizer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Normalizer',
    'extends' => 'GOFRM\\League\\CommonMark\\Normalizer\\SlugNormalizer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Normalizer\\TextNormalizerInterface',
      1 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Normalizer\\TextNormalizer' => 
  array (
    'type' => 'class',
    'classname' => 'TextNormalizer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Normalizer',
    'extends' => 'GOFRM\\League\\CommonMark\\Normalizer\\TextNormalizer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Normalizer\\TextNormalizerInterface',
    ),
  ),
  'League\\CommonMark\\Normalizer\\UniqueSlugNormalizer' => 
  array (
    'type' => 'class',
    'classname' => 'UniqueSlugNormalizer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Normalizer',
    'extends' => 'GOFRM\\League\\CommonMark\\Normalizer\\UniqueSlugNormalizer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Normalizer\\UniqueSlugNormalizerInterface',
    ),
  ),
  'League\\CommonMark\\Output\\RenderedContent' => 
  array (
    'type' => 'class',
    'classname' => 'RenderedContent',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Output',
    'extends' => 'GOFRM\\League\\CommonMark\\Output\\RenderedContent',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Output\\RenderedContentInterface',
      1 => 'Stringable',
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\AbstractBlockContinueParser' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractBlockContinueParser',
    'isabstract' => true,
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Block\\AbstractBlockContinueParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockContinueParserInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\BlockContinue' => 
  array (
    'type' => 'class',
    'classname' => 'BlockContinue',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Block\\BlockContinue',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\BlockStart' => 
  array (
    'type' => 'class',
    'classname' => 'BlockStart',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Block\\BlockStart',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\DocumentBlockParser' => 
  array (
    'type' => 'class',
    'classname' => 'DocumentBlockParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Block\\DocumentBlockParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\ParagraphParser' => 
  array (
    'type' => 'class',
    'classname' => 'ParagraphParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Block\\ParagraphParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockContinueParserWithInlinesInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\SkipLinesStartingWithLettersParser' => 
  array (
    'type' => 'class',
    'classname' => 'SkipLinesStartingWithLettersParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Block\\SkipLinesStartingWithLettersParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\Cursor' => 
  array (
    'type' => 'class',
    'classname' => 'Cursor',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Cursor',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Parser\\CursorState' => 
  array (
    'type' => 'class',
    'classname' => 'CursorState',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\CursorState',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Parser\\Inline\\InlineParserMatch' => 
  array (
    'type' => 'class',
    'classname' => 'InlineParserMatch',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Inline\\InlineParserMatch',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Parser\\Inline\\NewlineParser' => 
  array (
    'type' => 'class',
    'classname' => 'NewlineParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\Inline\\NewlineParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\InlineParserContext' => 
  array (
    'type' => 'class',
    'classname' => 'InlineParserContext',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\InlineParserContext',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Parser\\InlineParserEngine' => 
  array (
    'type' => 'class',
    'classname' => 'InlineParserEngine',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\InlineParserEngine',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\InlineParserEngineInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\MarkdownParser' => 
  array (
    'type' => 'class',
    'classname' => 'MarkdownParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\MarkdownParser',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\MarkdownParserInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\MarkdownParserState' => 
  array (
    'type' => 'class',
    'classname' => 'MarkdownParserState',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\MarkdownParserState',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Parser\\MarkdownParserStateInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\ParserLogicException' => 
  array (
    'type' => 'class',
    'classname' => 'ParserLogicException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 'GOFRM\\League\\CommonMark\\Parser\\ParserLogicException',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Reference\\MemoryLimitedReferenceMap' => 
  array (
    'type' => 'class',
    'classname' => 'MemoryLimitedReferenceMap',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Reference',
    'extends' => 'GOFRM\\League\\CommonMark\\Reference\\MemoryLimitedReferenceMap',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Reference\\ReferenceMapInterface',
    ),
  ),
  'League\\CommonMark\\Reference\\Reference' => 
  array (
    'type' => 'class',
    'classname' => 'Reference',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Reference',
    'extends' => 'GOFRM\\League\\CommonMark\\Reference\\Reference',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Reference\\ReferenceInterface',
    ),
  ),
  'League\\CommonMark\\Reference\\ReferenceMap' => 
  array (
    'type' => 'class',
    'classname' => 'ReferenceMap',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Reference',
    'extends' => 'GOFRM\\League\\CommonMark\\Reference\\ReferenceMap',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Reference\\ReferenceMapInterface',
    ),
  ),
  'League\\CommonMark\\Reference\\ReferenceParser' => 
  array (
    'type' => 'class',
    'classname' => 'ReferenceParser',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Reference',
    'extends' => 'GOFRM\\League\\CommonMark\\Reference\\ReferenceParser',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Renderer\\Block\\DocumentRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'DocumentRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Renderer\\Block\\DocumentRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\Block\\ParagraphRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'ParagraphRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Renderer\\Block',
    'extends' => 'GOFRM\\League\\CommonMark\\Renderer\\Block\\ParagraphRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\HtmlDecorator' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlDecorator',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Renderer\\HtmlDecorator',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\HtmlRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Renderer\\HtmlRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\DocumentRendererInterface',
      1 => 'League\\CommonMark\\Renderer\\ChildNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\Inline\\NewlineRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'NewlineRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Renderer\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Renderer\\Inline\\NewlineRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
      2 => 'League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\Inline\\TextRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'TextRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Renderer\\Inline',
    'extends' => 'GOFRM\\League\\CommonMark\\Renderer\\Inline\\TextRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\NodeRendererInterface',
      1 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\NoMatchingRendererException' => 
  array (
    'type' => 'class',
    'classname' => 'NoMatchingRendererException',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Renderer',
    'extends' => 'GOFRM\\League\\CommonMark\\Renderer\\NoMatchingRendererException',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Util\\ArrayCollection' => 
  array (
    'type' => 'class',
    'classname' => 'ArrayCollection',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\ArrayCollection',
    'implements' => 
    array (
      0 => 'IteratorAggregate',
      1 => 'Countable',
      2 => 'ArrayAccess',
    ),
  ),
  'League\\CommonMark\\Util\\Html5EntityDecoder' => 
  array (
    'type' => 'class',
    'classname' => 'Html5EntityDecoder',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\Html5EntityDecoder',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Util\\HtmlElement' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlElement',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\HtmlElement',
    'implements' => 
    array (
      0 => 'Stringable',
    ),
  ),
  'League\\CommonMark\\Util\\HtmlFilter' => 
  array (
    'type' => 'class',
    'classname' => 'HtmlFilter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\HtmlFilter',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Util\\LinkParserHelper' => 
  array (
    'type' => 'class',
    'classname' => 'LinkParserHelper',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\LinkParserHelper',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Util\\PrioritizedList' => 
  array (
    'type' => 'class',
    'classname' => 'PrioritizedList',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\PrioritizedList',
    'implements' => 
    array (
      0 => 'IteratorAggregate',
    ),
  ),
  'League\\CommonMark\\Util\\RegexHelper' => 
  array (
    'type' => 'class',
    'classname' => 'RegexHelper',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\RegexHelper',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Util\\SpecReader' => 
  array (
    'type' => 'class',
    'classname' => 'SpecReader',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\SpecReader',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Util\\UrlEncoder' => 
  array (
    'type' => 'class',
    'classname' => 'UrlEncoder',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\UrlEncoder',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Util\\Xml' => 
  array (
    'type' => 'class',
    'classname' => 'Xml',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Util',
    'extends' => 'GOFRM\\League\\CommonMark\\Util\\Xml',
    'implements' => 
    array (
    ),
  ),
  'League\\CommonMark\\Xml\\FallbackNodeXmlRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'FallbackNodeXmlRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Xml',
    'extends' => 'GOFRM\\League\\CommonMark\\Xml\\FallbackNodeXmlRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Xml\\MarkdownToXmlConverter' => 
  array (
    'type' => 'class',
    'classname' => 'MarkdownToXmlConverter',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Xml',
    'extends' => 'GOFRM\\League\\CommonMark\\Xml\\MarkdownToXmlConverter',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\ConverterInterface',
    ),
  ),
  'League\\CommonMark\\Xml\\XmlRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'XmlRenderer',
    'isabstract' => false,
    'namespace' => 'League\\CommonMark\\Xml',
    'extends' => 'GOFRM\\League\\CommonMark\\Xml\\XmlRenderer',
    'implements' => 
    array (
      0 => 'League\\CommonMark\\Renderer\\DocumentRendererInterface',
    ),
  ),
  'League\\Config\\Configuration' => 
  array (
    'type' => 'class',
    'classname' => 'Configuration',
    'isabstract' => false,
    'namespace' => 'League\\Config',
    'extends' => 'GOFRM\\League\\Config\\Configuration',
    'implements' => 
    array (
      0 => 'League\\Config\\ConfigurationBuilderInterface',
      1 => 'League\\Config\\ConfigurationInterface',
    ),
  ),
  'League\\Config\\Exception\\InvalidConfigurationException' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidConfigurationException',
    'isabstract' => false,
    'namespace' => 'League\\Config\\Exception',
    'extends' => 'GOFRM\\League\\Config\\Exception\\InvalidConfigurationException',
    'implements' => 
    array (
      0 => 'League\\Config\\Exception\\ConfigurationExceptionInterface',
    ),
  ),
  'League\\Config\\Exception\\UnknownOptionException' => 
  array (
    'type' => 'class',
    'classname' => 'UnknownOptionException',
    'isabstract' => false,
    'namespace' => 'League\\Config\\Exception',
    'extends' => 'GOFRM\\League\\Config\\Exception\\UnknownOptionException',
    'implements' => 
    array (
      0 => 'League\\Config\\Exception\\ConfigurationExceptionInterface',
    ),
  ),
  'League\\Config\\Exception\\ValidationException' => 
  array (
    'type' => 'class',
    'classname' => 'ValidationException',
    'isabstract' => false,
    'namespace' => 'League\\Config\\Exception',
    'extends' => 'GOFRM\\League\\Config\\Exception\\ValidationException',
    'implements' => 
    array (
    ),
  ),
  'League\\Config\\ReadOnlyConfiguration' => 
  array (
    'type' => 'class',
    'classname' => 'ReadOnlyConfiguration',
    'isabstract' => false,
    'namespace' => 'League\\Config',
    'extends' => 'GOFRM\\League\\Config\\ReadOnlyConfiguration',
    'implements' => 
    array (
      0 => 'League\\Config\\ConfigurationInterface',
    ),
  ),
  'Nette\\Schema\\Context' => 
  array (
    'type' => 'class',
    'classname' => 'Context',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema',
    'extends' => 'GOFRM\\Nette\\Schema\\Context',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Elements\\AnyOf' => 
  array (
    'type' => 'class',
    'classname' => 'AnyOf',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema\\Elements',
    'extends' => 'GOFRM\\Nette\\Schema\\Elements\\AnyOf',
    'implements' => 
    array (
      0 => 'Nette\\Schema\\Schema',
    ),
  ),
  'Nette\\Schema\\Elements\\ArrayType' => 
  array (
    'type' => 'class',
    'classname' => 'ArrayType',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema\\Elements',
    'extends' => 'GOFRM\\Nette\\Schema\\Elements\\ArrayType',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Elements\\EnumType' => 
  array (
    'type' => 'class',
    'classname' => 'EnumType',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema\\Elements',
    'extends' => 'GOFRM\\Nette\\Schema\\Elements\\EnumType',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Elements\\NumberType' => 
  array (
    'type' => 'class',
    'classname' => 'NumberType',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema\\Elements',
    'extends' => 'GOFRM\\Nette\\Schema\\Elements\\NumberType',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Elements\\StringType' => 
  array (
    'type' => 'class',
    'classname' => 'StringType',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema\\Elements',
    'extends' => 'GOFRM\\Nette\\Schema\\Elements\\StringType',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Elements\\Structure' => 
  array (
    'type' => 'class',
    'classname' => 'Structure',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema\\Elements',
    'extends' => 'GOFRM\\Nette\\Schema\\Elements\\Structure',
    'implements' => 
    array (
      0 => 'Nette\\Schema\\Schema',
    ),
  ),
  'Nette\\Schema\\Elements\\TupleType' => 
  array (
    'type' => 'class',
    'classname' => 'TupleType',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema\\Elements',
    'extends' => 'GOFRM\\Nette\\Schema\\Elements\\TupleType',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Elements\\Type' => 
  array (
    'type' => 'class',
    'classname' => 'Type',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema\\Elements',
    'extends' => 'GOFRM\\Nette\\Schema\\Elements\\Type',
    'implements' => 
    array (
      0 => 'Nette\\Schema\\Schema',
    ),
  ),
  'Nette\\Schema\\Expect' => 
  array (
    'type' => 'class',
    'classname' => 'Expect',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema',
    'extends' => 'GOFRM\\Nette\\Schema\\Expect',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Helpers' => 
  array (
    'type' => 'class',
    'classname' => 'Helpers',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema',
    'extends' => 'GOFRM\\Nette\\Schema\\Helpers',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\JsonSchema' => 
  array (
    'type' => 'class',
    'classname' => 'JsonSchema',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema',
    'extends' => 'GOFRM\\Nette\\Schema\\JsonSchema',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Message' => 
  array (
    'type' => 'class',
    'classname' => 'Message',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema',
    'extends' => 'GOFRM\\Nette\\Schema\\Message',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\Processor' => 
  array (
    'type' => 'class',
    'classname' => 'Processor',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema',
    'extends' => 'GOFRM\\Nette\\Schema\\Processor',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\TypeExpression' => 
  array (
    'type' => 'class',
    'classname' => 'TypeExpression',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema',
    'extends' => 'GOFRM\\Nette\\Schema\\TypeExpression',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Schema\\ValidationException' => 
  array (
    'type' => 'class',
    'classname' => 'ValidationException',
    'isabstract' => false,
    'namespace' => 'Nette\\Schema',
    'extends' => 'GOFRM\\Nette\\Schema\\ValidationException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Iterators\\CachingIterator' => 
  array (
    'type' => 'class',
    'classname' => 'CachingIterator',
    'isabstract' => false,
    'namespace' => 'Nette\\Iterators',
    'extends' => 'GOFRM\\Nette\\Iterators\\CachingIterator',
    'implements' => 
    array (
      0 => 'Countable',
    ),
  ),
  'Nette\\Iterators\\Mapper' => 
  array (
    'type' => 'class',
    'classname' => 'Mapper',
    'isabstract' => false,
    'namespace' => 'Nette\\Iterators',
    'extends' => 'GOFRM\\Nette\\Iterators\\Mapper',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\ArrayHash' => 
  array (
    'type' => 'class',
    'classname' => 'ArrayHash',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ArrayHash',
    'implements' => 
    array (
      0 => 'ArrayAccess',
      1 => 'Countable',
      2 => 'IteratorAggregate',
    ),
  ),
  'Nette\\Utils\\ArrayList' => 
  array (
    'type' => 'class',
    'classname' => 'ArrayList',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ArrayList',
    'implements' => 
    array (
      0 => 'ArrayAccess',
      1 => 'Countable',
      2 => 'IteratorAggregate',
    ),
  ),
  'Nette\\Utils\\Arrays' => 
  array (
    'type' => 'class',
    'classname' => 'Arrays',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Arrays',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Callback' => 
  array (
    'type' => 'class',
    'classname' => 'Callback',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Callback',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\DateTime' => 
  array (
    'type' => 'class',
    'classname' => 'DateTime',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\DateTime',
    'implements' => 
    array (
      0 => 'JsonSerializable',
    ),
  ),
  'Nette\\Utils\\DateTimeImmutable' => 
  array (
    'type' => 'class',
    'classname' => 'DateTimeImmutable',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\DateTimeImmutable',
    'implements' => 
    array (
      0 => 'JsonSerializable',
    ),
  ),
  'Nette\\Utils\\FileInfo' => 
  array (
    'type' => 'class',
    'classname' => 'FileInfo',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\FileInfo',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\FileSystem' => 
  array (
    'type' => 'class',
    'classname' => 'FileSystem',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\FileSystem',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Finder' => 
  array (
    'type' => 'class',
    'classname' => 'Finder',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Finder',
    'implements' => 
    array (
      0 => 'IteratorAggregate',
    ),
  ),
  'Nette\\Utils\\Floats' => 
  array (
    'type' => 'class',
    'classname' => 'Floats',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Floats',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Helpers' => 
  array (
    'type' => 'class',
    'classname' => 'Helpers',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Helpers',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Html' => 
  array (
    'type' => 'class',
    'classname' => 'Html',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Html',
    'implements' => 
    array (
      0 => 'ArrayAccess',
      1 => 'Countable',
      2 => 'IteratorAggregate',
      3 => 'Nette\\HtmlStringable',
    ),
  ),
  'Nette\\Utils\\Image' => 
  array (
    'type' => 'class',
    'classname' => 'Image',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Image',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\ImageColor' => 
  array (
    'type' => 'class',
    'classname' => 'ImageColor',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ImageColor',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\ImageType' => 
  array (
    'type' => 'class',
    'classname' => 'ImageType',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ImageType',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Iterables' => 
  array (
    'type' => 'class',
    'classname' => 'Iterables',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Iterables',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Json' => 
  array (
    'type' => 'class',
    'classname' => 'Json',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Json',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\ObjectHelpers' => 
  array (
    'type' => 'class',
    'classname' => 'ObjectHelpers',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ObjectHelpers',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Paginator' => 
  array (
    'type' => 'class',
    'classname' => 'Paginator',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Paginator',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Process' => 
  array (
    'type' => 'class',
    'classname' => 'Process',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Process',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Random' => 
  array (
    'type' => 'class',
    'classname' => 'Random',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Random',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Reflection' => 
  array (
    'type' => 'class',
    'classname' => 'Reflection',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Reflection',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\ReflectionMethod' => 
  array (
    'type' => 'class',
    'classname' => 'ReflectionMethod',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ReflectionMethod',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Strings' => 
  array (
    'type' => 'class',
    'classname' => 'Strings',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Strings',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Type' => 
  array (
    'type' => 'class',
    'classname' => 'Type',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Type',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\Validators' => 
  array (
    'type' => 'class',
    'classname' => 'Validators',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\Validators',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\ImageException' => 
  array (
    'type' => 'class',
    'classname' => 'ImageException',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ImageException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\UnknownImageFileException' => 
  array (
    'type' => 'class',
    'classname' => 'UnknownImageFileException',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\UnknownImageFileException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\JsonException' => 
  array (
    'type' => 'class',
    'classname' => 'JsonException',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\JsonException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\RegexpException' => 
  array (
    'type' => 'class',
    'classname' => 'RegexpException',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\RegexpException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\AssertionException' => 
  array (
    'type' => 'class',
    'classname' => 'AssertionException',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\AssertionException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\ProcessFailedException' => 
  array (
    'type' => 'class',
    'classname' => 'ProcessFailedException',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ProcessFailedException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\Utils\\ProcessTimeoutException' => 
  array (
    'type' => 'class',
    'classname' => 'ProcessTimeoutException',
    'isabstract' => false,
    'namespace' => 'Nette\\Utils',
    'extends' => 'GOFRM\\Nette\\Utils\\ProcessTimeoutException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\ArgumentOutOfRangeException' => 
  array (
    'type' => 'class',
    'classname' => 'ArgumentOutOfRangeException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\ArgumentOutOfRangeException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\InvalidStateException' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidStateException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\InvalidStateException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\NotImplementedException' => 
  array (
    'type' => 'class',
    'classname' => 'NotImplementedException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\NotImplementedException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\NotSupportedException' => 
  array (
    'type' => 'class',
    'classname' => 'NotSupportedException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\NotSupportedException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\DeprecatedException' => 
  array (
    'type' => 'class',
    'classname' => 'DeprecatedException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\DeprecatedException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\MemberAccessException' => 
  array (
    'type' => 'class',
    'classname' => 'MemberAccessException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\MemberAccessException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\IOException' => 
  array (
    'type' => 'class',
    'classname' => 'IOException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\IOException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\FileNotFoundException' => 
  array (
    'type' => 'class',
    'classname' => 'FileNotFoundException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\FileNotFoundException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\DirectoryNotFoundException' => 
  array (
    'type' => 'class',
    'classname' => 'DirectoryNotFoundException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\DirectoryNotFoundException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\InvalidArgumentException' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidArgumentException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\InvalidArgumentException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\OutOfRangeException' => 
  array (
    'type' => 'class',
    'classname' => 'OutOfRangeException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\OutOfRangeException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\UnexpectedValueException' => 
  array (
    'type' => 'class',
    'classname' => 'UnexpectedValueException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\UnexpectedValueException',
    'implements' => 
    array (
    ),
  ),
  'Nette\\ShouldNotHappenException' => 
  array (
    'type' => 'class',
    'classname' => 'ShouldNotHappenException',
    'isabstract' => false,
    'namespace' => 'Nette',
    'extends' => 'GOFRM\\Nette\\ShouldNotHappenException',
    'implements' => 
    array (
    ),
  ),
  'Symfony\\Polyfill\\Php80\\Php80' => 
  array (
    'type' => 'class',
    'classname' => 'Php80',
    'isabstract' => false,
    'namespace' => 'Symfony\\Polyfill\\Php80',
    'extends' => 'GOFRM\\Symfony\\Polyfill\\Php80\\Php80',
    'implements' => 
    array (
    ),
  ),
  'Symfony\\Polyfill\\Php80\\PhpToken' => 
  array (
    'type' => 'class',
    'classname' => 'PhpToken',
    'isabstract' => false,
    'namespace' => 'Symfony\\Polyfill\\Php80',
    'extends' => 'GOFRM\\Symfony\\Polyfill\\Php80\\PhpToken',
    'implements' => 
    array (
      0 => 'Stringable',
    ),
  ),
  'TrustedLogin\\Admin' => 
  array (
    'type' => 'class',
    'classname' => 'Admin',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Admin',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Ajax' => 
  array (
    'type' => 'class',
    'classname' => 'Ajax',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Ajax',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Client' => 
  array (
    'type' => 'class',
    'classname' => 'Client',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Client',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Config' => 
  array (
    'type' => 'class',
    'classname' => 'Config',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Config',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Cron' => 
  array (
    'type' => 'class',
    'classname' => 'Cron',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Cron',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Encryption' => 
  array (
    'type' => 'class',
    'classname' => 'Encryption',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Encryption',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Endpoint' => 
  array (
    'type' => 'class',
    'classname' => 'Endpoint',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Endpoint',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Envelope' => 
  array (
    'type' => 'class',
    'classname' => 'Envelope',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Envelope',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Form' => 
  array (
    'type' => 'class',
    'classname' => 'Form',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Form',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Logger' => 
  array (
    'type' => 'class',
    'classname' => 'Logger',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Logger',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Logging' => 
  array (
    'type' => 'class',
    'classname' => 'Logging',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Logging',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\LoginAttempts' => 
  array (
    'type' => 'class',
    'classname' => 'LoginAttempts',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\LoginAttempts',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Remote' => 
  array (
    'type' => 'class',
    'classname' => 'Remote',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Remote',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\SecurityChecks' => 
  array (
    'type' => 'class',
    'classname' => 'SecurityChecks',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\SecurityChecks',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\SiteAccess' => 
  array (
    'type' => 'class',
    'classname' => 'SiteAccess',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\SiteAccess',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\SupportRole' => 
  array (
    'type' => 'class',
    'classname' => 'SupportRole',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\SupportRole',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\SupportUser' => 
  array (
    'type' => 'class',
    'classname' => 'SupportUser',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\SupportUser',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Uninstaller' => 
  array (
    'type' => 'class',
    'classname' => 'Uninstaller',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Uninstaller',
    'implements' => 
    array (
    ),
  ),
  'TrustedLogin\\Utils' => 
  array (
    'type' => 'class',
    'classname' => 'Utils',
    'isabstract' => false,
    'namespace' => 'TrustedLogin',
    'extends' => 'GOFRM\\TrustedLogin\\Utils',
    'implements' => 
    array (
    ),
  ),
  'GravityOps\\Core\\Traits\\SingletonTrait' => 
  array (
    'type' => 'trait',
    'traitname' => 'SingletonTrait',
    'namespace' => 'GravityOps\\Core\\Traits',
    'use' => 
    array (
      0 => 'GOFRM\\GravityOps\\Core\\Traits\\SingletonTrait',
    ),
  ),
  'Nette\\Schema\\Elements\\Base' => 
  array (
    'type' => 'trait',
    'traitname' => 'Base',
    'namespace' => 'Nette\\Schema\\Elements',
    'use' => 
    array (
      0 => 'GOFRM\\Nette\\Schema\\Elements\\Base',
    ),
  ),
  'Nette\\SmartObject' => 
  array (
    'type' => 'trait',
    'traitname' => 'SmartObject',
    'namespace' => 'Nette',
    'use' => 
    array (
      0 => 'GOFRM\\Nette\\SmartObject',
    ),
  ),
  'Nette\\StaticClass' => 
  array (
    'type' => 'trait',
    'traitname' => 'StaticClass',
    'namespace' => 'Nette',
    'use' => 
    array (
      0 => 'GOFRM\\Nette\\StaticClass',
    ),
  ),
  'Dflydev\\DotAccessData\\DataInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DataInterface',
    'namespace' => 'Dflydev\\DotAccessData',
    'extends' => 
    array (
      0 => 'GOFRM\\Dflydev\\DotAccessData\\DataInterface',
    ),
  ),
  'GravityOps\\Core\\SuiteCore\\Updates\\UpdateProviderInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'UpdateProviderInterface',
    'namespace' => 'GravityOps\\Core\\SuiteCore\\Updates',
    'extends' => 
    array (
      0 => 'GOFRM\\GravityOps\\Core\\SuiteCore\\Updates\\UpdateProviderInterface',
    ),
  ),
  'League\\CommonMark\\ConverterInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ConverterInterface',
    'namespace' => 'League\\CommonMark',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\ConverterInterface',
    ),
  ),
  'League\\CommonMark\\Delimiter\\DelimiterInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DelimiterInterface',
    'namespace' => 'League\\CommonMark\\Delimiter',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Delimiter\\DelimiterInterface',
    ),
  ),
  'League\\CommonMark\\Delimiter\\Processor\\CacheableDelimiterProcessorInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'CacheableDelimiterProcessorInterface',
    'namespace' => 'League\\CommonMark\\Delimiter\\Processor',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Delimiter\\Processor\\CacheableDelimiterProcessorInterface',
    ),
  ),
  'League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorCollectionInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DelimiterProcessorCollectionInterface',
    'namespace' => 'League\\CommonMark\\Delimiter\\Processor',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorCollectionInterface',
    ),
  ),
  'League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DelimiterProcessorInterface',
    'namespace' => 'League\\CommonMark\\Delimiter\\Processor',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Delimiter\\Processor\\DelimiterProcessorInterface',
    ),
  ),
  'League\\CommonMark\\Environment\\EnvironmentAwareInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'EnvironmentAwareInterface',
    'namespace' => 'League\\CommonMark\\Environment',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Environment\\EnvironmentAwareInterface',
    ),
  ),
  'League\\CommonMark\\Environment\\EnvironmentBuilderInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'EnvironmentBuilderInterface',
    'namespace' => 'League\\CommonMark\\Environment',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Environment\\EnvironmentBuilderInterface',
    ),
  ),
  'League\\CommonMark\\Environment\\EnvironmentInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'EnvironmentInterface',
    'namespace' => 'League\\CommonMark\\Environment',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Environment\\EnvironmentInterface',
    ),
  ),
  'League\\CommonMark\\Exception\\CommonMarkException' => 
  array (
    'type' => 'interface',
    'interfacename' => 'CommonMarkException',
    'namespace' => 'League\\CommonMark\\Exception',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Exception\\CommonMarkException',
    ),
  ),
  'League\\CommonMark\\Extension\\ConfigurableExtensionInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ConfigurableExtensionInterface',
    'namespace' => 'League\\CommonMark\\Extension',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\ConfigurableExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Embed\\EmbedAdapterInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'EmbedAdapterInterface',
    'namespace' => 'League\\CommonMark\\Extension\\Embed',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\Embed\\EmbedAdapterInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\ExtensionInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ExtensionInterface',
    'namespace' => 'League\\CommonMark\\Extension',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\ExtensionInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\Data\\FrontMatterDataParserInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'FrontMatterDataParserInterface',
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter\\Data',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\Data\\FrontMatterDataParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\FrontMatterParserInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'FrontMatterParserInterface',
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\FrontMatterParserInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\FrontMatter\\FrontMatterProviderInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'FrontMatterProviderInterface',
    'namespace' => 'League\\CommonMark\\Extension\\FrontMatter',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\FrontMatter\\FrontMatterProviderInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\Mention\\Generator\\MentionGeneratorInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'MentionGeneratorInterface',
    'namespace' => 'League\\CommonMark\\Extension\\Mention\\Generator',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\Mention\\Generator\\MentionGeneratorInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\NormalizerStrategyInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'NormalizerStrategyInterface',
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents\\Normalizer',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\Normalizer\\NormalizerStrategyInterface',
    ),
  ),
  'League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsGeneratorInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'TableOfContentsGeneratorInterface',
    'namespace' => 'League\\CommonMark\\Extension\\TableOfContents',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Extension\\TableOfContents\\TableOfContentsGeneratorInterface',
    ),
  ),
  'League\\CommonMark\\Input\\MarkdownInputInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'MarkdownInputInterface',
    'namespace' => 'League\\CommonMark\\Input',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Input\\MarkdownInputInterface',
    ),
  ),
  'League\\CommonMark\\MarkdownConverterInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'MarkdownConverterInterface',
    'namespace' => 'League\\CommonMark',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\MarkdownConverterInterface',
    ),
  ),
  'League\\CommonMark\\Node\\Block\\TightBlockInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'TightBlockInterface',
    'namespace' => 'League\\CommonMark\\Node\\Block',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Node\\Block\\TightBlockInterface',
    ),
  ),
  'League\\CommonMark\\Node\\Inline\\DelimitedInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DelimitedInterface',
    'namespace' => 'League\\CommonMark\\Node\\Inline',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Node\\Inline\\DelimitedInterface',
    ),
  ),
  'League\\CommonMark\\Node\\Query\\ExpressionInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ExpressionInterface',
    'namespace' => 'League\\CommonMark\\Node\\Query',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Node\\Query\\ExpressionInterface',
    ),
  ),
  'League\\CommonMark\\Node\\RawMarkupContainerInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'RawMarkupContainerInterface',
    'namespace' => 'League\\CommonMark\\Node',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Node\\RawMarkupContainerInterface',
    ),
  ),
  'League\\CommonMark\\Node\\StringContainerInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'StringContainerInterface',
    'namespace' => 'League\\CommonMark\\Node',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Node\\StringContainerInterface',
    ),
  ),
  'League\\CommonMark\\Normalizer\\TextNormalizerInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'TextNormalizerInterface',
    'namespace' => 'League\\CommonMark\\Normalizer',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Normalizer\\TextNormalizerInterface',
    ),
  ),
  'League\\CommonMark\\Normalizer\\UniqueSlugNormalizerInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'UniqueSlugNormalizerInterface',
    'namespace' => 'League\\CommonMark\\Normalizer',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Normalizer\\UniqueSlugNormalizerInterface',
    ),
  ),
  'League\\CommonMark\\Output\\RenderedContentInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'RenderedContentInterface',
    'namespace' => 'League\\CommonMark\\Output',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Output\\RenderedContentInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\BlockContinueParserInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'BlockContinueParserInterface',
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Parser\\Block\\BlockContinueParserInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\BlockContinueParserWithInlinesInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'BlockContinueParserWithInlinesInterface',
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Parser\\Block\\BlockContinueParserWithInlinesInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\Block\\BlockStartParserInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'BlockStartParserInterface',
    'namespace' => 'League\\CommonMark\\Parser\\Block',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Parser\\Block\\BlockStartParserInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\Inline\\InlineParserInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'InlineParserInterface',
    'namespace' => 'League\\CommonMark\\Parser\\Inline',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Parser\\Inline\\InlineParserInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\InlineParserEngineInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'InlineParserEngineInterface',
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Parser\\InlineParserEngineInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\MarkdownParserInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'MarkdownParserInterface',
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Parser\\MarkdownParserInterface',
    ),
  ),
  'League\\CommonMark\\Parser\\MarkdownParserStateInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'MarkdownParserStateInterface',
    'namespace' => 'League\\CommonMark\\Parser',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Parser\\MarkdownParserStateInterface',
    ),
  ),
  'League\\CommonMark\\Reference\\ReferenceInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ReferenceInterface',
    'namespace' => 'League\\CommonMark\\Reference',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Reference\\ReferenceInterface',
    ),
  ),
  'League\\CommonMark\\Reference\\ReferenceMapInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ReferenceMapInterface',
    'namespace' => 'League\\CommonMark\\Reference',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Reference\\ReferenceMapInterface',
    ),
  ),
  'League\\CommonMark\\Reference\\ReferenceableInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ReferenceableInterface',
    'namespace' => 'League\\CommonMark\\Reference',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Reference\\ReferenceableInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\ChildNodeRendererInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ChildNodeRendererInterface',
    'namespace' => 'League\\CommonMark\\Renderer',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Renderer\\ChildNodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\DocumentRendererInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DocumentRendererInterface',
    'namespace' => 'League\\CommonMark\\Renderer',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Renderer\\DocumentRendererInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\MarkdownRendererInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'MarkdownRendererInterface',
    'namespace' => 'League\\CommonMark\\Renderer',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Renderer\\MarkdownRendererInterface',
    ),
  ),
  'League\\CommonMark\\Renderer\\NodeRendererInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'NodeRendererInterface',
    'namespace' => 'League\\CommonMark\\Renderer',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Renderer\\NodeRendererInterface',
    ),
  ),
  'League\\CommonMark\\Xml\\XmlNodeRendererInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'XmlNodeRendererInterface',
    'namespace' => 'League\\CommonMark\\Xml',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\CommonMark\\Xml\\XmlNodeRendererInterface',
    ),
  ),
  'League\\Config\\ConfigurationAwareInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ConfigurationAwareInterface',
    'namespace' => 'League\\Config',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\Config\\ConfigurationAwareInterface',
    ),
  ),
  'League\\Config\\ConfigurationBuilderInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ConfigurationBuilderInterface',
    'namespace' => 'League\\Config',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\Config\\ConfigurationBuilderInterface',
    ),
  ),
  'League\\Config\\ConfigurationInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ConfigurationInterface',
    'namespace' => 'League\\Config',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\Config\\ConfigurationInterface',
    ),
  ),
  'League\\Config\\ConfigurationProviderInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ConfigurationProviderInterface',
    'namespace' => 'League\\Config',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\Config\\ConfigurationProviderInterface',
    ),
  ),
  'League\\Config\\Exception\\ConfigurationExceptionInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ConfigurationExceptionInterface',
    'namespace' => 'League\\Config\\Exception',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\Config\\Exception\\ConfigurationExceptionInterface',
    ),
  ),
  'League\\Config\\MutableConfigurationInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'MutableConfigurationInterface',
    'namespace' => 'League\\Config',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\Config\\MutableConfigurationInterface',
    ),
  ),
  'League\\Config\\SchemaBuilderInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'SchemaBuilderInterface',
    'namespace' => 'League\\Config',
    'extends' => 
    array (
      0 => 'GOFRM\\League\\Config\\SchemaBuilderInterface',
    ),
  ),
  'Nette\\Schema\\DynamicParameter' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DynamicParameter',
    'namespace' => 'Nette\\Schema',
    'extends' => 
    array (
      0 => 'GOFRM\\Nette\\Schema\\DynamicParameter',
    ),
  ),
  'Nette\\Schema\\Schema' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Schema',
    'namespace' => 'Nette\\Schema',
    'extends' => 
    array (
      0 => 'GOFRM\\Nette\\Schema\\Schema',
    ),
  ),
  'Nette\\HtmlStringable' => 
  array (
    'type' => 'interface',
    'interfacename' => 'HtmlStringable',
    'namespace' => 'Nette',
    'extends' => 
    array (
      0 => 'GOFRM\\Nette\\HtmlStringable',
    ),
  ),
  'Nette\\Localization\\Translator' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Translator',
    'namespace' => 'Nette\\Localization',
    'extends' => 
    array (
      0 => 'GOFRM\\Nette\\Localization\\Translator',
    ),
  ),
  'Nette\\Utils\\IHtmlString' => 
  array (
    'type' => 'interface',
    'interfacename' => 'IHtmlString',
    'namespace' => 'Nette\\Utils',
    'extends' => 
    array (
      0 => 'GOFRM\\Nette\\Utils\\IHtmlString',
    ),
  ),
  'Nette\\Localization\\ITranslator' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ITranslator',
    'namespace' => 'Nette\\Localization',
    'extends' => 
    array (
      0 => 'GOFRM\\Nette\\Localization\\ITranslator',
    ),
  ),
  'Psr\\EventDispatcher\\EventDispatcherInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'EventDispatcherInterface',
    'namespace' => 'Psr\\EventDispatcher',
    'extends' => 
    array (
      0 => 'GOFRM\\Psr\\EventDispatcher\\EventDispatcherInterface',
    ),
  ),
  'Psr\\EventDispatcher\\ListenerProviderInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ListenerProviderInterface',
    'namespace' => 'Psr\\EventDispatcher',
    'extends' => 
    array (
      0 => 'GOFRM\\Psr\\EventDispatcher\\ListenerProviderInterface',
    ),
  ),
  'Psr\\EventDispatcher\\StoppableEventInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'StoppableEventInterface',
    'namespace' => 'Psr\\EventDispatcher',
    'extends' => 
    array (
      0 => 'GOFRM\\Psr\\EventDispatcher\\StoppableEventInterface',
    ),
  ),
  'Nette\\Schema\\Kind' => 
  array (
    'type' => 'enum',
    'enumname' => 'Kind',
    'namespace' => 'Nette\\Schema',
    'concrete' => 'GOFRM\\Nette\\Schema\\Kind',
  ),
  'Nette\\Schema\\MergeMode' => 
  array (
    'type' => 'enum',
    'enumname' => 'MergeMode',
    'namespace' => 'Nette\\Schema',
    'concrete' => 'GOFRM\\Nette\\Schema\\MergeMode',
  ),
);

        public function __construct()
        {
            $this->includeFilePath = __DIR__ . '/autoload_alias.php';
        }

        /**
         * @param string $class
         */
        public function autoload($class): void
        {
            if (!isset($this->autoloadAliases[$class])) {
                return;
            }
            switch ($this->autoloadAliases[$class]['type']) {
                case 'class':
                        $this->load(
                            $this->classTemplate(
                                $this->autoloadAliases[$class]
                            )
                        );
                    break;
                case 'interface':
                    $this->load(
                        $this->interfaceTemplate(
                            $this->autoloadAliases[$class]
                        )
                    );
                    break;
                case 'trait':
                    $this->load(
                        $this->traitTemplate(
                            $this->autoloadAliases[$class]
                        )
                    );
                    break;
                case 'enum':
                    // Enums are final so cannot be aliased with an `extends` shim like classes are; `class_alias()`
                    // makes the original name a true alias of the renamed enum, preserving case identity (`===`),
                    // `match` arms, `::cases()`, `::from()` and `instanceof` the enum itself. Unlike the class shim,
                    // the alias does not implement the enum's original interface names, so `instanceof` against an
                    // original interface name is false. Enums require PHP 8.1, but this only executes when an enum
                    // is autoloaded by its original name, i.e. on a runtime already using enums.
                    \class_alias(
                        $this->autoloadAliases[$class]['concrete'],
                        $class
                    );
                    break;
                default:
                    // Never.
                    break;
            }
        }

        private function load(string $includeFile): void
        {
            file_put_contents($this->includeFilePath, $includeFile);
            include $this->includeFilePath;
            file_exists($this->includeFilePath) && unlink($this->includeFilePath);
        }

        /**
         * @param ClassAliasArray $class
         */
        private function classTemplate(array $class): string
        {
            $abstract = $class['isabstract'] ? 'abstract ' : '';
            $classname = $class['classname'];
            if (isset($class['namespace'])) {
                $namespace = "namespace {$class['namespace']};";
                $extends = '\\' . $class['extends'];
                $implements = empty($class['implements']) ? ''
                : ' implements \\' . implode(', \\', $class['implements']);
            } else {
                $namespace = '';
                $extends = $class['extends'];
                $implements = !empty($class['implements']) ? ''
                : ' implements ' . implode(', ', $class['implements']);
            }
            return <<<EOD
                <?php
                $namespace
                $abstract class $classname extends $extends $implements {}
                EOD;
        }

        /**
         * @param InterfaceAliasArray $interface
         */
        private function interfaceTemplate(array $interface): string
        {
            $interfacename = $interface['interfacename'];
            $namespace = isset($interface['namespace'])
            ? "namespace {$interface['namespace']};" : '';
            $extends = isset($interface['namespace'])
            ? '\\' . implode('\\ ,', $interface['extends'])
            : implode(', ', $interface['extends']);
            return <<<EOD
                <?php
                $namespace
                interface $interfacename extends $extends {}
                EOD;
        }

        /**
         * @param TraitAliasArray $trait
         */
        private function traitTemplate(array $trait): string
        {
            $traitname = $trait['traitname'];
            $namespace = isset($trait['namespace'])
            ? "namespace {$trait['namespace']};" : '';
            $uses = isset($trait['namespace'])
            ? '\\' . implode(';' . PHP_EOL . '    use \\', $trait['use'])
            : implode(';' . PHP_EOL . '    use ', $trait['use']);
            return <<<EOD
                <?php
                $namespace
                trait $traitname { 
                    use $uses; 
                }
                EOD;
        }
    }

    spl_autoload_register([ new AliasAutoloader(), 'autoload' ]);
}
