<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Tool\Catalog\Product;

use Magebit\Mcp\Model\Util\ResolverPipeline;
use Magebit\McpCatalogTools\Model\Search\ProductSearchCriteriaBuilder;
use Magebit\McpCatalogTools\Model\StoreScope;
use Magebit\McpCatalogTools\Tool\Catalog\Product\ProductList;
use Magento\Catalog\Api\Data\ProductSearchResultsInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProductListTest extends TestCase
{
    private ProductList $tool;

    protected function setUp(): void
    {
        $this->tool = new ProductList(
            $this->createMock(ProductRepositoryInterface::class),
            $this->createMock(ProductSearchCriteriaBuilder::class),
            $this->createMock(ResolverPipeline::class),
            new StoreScope($this->createMock(StoreManagerInterface::class)),
            []
        );
    }

    public function testSchemaDeclaresTypedFilterKeys(): void
    {
        $schema = $this->tool->getInputSchema();
        $this->assertIsArray($schema['properties']);
        $filters = $schema['properties']['filters'];
        $this->assertIsArray($filters);
        $this->assertTrue($filters['additionalProperties']);
        $props = $filters['properties'];
        $this->assertIsArray($props);

        $expected = [
            'sku' => ['string', 'array'],
            'name' => 'string',
            'status' => 'boolean',
            'visibility' => ['integer', 'array'],
            'type_id' => ['string', 'array'],
            'attribute_set_id' => ['integer', 'array'],
            'category_id' => ['integer', 'array'],
            'website_id' => ['integer', 'array'],
            'price_from' => 'number',
            'price_to' => 'number',
            'qty_from' => 'number',
            'qty_to' => 'number',
            'created_at_from' => 'string',
            'created_at_to' => 'string',
            'updated_at_from' => 'string',
            'updated_at_to' => 'string',
            'has_special_price' => 'boolean',
        ];
        $this->assertSame(array_keys($expected), array_keys($props));
        foreach ($expected as $key => $type) {
            $prop = $props[$key];
            $this->assertIsArray($prop);
            $this->assertSame($type, $prop['type'], $key);
            $this->assertNotEmpty($prop['description'], $key);
        }
    }

    public function testPriceSortListsAtDefaultScopeAndRestoresTheStoreView(): void
    {
        $calls = [];
        $tool = $this->buildToolRecordingCalls($calls);

        $tool->execute(['sort_by' => 'price']);

        $this->assertSame(['switch:0', 'getList', 'switch:1'], $calls);
    }

    /**
     * @dataProvider nonPriceSortProvider
     * @param array<string, mixed> $arguments
     */
    #[DataProvider('nonPriceSortProvider')]
    public function testOtherSortsKeepTheStoreView(array $arguments): void
    {
        $calls = [];
        $tool = $this->buildToolRecordingCalls($calls);

        $tool->execute($arguments);

        $this->assertSame(['getList'], $calls);
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function nonPriceSortProvider(): array
    {
        return [
            'no sort' => [[]],
            'name' => [['sort_by' => 'name']],
            'created_at' => [['sort_by' => 'created_at']],
        ];
    }

    public function testSortByDescriptionExplainsPriceSorting(): void
    {
        $schema = $this->tool->getInputSchema();
        $properties = $schema['properties'];
        $this->assertIsArray($properties);
        $sortBy = $properties['sort_by'];
        $this->assertIsArray($sortBy);
        $description = $sortBy['description'];
        $this->assertIsString($description);
        $this->assertStringContainsString('default-scope values', $description);
        $this->assertStringContainsString('special and tier prices are not used', $description);
    }

    /**
     * @param array<int, string> $calls
     */
    private function buildToolRecordingCalls(array &$calls): ProductList
    {
        $currentStore = $this->createMock(StoreInterface::class);
        $currentStore->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($currentStore);
        $storeManager->method('setCurrentStore')
            ->willReturnCallback(function ($store) use (&$calls): void {
                $calls[] = 'switch:' . (string) $store;
            });

        $criteria = $this->createStub(SearchCriteriaInterface::class);
        $searchBuilder = $this->createMock(ProductSearchCriteriaBuilder::class);
        $searchBuilder->method('build')->willReturn($criteria);

        $results = $this->createMock(ProductSearchResultsInterface::class);
        $results->method('getItems')->willReturn([]);
        $results->method('getTotalCount')->willReturn(0);
        $repository = $this->createMock(ProductRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('getList')
            ->with($criteria)
            ->willReturnCallback(function () use (&$calls, $results) {
                $calls[] = 'getList';
                return $results;
            });

        return new ProductList(
            $repository,
            $searchBuilder,
            $this->createMock(ResolverPipeline::class),
            new StoreScope($storeManager),
            []
        );
    }
}
