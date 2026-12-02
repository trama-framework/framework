<?php

declare(strict_types=1);

namespace Trama\Data\Api;

/** 409. The record changed since it was read. */
final class ConflictException extends ApiException {}
