<?php

declare(strict_types=1);

namespace Trama\Screen\Theme;

/**
 * The look of a panel: colours, typefaces, corner radius, shadows and dark mode.
 *
 * Every default is written here. A project extends this class and overrides
 * only what differs.
 */
class TramaTheme
{
    public function primaryColor(): ColorScale
    {
        return new ColorScale(
            shade50: '#FAFEE7',
            shade100: '#F3FCCB',
            shade200: '#E8FA9C',
            shade300: '#DDF77F',
            shade400: '#C8F03C',
            shade500: '#A8D420',
            shade600: '#83AA14',
            shade700: '#638114',
            shade800: '#4F6616',
            shade900: '#435617',
            shade950: '#233007',
        );
    }

    public function grayColor(): ColorScale
    {
        return new ColorScale(
            shade50: '#FAFAF9',
            shade100: '#F2F2F0',
            shade200: '#D9D9D4',
            shade300: '#C4C4BF',
            shade400: '#A3A3A3',
            shade500: '#737373',
            shade600: '#5C5C5C',
            shade700: '#3D3D3D',
            shade800: '#2E2E2E',
            shade900: '#171717',
            shade950: '#0A0A0A',
        );
    }

    public function bodyFont(): string
    {
        return 'Inter';
    }

    public function headingFont(): string
    {
        return 'JetBrains Mono';
    }

    public function codeFont(): string
    {
        return 'JetBrains Mono';
    }

    /**
     * The font files the project brings. The default typefaces come with the framework.
     *
     * @return list<FontFile>
     */
    public function fontFiles(): array
    {
        return [];
    }

    /**
     * The image shown as the logo of the panel. Without one, the panel shows its name.
     */
    public function logo(): ?Logo
    {
        return null;
    }

    public function cornerRadius(): CornerRadius
    {
        return CornerRadius::Medium;
    }

    public function hasShadows(): bool
    {
        return true;
    }

    public function darkMode(): DarkMode
    {
        return DarkMode::FollowsTheSystem;
    }
}
