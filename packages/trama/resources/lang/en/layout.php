<?php

declare(strict_types=1);

return [
    'direction' => 'ltr',
    'skip_to_content' => 'Skip to content',
    'navigation' => 'Sidebar navigation',
    'topbar' => 'Top bar',
    'sidebar' => [
        'open' => 'Open the sidebar',
        'close' => 'Close the sidebar',
    ],
    'theme' => [
        'label' => 'Theme',
        'light' => 'Light theme',
        'dark' => 'Dark theme',
        'system' => 'Same theme as the system',
    ],
    'welcome' => [
        'title' => 'Welcome',
        'heading' => 'The loom is set.',
        'text' => 'This panel is running. Weave your first page, and this screen steps aside.',
        'documentation' => 'Documentation',
        'gallery' => 'Component gallery',
        'page' => 'This address',
        'page_text' => 'Put a page of your own here: register it at "/" in pages() of the panel, in the place of WelcomePage.',
        'login' => 'After a login',
        'login_text' => 'afterLoginPath() of the authenticator of the panel says where a person lands after signing in. Until it says otherwise, it is this address.',
    ],
    'block' => [
        'refused' => 'You have no access to this.',
        'failed' => 'Something went wrong.',
        'failed_help' => 'If you need help, quote the code',
        'try_again' => 'Try again',
        'loading' => 'Loading',
    ],
    'notifications' => [
        'label' => 'Notifications',
        'dismiss' => 'Dismiss',
    ],
];
