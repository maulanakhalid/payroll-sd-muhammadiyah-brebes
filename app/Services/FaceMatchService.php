<?php

namespace App\Services;

class FaceMatchService
{
    public const DESCRIPTOR_LENGTH = 128;

    public function euclideanDistance(array $a, array $b): float
    {
        $sum = 0.0;

        foreach ($a as $index => $value) {
            $sum += ($value - $b[$index]) ** 2;
        }

        return sqrt($sum);
    }

    public function isMatch(array $storedDescriptor, array $submittedDescriptor, float $threshold): bool
    {
        return $this->euclideanDistance($storedDescriptor, $submittedDescriptor) <= $threshold;
    }
}
