<?php

declare(strict_types=1);

namespace Trama\Screen\Icon;

use Composer\InstalledVersions;

/**
 * The icons Trama ships: every icon of Heroicons, by its name.
 *
 * This file is written by bin/icons.php from the icons that are installed.
 * It is never edited by hand.
 */
enum Icon: string implements IconSet
{
    case AcademicCap = 'academic-cap';

    case AdjustmentsHorizontal = 'adjustments-horizontal';

    case AdjustmentsVertical = 'adjustments-vertical';

    case ArchiveBox = 'archive-box';

    case ArchiveBoxArrowDown = 'archive-box-arrow-down';

    case ArchiveBoxXMark = 'archive-box-x-mark';

    case ArrowDown = 'arrow-down';

    case ArrowDownCircle = 'arrow-down-circle';

    case ArrowDownLeft = 'arrow-down-left';

    case ArrowDownOnSquare = 'arrow-down-on-square';

    case ArrowDownOnSquareStack = 'arrow-down-on-square-stack';

    case ArrowDownRight = 'arrow-down-right';

    case ArrowDownTray = 'arrow-down-tray';

    case ArrowLeft = 'arrow-left';

    case ArrowLeftCircle = 'arrow-left-circle';

    case ArrowLeftEndOnRectangle = 'arrow-left-end-on-rectangle';

    case ArrowLeftStartOnRectangle = 'arrow-left-start-on-rectangle';

    case ArrowLongDown = 'arrow-long-down';

    case ArrowLongLeft = 'arrow-long-left';

    case ArrowLongRight = 'arrow-long-right';

    case ArrowLongUp = 'arrow-long-up';

    case ArrowPath = 'arrow-path';

    case ArrowPathRoundedSquare = 'arrow-path-rounded-square';

    case ArrowRight = 'arrow-right';

    case ArrowRightCircle = 'arrow-right-circle';

    case ArrowRightEndOnRectangle = 'arrow-right-end-on-rectangle';

    case ArrowRightStartOnRectangle = 'arrow-right-start-on-rectangle';

    case ArrowTopRightOnSquare = 'arrow-top-right-on-square';

    case ArrowTrendingDown = 'arrow-trending-down';

    case ArrowTrendingUp = 'arrow-trending-up';

    case ArrowTurnDownLeft = 'arrow-turn-down-left';

    case ArrowTurnDownRight = 'arrow-turn-down-right';

    case ArrowTurnLeftDown = 'arrow-turn-left-down';

    case ArrowTurnLeftUp = 'arrow-turn-left-up';

    case ArrowTurnRightDown = 'arrow-turn-right-down';

    case ArrowTurnRightUp = 'arrow-turn-right-up';

    case ArrowTurnUpLeft = 'arrow-turn-up-left';

    case ArrowTurnUpRight = 'arrow-turn-up-right';

    case ArrowUp = 'arrow-up';

    case ArrowUpCircle = 'arrow-up-circle';

    case ArrowUpLeft = 'arrow-up-left';

    case ArrowUpOnSquare = 'arrow-up-on-square';

    case ArrowUpOnSquareStack = 'arrow-up-on-square-stack';

    case ArrowUpRight = 'arrow-up-right';

    case ArrowUpTray = 'arrow-up-tray';

    case ArrowUturnDown = 'arrow-uturn-down';

    case ArrowUturnLeft = 'arrow-uturn-left';

    case ArrowUturnRight = 'arrow-uturn-right';

    case ArrowUturnUp = 'arrow-uturn-up';

    case ArrowsPointingIn = 'arrows-pointing-in';

    case ArrowsPointingOut = 'arrows-pointing-out';

    case ArrowsRightLeft = 'arrows-right-left';

    case ArrowsUpDown = 'arrows-up-down';

    case AtSymbol = 'at-symbol';

    case Backspace = 'backspace';

    case Backward = 'backward';

    case Banknotes = 'banknotes';

    case Bars2 = 'bars-2';

    case Bars3 = 'bars-3';

    case Bars3BottomLeft = 'bars-3-bottom-left';

