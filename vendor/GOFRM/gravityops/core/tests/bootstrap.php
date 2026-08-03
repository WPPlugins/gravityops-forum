<?php

/**
 * PHPUnit bootstrap for GravityOps Core.
 *
 * @package \GravityOps\Core
 */
define('ABSPATH', __DIR__ . '/stubs/');
define('DAY_IN_SECONDS', 86400);
require_once __DIR__ . '/stubs/class-wp-error.php';
require_once __DIR__ . '/stubs/class-testjsonresponse.php';
require_once __DIR__ . '/stubs/wordpress-stubs.php';
require_once __DIR__ . '/stubs/class-suitecore.php';
require_once dirname(__DIR__) . '/src/SuiteCore/Admin/DocsRenderer.php';
require_once dirname(__DIR__) . '/src/SuiteCore/Admin/ReviewPrompter.php';
require_once dirname(__DIR__) . '/src/SuiteCore/Admin/SurveyPrompter.php';