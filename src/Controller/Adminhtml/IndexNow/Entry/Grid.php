<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Controller\Adminhtml\IndexNow\Entry;

use Infrangible\AiVisibility\Traits\IndexNowEntry;

/**
 * Updates the list of the entries of the IndexNow queue.
 */
class Grid extends \Infrangible\BackendWidget\Controller\Backend\Object\Grid
{
    use IndexNowEntry;
}
