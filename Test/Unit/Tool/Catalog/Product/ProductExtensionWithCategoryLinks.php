<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Tool\Catalog\Product;

use Magento\Catalog\Api\Data\CategoryLinkInterface;
use Magento\Catalog\Api\Data\ProductExtensionInterface;

/**
 * Magento builds the extension interface from config, which a unit run may not have loaded.
 * This writes the category link methods out, so a test can mock them on every PHPUnit version.
 */
interface ProductExtensionWithCategoryLinks extends ProductExtensionInterface
{
    /**
     * @return CategoryLinkInterface[]|null
     */
    public function getCategoryLinks();

    /**
     * @param CategoryLinkInterface[] $categoryLinks
     * @return $this
     */
    public function setCategoryLinks($categoryLinks);
}
