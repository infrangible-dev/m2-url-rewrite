<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Task\Cron;

use Infrangible\Task\Cron\Base;
use Infrangible\UrlRewrite\Traits\Task;

/**
 * The cron job task_url_rewrite_cleanup, which deletes unused redirects.
 */
class Cleanup extends Base
{
    use Task;
}
