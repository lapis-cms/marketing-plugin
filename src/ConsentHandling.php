<?php

declare(strict_types=1);

namespace Lapis\Marketing;

/**
 * How the marketing plugin gates cookie-based scripts on a page.
 */
enum ConsentHandling
{
    /** No cookie-consent plugin is active: emit scripts directly. */
    case None;

    /** Google tags use Consent Mode v2; other cookie-based tags wait in <template>. */
    case ConsentModeV2;

    /** Every cookie-based tag (including Google) waits in <template> until accepted. */
    case Strict;
}
