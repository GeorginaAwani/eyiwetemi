<?php

namespace App\Support;

/**
 * Research pictures and PDFs: where they are kept on the media disk, and how large a picture may be kept.
 */
class ResearchUploads
{
    /** Uploaded research files live under this folder; only those are deleted with their item. */
    public const FOLDER = 'research';

    /** Pictures in research are made no bigger than this on their longest side. */
    public const IMAGE_SIDE = 2000;
}
