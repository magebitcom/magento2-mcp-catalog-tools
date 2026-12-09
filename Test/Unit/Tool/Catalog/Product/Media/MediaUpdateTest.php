<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Tool\Catalog\Product\Media;

use Magebit\McpCatalogTools\Model\EntityFinder;
use Magebit\McpCatalogTools\Model\Media\MediaGalleryEntryBuilder;
use Magebit\McpCatalogTools\Tool\Catalog\Product\Media\MediaUpdate;
use Magento\Catalog\Api\Data\ProductAttributeMediaGalleryEntryInterface;
use Magento\Catalog\Api\Data\ProductAttributeMediaGalleryEntryInterfaceFactory;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductAttributeMediaGalleryManagementInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MediaUpdateTest extends TestCase
{
    /** @var ProductAttributeMediaGalleryEntryInterface&MockObject */
    private ProductAttributeMediaGalleryEntryInterface $entry;

    /** @var ProductAttributeMediaGalleryManagementInterface&MockObject */
    private ProductAttributeMediaGalleryManagementInterface $galleryManagement;

    private MediaUpdate $tool;

    protected function setUp(): void
    {
        $this->entry = $this->createMock(ProductAttributeMediaGalleryEntryInterface::class);
        $this->entry->method('getId')->willReturn(7);
        $this->entry->method('getFile')->willReturn('/a/b/image.png');
        $this->entry->method('getTypes')->willReturn([]);

        $product = $this->createMock(ProductInterface::class);
        $product->method('getSku')->willReturn('SKU');
        $product->method('getMediaGalleryEntries')->willReturn([$this->entry]);
        $entityFinder = $this->createMock(EntityFinder::class);
        $entityFinder->method('productFrom')->willReturn($product);

        $this->galleryManagement = $this->createMock(ProductAttributeMediaGalleryManagementInterface::class);
        $this->tool = new MediaUpdate(
            $entityFinder,
            new MediaGalleryEntryBuilder($this->createMock(ProductAttributeMediaGalleryEntryInterfaceFactory::class)),
            $this->galleryManagement
        );
    }

    public function testUpdatesEntryWithoutFileContentSoTheFileIsKept(): void
    {
        $this->entry->expects($this->never())->method('setContent');
        $this->entry->expects($this->once())->method('setLabel')->with('New label');
        // Only the read-back after saving may use get(): its entry carries base64 `content`,
        // which update() would treat as a new upload and save under a new file name.
        $this->galleryManagement->expects($this->once())->method('get')->willReturn($this->entry);
        $this->galleryManagement->expects($this->once())->method('update')
            ->with('SKU', $this->identicalTo($this->entry));

        $this->tool->execute(['sku' => 'SKU', 'entry_id' => 7, 'label' => 'New label']);
    }

    public function testRejectsUnknownEntryWithoutSaving(): void
    {
        $this->galleryManagement->expects($this->never())->method('update');
        $this->expectException(NoSuchEntityException::class);

        $this->tool->execute(['sku' => 'SKU', 'entry_id' => 8, 'label' => 'New label']);
    }
}
