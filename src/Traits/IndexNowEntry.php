<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Traits;

/**
 * The settings of the pages of the IndexNow queue.
 */
trait IndexNowEntry
{
    /**
     * Returns the key of the module.
     *
     * @return string
     */
    protected function getModuleKey(): string
    {
        return 'Infrangible_AiVisibility';
    }

    /**
     * Returns the key of the ACL resource.
     *
     * @return string
     */
    protected function getResourceKey(): string
    {
        return 'indexnow_queue';
    }

    /**
     * Returns the key of the menu entry.
     *
     * @return string
     */
    protected function getMenuKey(): string
    {
        return 'indexnow_queue';
    }

    /**
     * Returns the title of the pages.
     *
     * @return string
     */
    protected function getTitle(): string
    {
        return __('AI Visibility > IndexNow Queue')->render();
    }

    /**
     * Returns the name of the model.
     *
     * @return string
     */
    protected function getObjectName(): string
    {
        return 'IndexNow_Entry';
    }

    /**
     * Returns the name of the request parameter with the ID of an entry.
     *
     * @return string|null
     */
    protected function getObjectField(): ?string
    {
        return 'entry_id';
    }

    /**
     * Entries are written by the module only.
     *
     * @return bool
     */
    protected function allowAdd(): bool
    {
        return false;
    }

    /**
     * Entries are written by the module only.
     *
     * @return bool
     */
    protected function allowEdit(): bool
    {
        return false;
    }

    /**
     * The grid shows all values of the entries.
     *
     * @return bool
     */
    protected function allowView(): bool
    {
        return false;
    }

    /**
     * Entries are deleted with the mass action.
     *
     * @return bool
     */
    protected function allowDelete(): bool
    {
        return false;
    }

    /**
     * Entries can be deleted, for example pending entries that should not be sent.
     *
     * @return bool
     */
    protected function allowMassDelete(): bool
    {
        return true;
    }

    /**
     * Returns the message for an entry that does not exist.
     *
     * @return string
     */
    protected function getObjectNotFoundMessage(): string
    {
        return __('The entry does not exist anymore.')->render();
    }

    /**
     * Returns the message after the entries were deleted.
     *
     * @return string
     */
    protected function getObjectsDeletedMessage(): string
    {
        return __('Deleted entries: %1', '%d')->render();
    }
}