    case Bars3BottomRight = 'bars-3-bottom-right';

    case Bars3CenterLeft = 'bars-3-center-left';

    case Bars4 = 'bars-4';

    case BarsArrowDown = 'bars-arrow-down';

    case BarsArrowUp = 'bars-arrow-up';

    case Battery0 = 'battery-0';

    case Battery100 = 'battery-100';

    case Battery50 = 'battery-50';

    case Beaker = 'beaker';

    case Bell = 'bell';

    case BellAlert = 'bell-alert';

    case BellSlash = 'bell-slash';

    case BellSnooze = 'bell-snooze';

    case Bold = 'bold';

    case Bolt = 'bolt';

    case BoltSlash = 'bolt-slash';

    case BookOpen = 'book-open';

    case Bookmark = 'bookmark';

    case BookmarkSlash = 'bookmark-slash';

    case BookmarkSquare = 'bookmark-square';

    case Briefcase = 'briefcase';

    case BugAnt = 'bug-ant';

    case BuildingLibrary = 'building-library';

    case BuildingOffice = 'building-office';

    case BuildingOffice2 = 'building-office-2';

    case BuildingStorefront = 'building-storefront';

    case Cake = 'cake';

    case Calculator = 'calculator';

    case Calendar = 'calendar';

    case CalendarDateRange = 'calendar-date-range';

    case CalendarDays = 'calendar-days';

    case Camera = 'camera';

    case ChartBar = 'chart-bar';

    case ChartBarSquare = 'chart-bar-square';

    case ChartPie = 'chart-pie';

    case ChatBubbleBottomCenter = 'chat-bubble-bottom-center';

    case ChatBubbleBottomCenterText = 'chat-bubble-bottom-center-text';

    case ChatBubbleLeft = 'chat-bubble-left';

    case ChatBubbleLeftEllipsis = 'chat-bubble-left-ellipsis';

    case ChatBubbleLeftRight = 'chat-bubble-left-right';

    case ChatBubbleOvalLeft = 'chat-bubble-oval-left';

    case ChatBubbleOvalLeftEllipsis = 'chat-bubble-oval-left-ellipsis';

    case Check = 'check';

    case CheckBadge = 'check-badge';

    case CheckCircle = 'check-circle';

    case ChevronDoubleDown = 'chevron-double-down';

    case ChevronDoubleLeft = 'chevron-double-left';

    case ChevronDoubleRight = 'chevron-double-right';

    case ChevronDoubleUp = 'chevron-double-up';

    case ChevronDown = 'chevron-down';

    case ChevronLeft = 'chevron-left';

    case ChevronRight = 'chevron-right';

    case ChevronUp = 'chevron-up';

    case ChevronUpDown = 'chevron-up-down';

    case CircleStack = 'circle-stack';

    case Clipboard = 'clipboard';

    case ClipboardDocument = 'clipboard-document';

    case ClipboardDocumentCheck = 'clipboard-document-check';

    case ClipboardDocumentList = 'clipboard-document-list';

    case Clock = 'clock';

    case Cloud = 'cloud';

    case CloudArrowDown = 'cloud-arrow-down';

    case CloudArrowUp = 'cloud-arrow-up';

    case CodeBracket = 'code-bracket';

    case CodeBracketSquare = 'code-bracket-square';

    case Cog = 'cog';

    case Cog6Tooth = 'cog-6-tooth';

    case Cog8Tooth = 'cog-8-tooth';

    case CommandLine = 'command-line';

    case ComputerDesktop = 'computer-desktop';

    case CpuChip = 'cpu-chip';

    case CreditCard = 'credit-card';

    case Cube = 'cube';

    case CubeTransparent = 'cube-transparent';

    case CurrencyBangladeshi = 'currency-bangladeshi';

    case CurrencyDollar = 'currency-dollar';

    case CurrencyEuro = 'currency-euro';

    case CurrencyPound = 'currency-pound';

    case CurrencyRupee = 'currency-rupee';

    case CurrencyYen = 'currency-yen';

    case CursorArrowRays = 'cursor-arrow-rays';

