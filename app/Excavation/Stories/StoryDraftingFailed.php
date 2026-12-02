<?php

namespace App\Excavation\Stories;

use RuntimeException;

/**
 * Claude gave no usable draft: no key, a sensitive moment, an API error, a
 * refusal or an answer that is not a title and a story. The message is
 * meant for the reviewer.
 */
class StoryDraftingFailed extends RuntimeException {}
