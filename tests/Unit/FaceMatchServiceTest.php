<?php

namespace Tests\Unit;

use App\Services\FaceMatchService;
use PHPUnit\Framework\TestCase;

class FaceMatchServiceTest extends TestCase
{
    public function test_identical_descriptors_have_zero_distance(): void
    {
        $service = new FaceMatchService;
        $descriptor = array_fill(0, 128, 0.3);

        $this->assertSame(0.0, $service->euclideanDistance($descriptor, $descriptor));
        $this->assertTrue($service->isMatch($descriptor, $descriptor, 0.5));
    }

    public function test_far_apart_descriptors_do_not_match(): void
    {
        $service = new FaceMatchService;
        $stored = array_fill(0, 128, 0.1);
        $submitted = array_fill(0, 128, 5.0);

        $this->assertFalse($service->isMatch($stored, $submitted, 0.5));
    }

    public function test_match_is_inclusive_at_the_threshold_boundary(): void
    {
        $service = new FaceMatchService;

        $this->assertTrue($service->isMatch([0.0], [0.5], 0.5));
        $this->assertFalse($service->isMatch([0.0], [0.51], 0.5));
    }
}
