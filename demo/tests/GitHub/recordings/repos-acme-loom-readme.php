<?php

declare(strict_types=1);

/*
 * The README of one repository, by its owner and its name: what the page of a repository shows under it.
 * Shape: https://docs.github.com/en/rest/repos/contents#get-a-repository-readme
 */

$text = <<<'MD'
    # Loom

    The loom of Acme: it weaves **wool** and *linen* on three looms.

    ## Run it

    ```sh
    make loom
    ```

    | Loom | Metres a day |
    |------|-------------:|
    | Jacquard | 40 |
    | Wide warp | 65 |

    - [x] Warp
    - [ ] Weft

    Written by hand: <b>this stays text</b>. See the [handbook](https://acme.example.com/handbook).
    MD;

return [
    'documented_at' => 'https://docs.github.com/en/rest/repos/contents#get-a-repository-readme',
    'request' => ['GET', 'https://api.github.com/repos/acme/loom/readme', []],
    'status' => 200,
    'headers' => [],
    'body' => [
        'type' => 'file',
        'encoding' => 'base64',
        'size' => strlen($text),
        'name' => 'README.md',
        'path' => 'README.md',
        // GitHub cuts the base64 in lines of 60 letters.
        'content' => chunk_split(base64_encode($text), 60, "\n"),
        'sha' => '3d21ec53a331a6f037a91c368710b99387d012c1',
        'url' => 'https://api.github.com/repos/acme/loom/contents/README.md',
        'git_url' => 'https://api.github.com/repos/acme/loom/git/blobs/3d21ec53a331a6f037a91c368710b99387d012c1',
        'html_url' => 'https://github.com/acme/loom/blob/main/README.md',
        'download_url' => 'https://raw.githubusercontent.com/acme/loom/main/README.md',
        '_links' => [
            'git' => 'https://api.github.com/repos/acme/loom/git/blobs/3d21ec53a331a6f037a91c368710b99387d012c1',
            'self' => 'https://api.github.com/repos/acme/loom/contents/README.md',
            'html' => 'https://github.com/acme/loom/blob/main/README.md',
        ],
    ],
];
