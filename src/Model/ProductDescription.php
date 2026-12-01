<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model;

use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;

/**
 * The description of a product without meta description, short description and description, from other modules.
 *
 * Dispatches the event "infrangible_aivisibility_product_description" with the product ("product") and a transport
 * object ("transport") whose "description" an observer sets, for example from a template of an SEO module.
 */
class ProductDescription
{
    /** The event that asks for the description. */
    public const EVENT = 'infrangible_aivisibility_product_description';

    /**
     * @param ManagerInterface $eventManager
     * @param Text $text
     */
    public function __construct(protected ManagerInterface $eventManager, protected Text $text)
    {
    }

    /**
     * Returns the description of the observers as plain text.
     *
     * @param Product $product
     *
     * @return string an empty text if no observer gives one
     */
    public function get(Product $product): string
    {
        $transport = new DataObject(['description' => '']);

        $this->eventManager->dispatch(self::EVENT, ['product' => $product, 'transport' => $transport]);

        return $this->text->summarize($transport->getData('description'), 0);
    }
}
