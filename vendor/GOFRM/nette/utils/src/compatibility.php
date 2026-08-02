<?php

declare (strict_types=1);
/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */
namespace GOFRM\Nette\Utils;

use GOFRM\Nette;
if (false) {
    /** @deprecated use GOFRM\Nette\HtmlStringable */
    interface IHtmlString extends Nette\HtmlStringable
    {
    }
} elseif (!interface_exists(IHtmlString::class)) {
    class_alias(\GOFRM\Nette\HtmlStringable::class, IHtmlString::class);
}
namespace GOFRM\Nette\Localization;

if (false) {
    /** @deprecated use GOFRM\Nette\Localization\Translator */
    interface ITranslator extends Translator
    {
    }
} elseif (!interface_exists(ITranslator::class)) {
    class_alias(Translator::class, ITranslator::class);
}