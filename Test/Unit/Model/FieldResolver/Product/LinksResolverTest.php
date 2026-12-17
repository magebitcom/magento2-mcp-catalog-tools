<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Model\FieldResolver\Product;

use Magebit\McpCatalogTools\Model\FieldResolver\Product\LinksResolver;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\Data\ProductLinkInterface;
use PHPUnit\Framework\TestCase;

class LinksResolverTest extends TestCase
{
    public function testGroupsLinksByTypeAndReturnsStoredPosition(): void
    {
        $product = $this->createMock(ProductInterface::class);
        $product->method('getProductLinks')->willReturn([
            $this->link('related', 'R1', 3),
            $this->link('related', 'R2', null),
            $this->link('upsell', 'U1', 1),
        ]);

        $this->assertSame(
            ['links' => [
                'related' => [
                    ['linked_sku' => 'R1', 'linked_type' => 'simple', 'position' => 3],
                    ['linked_sku' => 'R2', 'linked_type' => 'simple', 'position' => null],
                ],
                'upsell' => [
                    ['linked_sku' => 'U1', 'linked_type' => 'simple', 'position' => 1],
                ],
            ]],
            (new LinksResolver())->resolve($product, [])
        );
    }

    private function link(string $type, string $sku, ?int $position): ProductLinkInterface
    {
        $link = $this->createMock(ProductLinkInterface::class);
        $link->method('getLinkType')->willReturn($type);
        $link->method('getLinkedProductSku')->willReturn($sku);
        $link->method('getLinkedProductType')->willReturn('simple');
        $link->method('getPosition')->willReturn($position);
        return $link;
    }
}
