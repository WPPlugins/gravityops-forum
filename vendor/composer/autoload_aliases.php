<?php



namespace GOFRM {

    use BrianHenryIE\Strauss\Types\AutoloadAliasInterface;

    /**
     * @see AutoloadAliasInterface
     *
     * @phpstan-type ClassAliasArray array{'type':'class',isabstract:bool,classname:string,namespace?:string,extends:string,implements:array<string>}
     * @phpstan-type InterfaceAliasArray array{'type':'interface',interfacename:string,namespace?:string,extends:array<string>}
     * @phpstan-type TraitAliasArray array{'type':'trait',traitname:string,namespace?:string,use:array<string>}
     * @phpstan-type AutoloadAliasArray array<string,ClassAliasArray|InterfaceAliasArray|TraitAliasArray>
     */
    class AliasAutoloader
    {
        private string $includeFilePath;

        /**
         * @var AutoloadAliasArray
         */
        private array $autoloadAliases = array (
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
