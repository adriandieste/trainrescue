<?php

namespace App\Support;

class ExerciseMaterials
{
    /**
     * Convierte el material escrito por el entrenador (separado por comas o líneas) en una lista.
     *
     * @return array<int, string>
     */
    public static function parse(?string $materials): array
    {
        if (! $materials) {
            return [];
        }

        return collect(preg_split('/[,\n]+/', $materials) ?: [])
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}
