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

namespace GOFRM\League\CommonMark\Extension\TableOfContents;

use GOFRM\League\CommonMark\Extension\TableOfContents\Node\TableOfContentsPlaceholder;
use GOFRM\League\CommonMark\Parser\Block\AbstractBlockContinueParser;
use GOFRM\League\CommonMark\Parser\Block\BlockContinue;
use GOFRM\League\CommonMark\Parser\Block\BlockContinueParserInterface;
use GOFRM\League\CommonMark\Parser\Block\BlockStart;
use GOFRM\League\CommonMark\Parser\Block\BlockStartParserInterface;
use GOFRM\League\CommonMark\Parser\Cursor;
use GOFRM\League\CommonMark\Parser\MarkdownParserStateInterface;
use GOFRM\League\Config\ConfigurationAwareInterface;
use GOFRM\League\Config\ConfigurationInterface;

final class TableOfContentsPlaceholderParser extends AbstractBlockContinueParser
{
    /** @psalm-readonly */
    private TableOfContentsPlaceholder $block;

    public function __construct()
    {
        $this->block = new TableOfContentsPlaceholder();
    }

    public function getBlock(): TableOfContentsPlaceholder
    {
        return $this->block;
    }

    public function tryContinue(Cursor $cursor, BlockContinueParserInterface $activeBlockParser): ?BlockContinue
    {
        return BlockContinue::none();
    }

    public static function blockStartParser(): BlockStartParserInterface
    {
        return new class () implements BlockStartParserInterface, ConfigurationAwareInterface {
            /** @psalm-readonly-allow-private-mutation */
            private ConfigurationInterface $config;

            public function tryStart(Cursor $cursor, MarkdownParserStateInterface $parserState): ?BlockStart
            {
                $placeholder = $this->config->get('table_of_contents/placeholder');
                if ($placeholder === null) {
                    return BlockStart::none();
                }

                // The placeholder must be the only thing on the line
                if ($cursor->matchInPlace('/\G' . \preg_quote($placeholder, '/') . '$/') === null) {
                    return BlockStart::none();
                }

                return BlockStart::of(new TableOfContentsPlaceholderParser())->at($cursor);
            }

            public function setConfiguration(ConfigurationInterface $configuration): void
            {
                $this->config = $configuration;
            }
        };
    }
}
