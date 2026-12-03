<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Block\Adminhtml\IndexNow\Entry\Grid;

use FeWeDev\Base\Variables;
use Infrangible\AiVisibility\Model\IndexNow\PageNames;
use Infrangible\AiVisibility\Model\IndexNow\Queue;
use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;

/**
 * Shows the name of the product or category or the title of the CMS page of an entry, linked to its edit page.
 */
class Page extends AbstractRenderer
{
    /** The edit pages of the entity types and the name of their ID parameter. */
    private const EDIT_ROUTES = [
        Queue::ENTITY_PRODUCT  => ['catalog/product/edit', 'id'],
        Queue::ENTITY_CATEGORY => ['catalog/category/edit', 'id'],
        Queue::ENTITY_CMS_PAGE => ['cms/page/edit', 'page_id']
    ];

    /** @var array<string, array<int, string>>|null the names of the entries of the grid */
    private ?array $names = null;

    /**
     * @param Context $context
     * @param PageNames $pageNames
     * @param Variables $variables
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected PageNames $pageNames,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Renders the name of the entry, or "(deleted)" if the entity does not exist anymore.
     *
     * @param DataObject $row
     *
     * @return string
     * @throws LocalizedException
     */
    public function render(DataObject $row): string
    {
        $entityType = $this->variables->stringValueOrDefault($row->getData('entity_type'));
        $entityId = $this->variables->intValue($row->getData('entity_id'));

        $name = $this->getNames()[ $entityType ][ $entityId ] ?? null;

        if ($name === null) {
            return $this->_escaper->escapeHtml(__('(deleted)')->render());
        }

        if (! isset(self::EDIT_ROUTES[ $entityType ])) {
            return $this->_escaper->escapeHtml($name);
        }

        [$route, $parameter] = self::EDIT_ROUTES[ $entityType ];

        return sprintf(
            '<a href="%s" target="_blank">%s</a>',
            $this->_escaper->escapeUrl($this->getUrl($route, [$parameter => $entityId])),
            $this->_escaper->escapeHtml($name !== '' ? $name : (string)$entityId)
        );
    }

    /**
     * Returns the names of all entries of the grid, loaded once.
     *
     * @return array<string, array<int, string>>
     * @throws LocalizedException
     */
    private function getNames(): array
    {
        if ($this->names === null) {
            $entityIds = [];

            foreach ($this->getColumn()->getGrid()->getCollection() as $item) {
                if ($item instanceof DataObject) {
                    $entityIds[ $this->variables->stringValueOrDefault($item->getData('entity_type')) ][] =
                        $this->variables->intValue($item->getData('entity_id'));
                }
            }

            $this->names = $this->pageNames->getNames($entityIds);
        }

        return $this->names;
    }
}