    case CursorArrowRipple = 'cursor-arrow-ripple';

    case DevicePhoneMobile = 'device-phone-mobile';

    case DeviceTablet = 'device-tablet';

    case Divide = 'divide';

    case Document = 'document';

    case DocumentArrowDown = 'document-arrow-down';

    case DocumentArrowUp = 'document-arrow-up';

    case DocumentChartBar = 'document-chart-bar';

    case DocumentCheck = 'document-check';

    case DocumentCurrencyBangladeshi = 'document-currency-bangladeshi';

    case DocumentCurrencyDollar = 'document-currency-dollar';

    case DocumentCurrencyEuro = 'document-currency-euro';

    case DocumentCurrencyPound = 'document-currency-pound';

    case DocumentCurrencyRupee = 'document-currency-rupee';

    case DocumentCurrencyYen = 'document-currency-yen';

    case DocumentDuplicate = 'document-duplicate';

    case DocumentMagnifyingGlass = 'document-magnifying-glass';

    case DocumentMinus = 'document-minus';

    case DocumentPlus = 'document-plus';

    case DocumentText = 'document-text';

    case EllipsisHorizontal = 'ellipsis-horizontal';

    case EllipsisHorizontalCircle = 'ellipsis-horizontal-circle';

    case EllipsisVertical = 'ellipsis-vertical';

    case Envelope = 'envelope';

    case EnvelopeOpen = 'envelope-open';

    case Equals = 'equals';

    case ExclamationCircle = 'exclamation-circle';

    case ExclamationTriangle = 'exclamation-triangle';

    case Eye = 'eye';

    case EyeDropper = 'eye-dropper';

    case EyeSlash = 'eye-slash';

    case FaceFrown = 'face-frown';

    case FaceSmile = 'face-smile';

    case Film = 'film';

    case FingerPrint = 'finger-print';

    case Fire = 'fire';

    case Flag = 'flag';

    case Folder = 'folder';

    case FolderArrowDown = 'folder-arrow-down';

    case FolderMinus = 'folder-minus';

    case FolderOpen = 'folder-open';

    case FolderPlus = 'folder-plus';

    case Forward = 'forward';

    case Funnel = 'funnel';

    case Gif = 'gif';

    case Gift = 'gift';

    case GiftTop = 'gift-top';

    case GlobeAlt = 'globe-alt';

    case GlobeAmericas = 'globe-americas';

    case GlobeAsiaAustralia = 'globe-asia-australia';

    case GlobeEuropeAfrica = 'globe-europe-africa';

    case H1 = 'h1';

    case H2 = 'h2';

    case H3 = 'h3';

    case HandRaised = 'hand-raised';

    case HandThumbDown = 'hand-thumb-down';

    case HandThumbUp = 'hand-thumb-up';

    case Hashtag = 'hashtag';

    case Heart = 'heart';

    case Home = 'home';

    case HomeModern = 'home-modern';

    case Identification = 'identification';

    case Inbox = 'inbox';

    case InboxArrowDown = 'inbox-arrow-down';

    case InboxStack = 'inbox-stack';

    case InformationCircle = 'information-circle';

    case Italic = 'italic';

    case Key = 'key';

    case Language = 'language';

    case Lifebuoy = 'lifebuoy';

    case LightBulb = 'light-bulb';

    case Link = 'link';

    case LinkSlash = 'link-slash';

    case ListBullet = 'list-bullet';

    case LockClosed = 'lock-closed';

    case LockOpen = 'lock-open';

    case MagnifyingGlass = 'magnifying-glass';

    case MagnifyingGlassCircle = 'magnifying-glass-circle';

    case MagnifyingGlassMinus = 'magnifying-glass-minus';

    case MagnifyingGlassPlus = 'magnifying-glass-plus';

    case Map = 'map';

    case MapPin = 'map-pin';

    case Megaphone = 'megaphone';

    case Microphone = 'microphone';

    case Minus = 'minus';

    case MinusCircle = 'minus-circle';

    case Moon = 'moon';

    case MusicalNote = 'musical-note';

    case Newspaper = 'newspaper';

