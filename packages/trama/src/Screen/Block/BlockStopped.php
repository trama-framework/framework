<?php

declare(strict_types=1);

namespace Trama\Screen\Block;

use RuntimeException;

/**
 * Thrown inside a block that was sent elsewhere: by a middleware of its page,
 * or because its session ended. The block has already told the browser where
 * to go, and draws nothing.
 *
 * @internal
 */
final class BlockStopped extends RuntimeException {}
