<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Tool\Catalog\Category;

use Magebit\McpCatalogTools\Model\StoreScope;
use Magebit\McpCatalogTools\Tool\Catalog\Category\CategoryCreate;
use Magebit\McpCatalogTools\Tool\Catalog\Category\CategoryFieldApplier;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Api\Data\CategoryInterfaceFactory;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class CategoryCreateTest extends TestCase
{
    public function testCreatesAtGlobalScope(): void
    {
        $calls = [];

        $category = $this->createMock(CategoryInterface::class);
        $category->method('getId')->willReturn(12);
        $category->method('getName')->willReturn('New');
        $category->method('getParentId')->willReturn(2);
        $category->method('getLevel')->willReturn(2);

        $factory = $this->createMock(CategoryInterfaceFactory::class);
        $factory->method('create')->willReturn($category);

        $repository = $this->createMock(CategoryRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('save')
            ->with($category)
            ->willReturnCallback(function (CategoryInterface $saved) use (&$calls) {
                $calls[] = 'save';
                return $saved;
            });

        $currentStore = $this->createMock(StoreInterface::class);
        $currentStore->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($currentStore);
        $storeManager->method('setCurrentStore')
            ->willReturnCallback(function ($store) use (&$calls): void {
                $calls[] = 'switch:' . (string) $store;
            });

        $tool = new CategoryCreate(
            $repository,
            $factory,
            $this->createMock(CategoryFieldApplier::class),
            new StoreScope($storeManager)
        );

        $tool->execute(['name' => 'New', 'parent_id' => 2]);

        $this->assertSame(['switch:0', 'save', 'switch:1'], $calls);
    }

    public function testDefaultsIsActiveToTrueWhenOmitted(): void
    {
        $this->assertSame(true, $this->argumentsReachingApplier(['name' => 'New', 'parent_id' => 2])['is_active']);
    }

    public function testKeepsExplicitIsActive(): void
    {
        $arguments = ['name' => 'New', 'parent_id' => 2, 'is_active' => false];

        $this->assertSame(false, $this->argumentsReachingApplier($arguments)['is_active']);
    }

    /**
     * @param array<string, mixed> $arguments
     * @return array<string, mixed>
     */
    private function argumentsReachingApplier(array $arguments): array
    {
        $category = $this->createMock(CategoryInterface::class);
        $factory = $this->createMock(CategoryInterfaceFactory::class);
        $factory->method('create')->willReturn($category);

        $repository = $this->createMock(CategoryRepositoryInterface::class);
        $repository->method('save')->willReturn($category);

        $currentStore = $this->createMock(StoreInterface::class);
        $currentStore->method('getId')->willReturn(0);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($currentStore);

        $seen = [];
        $applier = $this->createMock(CategoryFieldApplier::class);
        $applier->method('applyOptional')
            ->willReturnCallback(function (CategoryInterface $c, array $args) use (&$seen): void {
                $seen = $args;
            });

        $tool = new CategoryCreate($repository, $factory, $applier, new StoreScope($storeManager));
        $tool->execute($arguments);

        return $seen;
    }
}
