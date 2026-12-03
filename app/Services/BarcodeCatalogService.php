<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Support\Facades\Http;

class BarcodeCatalogService
{
    private const CATALOG_RELATIVE_PATH = 'data/india_products.tsv';

    /**
     * Map Open Food Facts PNNS food groups to default Kirana Store categories.
     *
     * @var array<string, string>
     */
    private const PNNS_CATEGORY_MAP = [
        'Biscuits and cakes' => 'Biscuits and Snacks',
        'Appetizers' => 'Biscuits and Snacks',
        'Salty and fatty products' => 'Biscuits and Snacks',
        'Salty snacks' => 'Biscuits and Snacks',
        'Sugary snacks' => 'Biscuits and Snacks',
        'Sweets' => 'Biscuits and Snacks',
        'Chocolate products' => 'Biscuits and Snacks',
        'Nuts' => 'Biscuits and Snacks',
        'Dried fruits' => 'Biscuits and Snacks',
        'Beverages' => 'Beverages',
        'Sweetened beverages' => 'Beverages',
        'Artificially sweetened beverages' => 'Beverages',
        'Unsweetened beverages' => 'Beverages',
        'Waters and flavored waters' => 'Beverages',
        'Fruit juices' => 'Beverages',
        'Teas and herbal teas and coffees' => 'Beverages',
        'Milk and dairy products' => 'Dairy Products',
        'Milk and yogurt' => 'Dairy Products',
        'Cheese' => 'Dairy Products',
        'Dairy desserts' => 'Dairy Products',
        'Cereals and potatoes' => 'Rice and Grains',
        'Cereals' => 'Rice and Grains',
        'Breakfast cereals' => 'Rice and Grains',
        'Bread' => 'Packaged Foods',
        'Legumes' => 'Pulses and Dal',
        'Fats' => 'Cooking Oil',
        'Fat and sauces' => 'Packaged Foods',
        'Dressings and sauces' => 'Packaged Foods',
        'Composite foods' => 'Packaged Foods',
        'Pizza pies and quiches' => 'Packaged Foods',
        'Sandwiches' => 'Packaged Foods',
        'One-dish meals' => 'Packaged Foods',
        'Ice cream' => 'Frozen Foods',
        'Fruits and vegetables' => 'Vegetables',
        'Vegetables' => 'Vegetables',
        'Potatoes' => 'Vegetables',
        'Fruits' => 'Fruits',
        'Baby foods' => 'Baby Products',
    ];

    /**
     * Look up a barcode in the bundled India product catalog first, then Open Food Facts API.
     *
     * @return array{
     *     name: string,
     *     brand_name: ?string,
     *     brand_id: ?int,
     *     category_name: ?string,
     *     category_id: ?int,
     *     quantity_label: ?string,
     *     suggested_unit: ?string,
     *     source: string
     * }|null
     */
    public function lookup(string $barcode, bool $allowOnlineFallback = true): ?array
    {
        $barcode = trim($barcode);
        if ($barcode === '') {
            return null;
        }

        $localRecord = $this->findInLocalCatalog($barcode);
        if ($localRecord !== null) {
            return $this->buildSuggestion(
                rawName: $localRecord['name'],
                rawBrands: $localRecord['brands'],
                quantityLabel: $localRecord['quantity_label'],
                categoryHint: $localRecord['category_hint'],
                source: 'india_catalog'
            );
        }

        if (! $allowOnlineFallback) {
            return null;
        }

        return $this->fetchFromOpenFoodFacts($barcode);
    }

