<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Tool\Catalog\Product;

use Magento\Catalog\Model\Product;

/**
 * Product model with the magic setCategoryIds() written out, so a test can mock it on every PHPUnit version.
 */
class ProductWithCategoryIds extends Product
{
    /**
     * @param array<int, int|string> $categoryIds
     * @return $this
     */
    public function setCategoryIds(array $categoryIds): self
    {
        return $this->setData('category_ids', $categoryIds);
    }
}
