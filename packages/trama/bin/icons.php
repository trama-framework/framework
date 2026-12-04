<?php

declare(strict_types=1);

/*
 * Writes src/Screen/Icon/Icon.php from the icons of Heroicons that are
 * installed: one case for each icon, named after its file. An icon enters
 * only when it has the three drawings a panel asks for, one for each size.
 *
 * The enum is never typed by hand. Run this after the version of
 * blade-ui-kit/blade-heroicons changes, and read what it says: a name that
 * left is a break for whoever used it.
 *
 *   php bin/icons.php          writes the file
 *   php bin/icons.php --print  prints it, and writes nothing
 */

const ICONS = __DIR__.'/../vendor/blade-ui-kit/blade-heroicons/resources/svg';
const TARGET = __DIR__.'/../src/Screen/Icon/Icon.php';

/**
 * The name of a case, from the name of a file: "squares-2x2" is "Squares2x2".
 */
function caseName(string $icon): string
{
    return implode('', array_map(ucfirst(...), explode('-', $icon)));
}

/**
 * @return list<string>
 */
function installedIcons(): array
{
    $icons = [];

    // Outline is drawn for 24 pixels, mini ("m") for 20 and micro ("c") for 16.
    // A few old names have no micro drawing: they are left out.
    foreach (glob(ICONS.'/o-*.svg') ?: [] as $file) {
        $icon = substr(basename($file, '.svg'), 2);

        if (is_file(ICONS."/m-{$icon}.svg") && is_file(ICONS."/c-{$icon}.svg")) {
            $icons[] = $icon;
        }
    }

    sort($icons);

    return $icons;
}

/**
 * @param  list<string>  $icons
 */
function enumOf(array $icons): string
{
    $cases = implode("\n\n", array_map(
        static fn (string $icon): string => '    case '.caseName($icon)." = '{$icon}';",
        $icons,
    ));

    return <<<PHP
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
        {$cases}

            /**
             * The file of the icon, in the drawing made for the size asked:
             * outline for 24 pixels, mini for 20, micro for 16.
             */
            public function svgPath(IconSize \$size): string
            {
                \$drawing = match (\$size) {
                    IconSize::Large => 'o',
                    IconSize::Medium => 'm',
                    IconSize::Small => 'c',
                };

                return InstalledVersions::getInstallPath('blade-ui-kit/blade-heroicons')."/resources/svg/{\$drawing}-{\$this->value}.svg";
            }
        }

        PHP;
}

$icons = installedIcons();

if ($icons === []) {
    fwrite(STDERR, 'No icon was found in '.ICONS.". Install the dependencies first.\n");

    exit(1);
}

$enum = enumOf($icons);

if (in_array('--print', $argv, true)) {
    echo $enum;

    exit(0);
}

file_put_contents(TARGET, $enum);

fwrite(STDOUT, count($icons).' icons written to '.realpath(TARGET).".\n");
