<?php

namespace Tests\Unit;

use App\Support\ImageStore;
use PHPUnit\Framework\TestCase;

class ImageStoreTest extends TestCase
{
    public function test_uploaded_pictures_are_jpg_png_or_webp_within_the_given_size(): void
    {
        $this->assertSame(['file', 'mimes:jpg,jpeg,png,webp', 'max:15360'], ImageStore::uploadRules());
        $this->assertSame(['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'], ImageStore::uploadRules(10240));
    }
}
