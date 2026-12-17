<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Model\FieldResolver\Product;

use Magebit\McpCatalogTools\Api\ProductFieldResolverInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\Entity\Attribute;
use Magento\Eav\Model\Entity\Attribute\Source\SourceInterface;
use Magento\Eav\Model\Entity\Attribute\Source\SpecificSourceInterface;
use Magento\Framework\Api\AttributeInterface;

/**
 * Custom-attributes slice — EAV values keyed by attribute code, plus store-view
 * attribute labels and option labels for select/multiselect values. Attributes
 * already surfaced by dedicated resolvers (price, status, weight, etc.) are
 * filtered out to avoid duplicating data in the response.
 */
class CustomAttributesResolver implements ProductFieldResolverInterface
{
    public const KEY = 'custom_attributes';

    /**
     * Attribute codes already covered by dedicated resolvers. Kept out of the
     * `custom_attributes` map so consumers see each value in exactly one place.
     *
     * @var array<int, string>
     */
    private const COVERED_CODES = [
        'price',
        'special_price',
        'tax_class_id',
        'status',
        'visibility',
        'weight',
        'name',
        'sku',
    ];

    /**
     * @param Config $eavConfig
     */
    public function __construct(
        private readonly Config $eavConfig
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return self::KEY;
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return 90;
    }

    /**
     * @inheritDoc
     */
    public function resolve(ProductInterface $product, array $args): array
    {
        unset($args);
        $attributes = $product->getCustomAttributes();
        if ($attributes === null) {
            return ['custom_attributes' => [], 'attribute_labels' => [], 'value_labels' => []];
        }

        $map = [];
        $attributeLabels = [];
        $valueLabels = [];
        foreach ($attributes as $attribute) {
            if (!$attribute instanceof AttributeInterface) {
                continue;
            }
            $code = (string) $attribute->getAttributeCode();
            if ($code === '' || in_array($code, self::COVERED_CODES, true)) {
                continue;
            }
            $value = $attribute->getValue();
            $map[$code] = $value;

            $eavAttribute = $this->eavConfig->getAttribute(Product::ENTITY, $code);
            if (!$eavAttribute instanceof Attribute) {
                continue;
            }
            $attributeLabels[$code] = (string) $eavAttribute->getStoreLabel();
            // Entity-specific sources (e.g. layout update files) need product context; their raw value is readable.
            if ($eavAttribute->usesSource() && (is_int($value) || (is_string($value) && $value !== ''))
                && !$eavAttribute->getSource() instanceof SpecificSourceInterface
            ) {
                $valueLabels[$code] = $this->optionLabels(
                    $eavAttribute->getSource(),
                    (string) $value,
                    $eavAttribute->getFrontendInput() === 'multiselect'
                );
            }
        }

        return ['custom_attributes' => $map, 'attribute_labels' => $attributeLabels, 'value_labels' => $valueLabels];
    }

    /**
     * Labels of the selected option(s), matched like Magento's GraphQL `selected_options`.
     * getAllOptions() is cached per attribute, so a product list costs one query per attribute.
     * A multiselect always returns an array, even with one or no matching option.
     *
     * @param SourceInterface $source
     * @param string $value
     * @param bool $isMultiselect
     * @return string|array<int, string>|null
     */
    private function optionLabels(SourceInterface $source, string $value, bool $isMultiselect): string|array|null
    {
        $selected = explode(',', $value);
        $labels = [];
        foreach ($source->getAllOptions() as $option) {
            if (is_array($option) && is_scalar($option['value'] ?? null)
                && in_array((string) $option['value'], $selected, true)
            ) {
                $label = $option['label'] ?? '';
                $labels[] = is_scalar($label) || $label instanceof \Stringable ? (string) $label : '';
            }
        }

        return $isMultiselect ? $labels : ($labels[0] ?? null);
    }
}
