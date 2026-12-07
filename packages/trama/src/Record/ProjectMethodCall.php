<?php

declare(strict_types=1);

namespace Trama\Record;

/**
 * A method of a block that Trama did not define, as it was called: its name
 * only. Its arguments are never kept: they may be what a person typed.
 */
final readonly class ProjectMethodCall extends BlockCall {}
