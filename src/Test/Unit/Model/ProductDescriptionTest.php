<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Test\Unit\Model;

use Infrangible\AiVisibility\Model\ProductDescription;
use Infrangible\AiVisibility\Model\Text;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the description of products from the observers of the event.
 */
class ProductDescriptionTest extends TestCase
{
    /**
     * Returns the description that an observer sets, as plain text.
     *
     * @param string|null $description the description of the observer, null without observer
     *
     * @return string
     */
    private function getDescription(?string $description): string
    {
        $product = $this->createStub(Product::class);

        $eventManager = $this->createMock(ManagerInterface::class);
        $eventManager->expects($this->once())->method('dispatch')->with(
            ProductDescription::EVENT,
            $this->callback(
                function (array $data) use ($product, $description): bool {
                    $transport = $data[ 'transport' ] ?? null;

                    if ($description !== null && $transport instanceof DataObject) {
                        $transport->setData('description', $description);
                    }

                    return ($data[ 'product' ] ?? null) === $product && $transport instanceof DataObject;
                }
            )
        );

        return (new ProductDescription($eventManager, new Text()))->get($product);
    }

    /**
     * The description of the observer, without tags and with single spaces; empty without observer.
     */
    public function testReturnsTheDescriptionOfTheObservers(): void
    {
        $this->assertSame('An original, 80 x 60 cm.', $this->getDescription("<p>An original,\n 80 x 60 cm.</p>"));
        $this->assertSame('', $this->getDescription(null));
    }
}