    case NoSymbol = 'no-symbol';

    case NumberedList = 'numbered-list';

    case PaintBrush = 'paint-brush';

    case PaperAirplane = 'paper-airplane';

    case PaperClip = 'paper-clip';

    case Pause = 'pause';

    case PauseCircle = 'pause-circle';

    case Pencil = 'pencil';

    case PencilSquare = 'pencil-square';

    case PercentBadge = 'percent-badge';

    case Phone = 'phone';

    case PhoneArrowDownLeft = 'phone-arrow-down-left';

    case PhoneArrowUpRight = 'phone-arrow-up-right';

    case PhoneXMark = 'phone-x-mark';

    case Photo = 'photo';

    case Play = 'play';

    case PlayCircle = 'play-circle';

    case PlayPause = 'play-pause';

    case Plus = 'plus';

    case PlusCircle = 'plus-circle';

    case Power = 'power';

    case PresentationChartBar = 'presentation-chart-bar';

    case PresentationChartLine = 'presentation-chart-line';

    case Printer = 'printer';

    case PuzzlePiece = 'puzzle-piece';

    case QrCode = 'qr-code';

    case QuestionMarkCircle = 'question-mark-circle';

    case QueueList = 'queue-list';

    case Radio = 'radio';

    case ReceiptPercent = 'receipt-percent';

    case ReceiptRefund = 'receipt-refund';

    case RectangleGroup = 'rectangle-group';

    case RectangleStack = 'rectangle-stack';

    case RocketLaunch = 'rocket-launch';

    case Rss = 'rss';

    case Scale = 'scale';

    case Scissors = 'scissors';

    case Server = 'server';

    case ServerStack = 'server-stack';

    case Share = 'share';

    case ShieldCheck = 'shield-check';

    case ShieldExclamation = 'shield-exclamation';

    case ShoppingBag = 'shopping-bag';

    case ShoppingCart = 'shopping-cart';

    case Signal = 'signal';

    case SignalSlash = 'signal-slash';

    case Slash = 'slash';

    case Sparkles = 'sparkles';

    case SpeakerWave = 'speaker-wave';

    case SpeakerXMark = 'speaker-x-mark';

    case Square2Stack = 'square-2-stack';

    case Square3Stack3d = 'square-3-stack-3d';

    case Squares2x2 = 'squares-2x2';

    case SquaresPlus = 'squares-plus';

    case Star = 'star';

    case Stop = 'stop';

    case StopCircle = 'stop-circle';

    case Strikethrough = 'strikethrough';

    case Sun = 'sun';

    case Swatch = 'swatch';

    case TableCells = 'table-cells';

    case Tag = 'tag';

    case Ticket = 'ticket';

    case Trash = 'trash';

    case Trophy = 'trophy';

    case Truck = 'truck';

    case Tv = 'tv';

    case Underline = 'underline';

    case User = 'user';

    case UserCircle = 'user-circle';

    case UserGroup = 'user-group';

    case UserMinus = 'user-minus';

    case UserPlus = 'user-plus';

    case Users = 'users';

    case Variable = 'variable';

    case VideoCamera = 'video-camera';

    case VideoCameraSlash = 'video-camera-slash';

    case ViewColumns = 'view-columns';

    case ViewfinderCircle = 'viewfinder-circle';

    case Wallet = 'wallet';

    case Wifi = 'wifi';

    case Window = 'window';

    case Wrench = 'wrench';

    case WrenchScrewdriver = 'wrench-screwdriver';

    case XCircle = 'x-circle';

    case XMark = 'x-mark';

    /**
     * The file of the icon, in the drawing made for the size asked:
     * outline for 24 pixels, mini for 20, micro for 16.
     */
    public function svgPath(IconSize $size): string
    {
        $drawing = match ($size) {
            IconSize::Large => 'o',
            IconSize::Medium => 'm',
            IconSize::Small => 'c',
        };

        return InstalledVersions::getInstallPath('blade-ui-kit/blade-heroicons')."/resources/svg/{$drawing}-{$this->value}.svg";
    }
}
