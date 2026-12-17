<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Model\FieldResolver\Product;

use Magebit\McpCatalogTools\Model\FieldResolver\Product\CustomAttributesResolver;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Attribute\Source\AbstractLayoutUpdate;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;
use Magento\Eav\Model\Entity\Attribute\Source\Table;
use Magento\Framework\Api\AttributeValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CustomAttributesResolverTest extends TestCase
{
    /**
     * @dataProvider attributeValues
     * @param class-string<AbstractSource> $sourceClass
     * @param array<string, mixed> $expectedValueLabels
     * @param string $frontendInput
     */
    #[DataProvider('attributeValues')]
    public function testAddsLabelsWithoutChangingRawValues(
        mixed $value,
        bool $usesSource,
        string $sourceClass,
        bool $expectsLookup,
        array $expectedValueLabels,
        string $frontendInput
    ): void {
        $source = $this->createMock($sourceClass);
        if ($expectsLookup) {
            $source->expects($this->once())->method('getAllOptions')->willReturn([
                ['value' => '', 'label' => ' '],
                ['value' => 0, 'label' => 'No'],
                ['value' => '5519', 'label' => 'Black'],
                ['value' => '5520', 'label' => 'White'],
            ]);
        } else {
            $source->expects($this->never())->method('getAllOptions');
        }
        $eavAttribute = $this->createMock(Attribute::class);
        $eavAttribute->method('getStoreLabel')->willReturn('Color');
        $eavAttribute->method('usesSource')->willReturn($usesSource);
        $eavAttribute->method('getSource')->willReturn($source);
        $eavAttribute->method('getFrontendInput')->willReturn($frontendInput);
        $eavConfig = $this->createMock(Config::class);
        $eavConfig->method('getAttribute')->willReturn($eavAttribute);

        $product = $this->createMock(ProductInterface::class);
        $product->method('getCustomAttributes')->willReturn([
            new AttributeValue(['attribute_code' => 'color', 'value' => $value]),
            new AttributeValue(['attribute_code' => 'price', 'value' => '10.00']),
        ]);

        $this->assertSame(
            [
                'custom_attributes' => ['color' => $value],
                'attribute_labels' => ['color' => 'Color'],
                'value_labels' => $expectedValueLabels,
            ],
            (new CustomAttributesResolver($eavConfig))->resolve($product, [])
        );
    }

    /**
     * @return array<string, array{mixed, bool, class-string<AbstractSource>, bool, array<string, mixed>, string}>
     */
    public static function attributeValues(): array
    {
        return [
            'select' => ['5519', true, Table::class, true, ['color' => 'Black'], 'select'],
            'multiselect' => ['5519,5520', true, Table::class, true, ['color' => ['Black', 'White']], 'multiselect'],
            'multiselect with one value' => ['5519', true, Table::class, true, ['color' => ['Black']], 'multiselect'],
            'multiselect with unknown value' => ['999999', true, Table::class, true, ['color' => []], 'multiselect'],
            'zero option' => [0, true, Table::class, true, ['color' => 'No'], 'select'],
            'unknown option' => ['999999', true, Table::class, true, ['color' => null], 'select'],
            'text' => ['Free text', false, Table::class, false, [], 'text'],
            'empty' => ['', true, Table::class, false, [], 'select'],
            'null' => [null, true, Table::class, false, [], 'select'],
            'entity-specific source' => ['Foo.xml', true, AbstractLayoutUpdate::class, false, [], 'select'],
        ];
    }
}
