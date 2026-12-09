<?php

declare(strict_types=1);

namespace Trama;

use LogicException;

/**
 * A choice of a configuration was given a value that makes no sense. Trama
 * says, where it reads the configuration, which class wrote it.
 */
final class ConfigException extends LogicException {}
