<?php

namespace App\Excavation\Stories;

use RuntimeException;

/**
 * A historic moment may only be published once a person has checked its
 * title and story against the facts and marked it verified.
 */
class UnverifiedMomentNotPublishable extends RuntimeException {}
