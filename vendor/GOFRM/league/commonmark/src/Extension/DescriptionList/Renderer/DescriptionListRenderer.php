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

namespace GOFRM\League\CommonMark\Extension\DescriptionList\Renderer;

use GOFRM\League\CommonMark\Extension\DescriptionList\Node\DescriptionList;
use GOFRM\League\CommonMark\Node\Node;
use GOFRM\League\CommonMark\Renderer\ChildNodeRendererInterface;
use GOFRM\League\CommonMark\Renderer\NodeRendererInterface;
use GOFRM\League\CommonMark\Util\HtmlElement;

final class DescriptionListRenderer implements NodeRendererInterface
{
    /**
     * @param DescriptionList $node
     *
     * {@inheritDoc}
     *
     * @psalm-suppress MoreSpecificImplementedParamType
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): HtmlElement
    {
        DescriptionList::assertInstanceOf($node);

        $separator = $childRenderer->getBlockSeparator();

        return new HtmlElement('dl', $node->data->get('attributes'), $separator . $childRenderer->renderNodes($node->children()) . $separator);
    }
}
