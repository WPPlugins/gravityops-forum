<?php

/*
 * This file is part of the league/commonmark package.
 *
 * (c) Colin O'Dell <colinodell@gmail.com>
 * (c) Rezo Zero / Ambroise Maupate
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace GOFRM\League\CommonMark\Extension\Footnote\Event;

use GOFRM\League\CommonMark\Event\DocumentParsedEvent;
use GOFRM\League\CommonMark\Extension\Footnote\Node\Footnote;
use GOFRM\League\CommonMark\Extension\Footnote\Node\FootnoteBackref;
use GOFRM\League\CommonMark\Extension\Footnote\Node\FootnoteRef;
use GOFRM\League\CommonMark\Node\Block\Paragraph;
use GOFRM\League\CommonMark\Node\Inline\Text;
use GOFRM\League\CommonMark\Reference\Reference;
use GOFRM\League\Config\ConfigurationAwareInterface;
use GOFRM\League\Config\ConfigurationInterface;

final class AnonymousFootnotesListener implements ConfigurationAwareInterface
{
    private ConfigurationInterface $config;

    public function onDocumentParsed(DocumentParsedEvent $event): void
    {
        $document = $event->getDocument();
        foreach ($document->iterator() as $node) {
            if (! $node instanceof FootnoteRef || ($text = $node->getContent()) === null) {
                continue;
            }

            // Anonymous footnote needs to create a footnote from its content
            $existingReference = $node->getReference();
            $newReference      = new Reference(
                $existingReference->getLabel(),
                '#' . $this->config->get('footnote/ref_id_prefix') . $existingReference->getLabel(),
                $existingReference->getTitle()
            );

            $paragraph = new Paragraph();
            $paragraph->appendChild(new Text($text));
            $paragraph->appendChild(new FootnoteBackref($newReference));

            $footnote = new Footnote($newReference);
            $footnote->appendChild($paragraph);

            $document->appendChild($footnote);
        }
    }

    public function setConfiguration(ConfigurationInterface $configuration): void
    {
        $this->config = $configuration;
    }
}