    /**
     * Search the sorted TSV catalog using fseek binary search (< 1ms).
     *
     * @return array{code: string, name: string, brands: string, quantity_label: ?string, category_hint: string}|null
     */
    private function findInLocalCatalog(string $barcode): ?array
    {
        $filePath = database_path(self::CATALOG_RELATIVE_PATH);
        if (! is_file($filePath) || ! is_readable($filePath)) {
            return null;
        }

        foreach ($this->barcodeCandidates($barcode) as $candidate) {
            $match = $this->binarySearchTsv($filePath, $candidate);
            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function barcodeCandidates(string $barcode): array
    {
        $candidates = [$barcode];

        if (ctype_digit($barcode)) {
            $len = strlen($barcode);
            if ($len === 12) {
                $candidates[] = '0'.$barcode;
            }
            if ($len < 13) {
                $candidates[] = str_pad($barcode, 13, '0', STR_PAD_LEFT);
            }
            $trimmed = ltrim($barcode, '0');
            if ($trimmed !== '' && $trimmed !== $barcode) {
                $candidates[] = $trimmed;
            }
        }

        return array_values(array_unique($candidates));
    }

    /**
     * @return array{code: string, name: string, brands: string, quantity_label: ?string, category_hint: string}|null
     */
    private function binarySearchTsv(string $filePath, string $target): ?array
    {
        $size = filesize($filePath);
        if ($size === false || $size === 0) {
            return null;
        }

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            return null;
        }

        try {
            $low = 0;
            $high = $size;

            while ($high - $low > 4096) {
                $mid = intdiv($low + $high, 2);
                fseek($handle, $mid);
                if ($mid > 0) {
                    fgets($handle);
                }

                $lineStart = ftell($handle);
                $line = fgets($handle);
                if ($line === false || $lineStart === false || $lineStart >= $high) {
                    break;
                }

                $tabPos = strpos($line, "\t");
                $code = $tabPos === false ? rtrim($line, "\r\n") : substr($line, 0, $tabPos);
                $cmp = strcmp($code, $target);

                if ($cmp === 0) {
                    return $this->parseTsvLine($line);
                }

                if ($cmp < 0) {
                    $nextOffset = ftell($handle);
                    if ($nextOffset === false) {
                        break;
                    }
                    $low = $nextOffset;
                } else {
                    $high = $lineStart;
                }
            }

            fseek($handle, $low);
            while (($pos = ftell($handle)) !== false && $pos <= $high && ($line = fgets($handle)) !== false) {
                $tabPos = strpos($line, "\t");
                $code = $tabPos === false ? rtrim($line, "\r\n") : substr($line, 0, $tabPos);
                $cmp = strcmp($code, $target);

                if ($cmp === 0) {
                    return $this->parseTsvLine($line);
                }

                if ($cmp > 0) {
                    break;
                }
            }

            return null;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array{code: string, name: string, brands: string, quantity_label: ?string, category_hint: string}|null
     */
    private function parseTsvLine(string $line): ?array
    {
        $cols = explode("\t", rtrim($line, "\r\n"));
        if (count($cols) < 3) {
            return null;
        }

        $qAmt = trim($cols[3] ?? '');
        $qUnit = trim($cols[4] ?? '');
        $quantityLabel = trim($qAmt.($qAmt !== '' && $qUnit !== '' ? ' ' : '').$qUnit);

        return [
            'code' => trim($cols[0]),
            'name' => trim($cols[1]),
            'brands' => trim($cols[2]),
            'quantity_label' => $quantityLabel !== '' ? $quantityLabel : null,
            'category_hint' => trim($cols[5] ?? ''),
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     brand_name: ?string,
     *     brand_id: ?int,
     *     category_name: ?string,
     *     category_id: ?int,
     *     quantity_label: ?string,
     *     suggested_unit: ?string,
     *     source: string
     * }|null
     */
    private function fetchFromOpenFoodFacts(string $barcode): ?array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'WeBotAppKiranaPOS/1.0 (barcode-lookup)',
            ])->timeout(3)->get("https://world.openfoodfacts.org/api/v2/product/{$barcode}.json", [
                'fields' => 'product_name,product_name_en,generic_name,brands,quantity,pnns_groups_1,pnns_groups_2',
            ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();
            if (($payload['status'] ?? 0) !== 1 || empty($payload['product']) || ! is_array($payload['product'])) {
                return null;
            }

            $data = $payload['product'];
            $rawName = trim((string) ($data['product_name'] ?? $data['product_name_en'] ?? $data['generic_name'] ?? ''));
            $rawBrands = trim((string) ($data['brands'] ?? ''));
            $quantityLabel = trim((string) ($data['quantity'] ?? '')) ?: null;
            $cat2 = trim((string) ($data['pnns_groups_2'] ?? ''));
            $cat1 = trim((string) ($data['pnns_groups_1'] ?? ''));
            $categoryHint = ($cat2 !== '' && $cat2 !== 'unknown') ? $cat2 : (($cat1 !== '' && $cat1 !== 'unknown') ? $cat1 : '');

            return $this->buildSuggestion(
                rawName: $rawName,
                rawBrands: $rawBrands,
                quantityLabel: $quantityLabel,
                categoryHint: $categoryHint,
                source: 'open_food_facts'
            );
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{
     *     name: string,
     *     brand_name: ?string,
     *     brand_id: ?int,
     *     category_name: ?string,
     *     category_id: ?int,
     *     quantity_label: ?string,
     *     suggested_unit: ?string,
     *     source: string
     * }|null
     */
    private function buildSuggestion(
        string $rawName,
        string $rawBrands,
        ?string $quantityLabel,
        string $categoryHint,
        string $source
    ): ?array {
        $brandName = $rawBrands !== '' ? trim(explode(',', $rawBrands)[0]) : null;
        if ($brandName === '') {
            $brandName = null;
        }

        if ($rawName === '' && $brandName === null) {
            return null;
        }

        $parts = [];
        if ($brandName !== null && ($rawName === '' || stripos($rawName, $brandName) === false)) {
            $parts[] = $brandName;
        }
        if ($rawName !== '') {
            $parts[] = $rawName;
        }

        $combinedName = implode(' ', $parts);
        if ($quantityLabel !== null) {
            $compactQty = str_replace(' ', '', $quantityLabel);
            $compactName = str_replace(' ', '', $combinedName);
            if (stripos($combinedName, $quantityLabel) === false && stripos($compactName, $compactQty) === false) {
                $parts[] = $quantityLabel;
            }
        }

        $matchedBrandId = $this->matchBrandId($brandName);
        [$matchedCategoryId, $mappedCategoryName] = $this->matchCategory($categoryHint);

        return [
            'name' => implode(' ', $parts),
            'brand_name' => $brandName,
            'brand_id' => $matchedBrandId,
            'category_name' => $mappedCategoryName,
            'category_id' => $matchedCategoryId,
            'quantity_label' => $quantityLabel,
            'suggested_unit' => $this->suggestUnitFromQuantity($quantityLabel),
            'source' => $source,
        ];
    }

    private function matchBrandId(?string $brandName): ?int
    {
        if ($brandName === null) {
            return null;
        }

        $exact = Brand::where('is_active', true)
            ->whereRaw('lower(name) = ?', [strtolower($brandName)])
            ->value('id');

        if ($exact) {
            return (int) $exact;
        }

        $partial = Brand::where('is_active', true)
            ->where('name', 'like', "%{$brandName}%")
            ->value('id');

        return $partial ? (int) $partial : null;
    }

    /**
     * @return array{0: ?int, 1: ?string}
     */
    private function matchCategory(string $categoryHint): array
    {
        if ($categoryHint === '') {
            return [null, null];
        }

        $mapped = self::PNNS_CATEGORY_MAP[$categoryHint] ?? null;
        $searchName = $mapped ?? $categoryHint;

        $categoryId = Category::where('is_active', true)
            ->whereRaw('lower(name) = ?', [strtolower($searchName)])
            ->value('id');

        return [$categoryId ? (int) $categoryId : null, $mapped ?? $categoryHint];
    }

    private function suggestUnitFromQuantity(?string $quantityLabel): ?string
    {
        if ($quantityLabel === null) {
            return null;
        }

        $q = strtolower(trim($quantityLabel));
        if (preg_match('/(?:^|\d|\s)(kg|kilogram|kgs)\b/', $q)) {
            return 'kg';
        }
        if (preg_match('/(?:^|\d|\s)(g|gm|gms|gram|grams)\b/', $q)) {
            return 'g';
        }
        if (preg_match('/(?:^|\d|\s)(l|ltr|litre|liters)\b/', $q)) {
            return 'l';
        }
        if (preg_match('/(?:^|\d|\s)(ml|millilitre)\b/', $q)) {
            return 'ml';
        }

        return null;
    }
}
