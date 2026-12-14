<?php

declare(strict_types=1);

namespace Trama\Screen\Gallery;

/**
 * Pictures the gallery draws itself, as addresses of data: a story reads
 * nothing from the network, so it looks the same everywhere.
 *
 * @internal
 */
final readonly class GalleryPictures
{
    /** The logo of Acme: a loom and its name, on a wide rectangle. */
    public const string LOGO = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 120 40%22%3E%3Crect width=%22120%22 height=%2240%22 rx=%226%22 fill=%22%234f46e5%22/%3E%3Cpath d=%22M12 8v24M20 8v24M28 8v24M36 8v24%22 stroke=%22%23c7d2fe%22 stroke-width=%222%22/%3E%3Cpath d=%22M6 15h36M6 25h36%22 stroke=%22%23fbbf24%22 stroke-width=%223%22/%3E%3Ctext x=%2252%22 y=%2226%22 font-family=%22sans-serif%22 font-size=%2214%22 fill=%22white%22%3EAcme%3C/text%3E%3C/svg%3E';

    /** A square picture of nothing: what stands for a file that has not arrived, in a case that keeps its pictures waiting. */
    public const string NOT_ARRIVED = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 40 40%22/%3E';
}
