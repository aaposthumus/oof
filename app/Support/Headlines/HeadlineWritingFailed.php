<?php

namespace App\Support\Headlines;

use RuntimeException;

/**
 * Claude could not be asked for a headline: no key, or the API failed. The
 * message is meant for the editor. (A text that fails the check is not an
 * error: it is kept as rejected, see HeadlineWriter.)
 */
class HeadlineWritingFailed extends RuntimeException {}
