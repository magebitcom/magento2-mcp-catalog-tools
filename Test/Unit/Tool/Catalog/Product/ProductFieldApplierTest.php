<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Tool\Catalog\Product;

use Magebit\McpCatalogTools\Tool\Catalog\Product\ProductFieldApplier;
use Magento\Catalog\Api\Data\CategoryLinkInterface;
use Magento\Catalog\Api\Data\CategoryLinkInterfaceFactory;
use Magento\Catalog\Api\Data\ProductExtensionInterface;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProductFieldApplierTest extends TestCase
{
    public function testCategoryIdsReplaceTheLoadedLinksAndKeepTheirPositions(): void
    {
        $extension = $this->extensionWithOldLinks([[15, 3], [17, 5], [148, 1]]);

        $links = $this->applyCategoryIds($extension, [17, 200]);

        $this->assertSame([[17, 5], [200, 0]], $links);
    }

    public function testEmptyCategoryIdsRemoveEveryLink(): void
    {
        $extension = $this->extensionWithOldLinks([[15, 3], [17, 5]]);

        $this->assertSame([], $this->applyCategoryIds($extension, []));
    }

    public function testCategoryIdsAreAlsoSetOnTheProduct(): void
    {
        $product = $this->productMock();
        $product->method('getExtensionAttributes')->willReturn($this->extensionWithOldLinks([]));
        $product->expects($this->once())->method('setCategoryIds')->with([4, 9]);

        $this->applier()->applyCategoryIds($product, ['category_ids' => ['4', 9, 4, 0]]);
    }

    public function testOmittedCategoryIdsLeaveLinksUntouched(): void
    {
        $extension = $this->extensionMock();
        $extension->expects($this->never())->method('setCategoryLinks');
        $product = $this->productMock();
        $product->method('getExtensionAttributes')->willReturn($extension);
        $product->expects($this->never())->method('setCategoryIds');

        $this->applier()->applyCategoryIds($product, ['name' => 'x']);
    }

    /**
     * @param array<int, array{int, int}> $links [category id, position]
     */
    private function extensionWithOldLinks(array $links): ProductExtensionInterface
    {
        $old = [];
        foreach ($links as [$id, $position]) {
            $link = $this->createMock(CategoryLinkInterface::class);
            $link->method('getCategoryId')->willReturn((string) $id);
            $link->method('getPosition')->willReturn($position);
            $old[] = $link;
        }
        $extension = $this->extensionMock();
        $extension->method('getCategoryLinks')->willReturn($old);

        return $extension;
    }

    /**
     * @param int[] $ids
     * @return array<int, array{int, int}> the [category id, position] pairs set as the extension attribute
     */
    private function applyCategoryIds(ProductExtensionInterface $extension, array $ids): array
    {
        $set = null;
        $extension->method('setCategoryLinks')
            ->willReturnCallback(function (array $links) use (&$set, $extension) {
                $set = $links;
                return $extension;
            });
        $product = $this->productMock();
        $product->method('getExtensionAttributes')->willReturn($extension);

        $this->applier()->applyCategoryIds($product, ['category_ids' => $ids]);

        $this->assertIsArray($set);

        return array_map(
            fn (CategoryLinkInterface $l): array => [(int) $l->getCategoryId(), (int) $l->getPosition()],
            $set
        );
    }

    /**
     * The extension interface is generated from the extension attribute config, which a unit run
     * may or may not have loaded, so declare the category link accessors only when they are missing.
     *
     * @return ProductExtensionInterface&MockObject
     */
    private function extensionMock(): ProductExtensionInterface
    {
        $missing = array_values(array_filter(
            ['getCategoryLinks', 'setCategoryLinks'],
            fn (string $method): bool => !method_exists(ProductExtensionInterface::class, $method)
        ));
        $builder = $this->getMockBuilder(ProductExtensionInterface::class);
        if ($missing !== []) {
            $builder->addMethods($missing);
        }

        return $builder->getMock();
    }

    /**
     * `setCategoryIds()` is a magic setter on the product model.
     *
     * @return Product&MockObject
     */
    private function productMock(): Product
    {
        return $this->getMockBuilder(Product::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getExtensionAttributes', 'setExtensionAttributes'])
            ->addMethods(['setCategoryIds'])
            ->getMock();
    }

    private function applier(): ProductFieldApplier
    {
        $factory = $this->createMock(CategoryLinkInterfaceFactory::class);
        $factory->method('create')->willReturnCallback(function (): CategoryLinkInterface {
            return new class implements CategoryLinkInterface {
                private ?string $categoryId = null;
                private int $position = 0;

                public function getPosition()
                {
                    return $this->position;
                }

                public function setPosition($position)
                {
                    $this->position = (int) $position;
                    return $this;
                }

                public function getCategoryId()
                {
                    return $this->categoryId;
                }

                public function setCategoryId($categoryId)
                {
                    $this->categoryId = (string) $categoryId;
                    return $this;
                }

                public function getExtensionAttributes()
                {
                    return null;
                }

                public function setExtensionAttributes(
                    \Magento\Catalog\Api\Data\CategoryLinkExtensionInterface $extensionAttributes
                ) {
                    return $this;
                }
            };
        });

        return new ProductFieldApplier($factory);
    }
}
