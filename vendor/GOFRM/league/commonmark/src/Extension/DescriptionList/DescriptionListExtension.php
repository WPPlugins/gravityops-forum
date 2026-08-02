<?php

declare(strict_types=1);

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace GOFRM\League\CommonMark\Extension\DescriptionList;

use GOFRM\League\CommonMark\Environment\EnvironmentBuilderInterface;
use GOFRM\League\CommonMark\Event\DocumentParsedEvent;
use GOFRM\League\CommonMark\Extension\DescriptionList\Event\ConsecutiveDescriptionListMerger;
use GOFRM\League\CommonMark\Extension\DescriptionList\Event\LooseDescriptionHandler;
use GOFRM\League\CommonMark\Extension\DescriptionList\Node\Description;
use GOFRM\League\CommonMark\Extension\DescriptionList\Node\DescriptionList;
use GOFRM\League\CommonMark\Extension\DescriptionList\Node\DescriptionTerm;
use GOFRM\League\CommonMark\Extension\DescriptionList\Parser\DescriptionStartParser;
use GOFRM\League\CommonMark\Extension\DescriptionList\Renderer\DescriptionListRenderer;
use GOFRM\League\CommonMark\Extension\DescriptionList\Renderer\DescriptionRenderer;
use GOFRM\League\CommonMark\Extension\DescriptionList\Renderer\DescriptionTermRenderer;
use GOFRM\League\CommonMark\Extension\ExtensionInterface;

final class DescriptionListExtension implements ExtensionInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addBlockStartParser(new DescriptionStartParser());

        $environment->addEventListener(DocumentParsedEvent::class, new LooseDescriptionHandler(), 1001);
        $environment->addEventListener(DocumentParsedEvent::class, new ConsecutiveDescriptionListMerger(), 1000);

        $environment->addRenderer(DescriptionList::class, new DescriptionListRenderer());
        $environment->addRenderer(DescriptionTerm::class, new DescriptionTermRenderer());
        $environment->addRenderer(Description::class, new DescriptionRenderer());
    }
}
