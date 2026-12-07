<?php

final class PhilippineLocalities
{
    private static ?array $catalog = null;

    private static function catalog(): array
    {
        // Snapshot from https://psgc.gitlab.io/api/ (cities, barangays, provinces and regions).
        return self::$catalog ??= json_decode(
            file_get_contents(__DIR__ . '/../config/data/philippine-localities.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    public static function city(string $code): ?array
    {
        return self::catalog()[$code] ?? null;
    }

    public static function areas(): array
    {
        $areas = array_unique(array_column(self::catalog(), 1));
        sort($areas, SORT_NATURAL | SORT_FLAG_CASE);
        return $areas;
    }

    public static function cities(?string $selectedArea = null): array
    {
        $options = [];
        foreach (self::catalog() as $code => [$name, $area]) {
            if ($selectedArea !== null && $selectedArea !== $area) continue;
            $label = str_starts_with($name, 'City of ') ? substr($name, 8) . ' City' : $name;
            $options[] = ['code' => (string)$code, 'name' => $selectedArea === null ? "$label, $area" : $label];
        }
        return $options;
    }

    public static function barangays(string $city): ?array
    {
        $locality = self::city($city);
        if (!$locality) return null;
        $options = [];
        foreach ($locality[2] as $code => $name) {
            $options[] = ['code' => (string)$code, 'name' => $name];
        }
        return $options;
    }
}
