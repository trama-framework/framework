<?php

declare(strict_types=1);

namespace Trama\Data\Api;

/** 401. The session is missing, not valid or expired. */
final class UnauthenticatedException extends ApiException {}
