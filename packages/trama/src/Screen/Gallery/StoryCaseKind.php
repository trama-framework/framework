<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

/**
 * What a case of a story shows: the gallery draws each kind with the
 * component a panel draws it with.
 *
 * @internal
 */
enum StoryCaseKind
{
    case Field;
    case Table;
    case Display;
    case Layout;
    case EmptyBlock;
    case FailedBlock;
    case Form;
    case Notification;
    case ActionModal;
    case ActionsBlock;
    case PageOver;
}
