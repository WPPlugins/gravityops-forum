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

use GOFRM\League\CommonMark\Extension\DescriptionList\Node\DescriptionTerm;
use GOFRM\League\CommonMark\Node\Node;
use GOFRM\League\CommonMark\Renderer\ChildNodeRendererInterface;
use GOFRM\League\CommonMark\Renderer\NodeRendererInterface;
use GOFRM\League\CommonMark\Util\HtmlElement;

final class DescriptionTermRenderer implements NodeRendererInterface
{
    /**
     * @param DescriptionTerm $node
     *
     * {@inheritDoc}
     *
     * @psalm-suppress MoreSpecificImplementedParamType
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        DescriptionTerm::assertInstanceOf($node);

        return new HtmlElement('dt', $node->data->get('attributes'), $childRenderer->renderNodes($node->children()));
    }
}
