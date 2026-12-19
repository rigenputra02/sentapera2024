$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
Push-Location $root
try {
    Write-Host ""
    Write-Host "======================================"
    Write-Host " SENTAPERA FEATURE INTEGRATION TEST"
    Write-Host "======================================"
    Write-Host ""
    $phpCode = @'
<?php
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(
    Illuminate\Contracts\Console\Kernel::class
)->bootstrap();
$api = app(App\Services\FastApiService::class);
$text = "Kebijakan TAPERA sangat memberatkan masyarakat karena potongan gaji semakin besar.";
$expected = [
    "cnb_ig" => [
        "6-4" => [5990, 3000],
        "7-3" => [6725, 3000],
        "8-2" => [7394, 3000],
        "9-1" => [8186, 3000],
    ],
    "cnb_no_ig" => [
        "6-4" => [5990, 5990],
        "7-3" => [6725, 6725],
        "8-2" => [7394, 7394],
        "9-1" => [8186, 8186],
    ],
    "svm_ig" => [
        "6-4" => [5990, 3000],
        "7-3" => [6725, 3000],
        "8-2" => [2609, 2609],
        "9-1" => [2788, 2788],
    ],
    "svm_no_ig" => [
        "6-4" => [5990, 5990],
        "7-3" => [6725, 6725],
        "8-2" => [7394, 7394],
        "9-1" => [8186, 8186],
    ],
];
function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
$passed = 0;
$failed = 0;
foreach ($expected as $model => $ratios) {
    foreach ($ratios as $ratio => $dimensions) {
        try {
            $response = $api->analyzeFeatures(
                $text,
                $model,
                $ratio,
                30
            );
            check(
                $response["success"] === true,
                "API request failed."
            );
            $data = $response["data"];
            $ig = $data["information_gain"];
            $stats = $ig["statistics"];
            $vectors = $data["vectors"];
            $features = $data["tfidf"]["features"];
            $expectedIg = !str_ends_with(
                $model,
                "_no_ig"
            );
            check(
                $data["model_type"] === $model,
                "Unexpected model type."
            );
            check(
                $ig["enabled"] === $expectedIg,
                "Incorrect IG status."
            );
            check(
                $stats["total_features"] === $dimensions[0],
                "Incorrect vocabulary size."
            );
            check(
                $stats["selected_features"] === $dimensions[1],
                "Incorrect selected features."
            );
            check(
                $vectors["before_shape"] === [1, $dimensions[0]],
                "Incorrect initial vector shape."
            );
            check(
                $vectors["after_shape"] === [1, $dimensions[1]],
                "Incorrect final vector shape."
            );
            check(
                $stats["active_after"] <= $stats["active_before"],
                "Invalid active feature count."
            );
            check(
                count($vectors["before"])
                    === $stats["active_before"],
                "Initial sparse vector count mismatch."
            );
            check(
                count($vectors["after"])
                    === $stats["active_after"],
                "Final sparse vector count mismatch."
            );
            check(
                $stats["removed_features"]
                    === $dimensions[0] - $dimensions[1],
                "Incorrect removed feature count."
            );
            $beforeByTerm = [];
            foreach ($vectors["before"] as $item) {
                $beforeByTerm[$item["term"]] =
                    $item["weight"];
            }
            $afterByTerm = [];
            foreach ($vectors["after"] as $item) {
                $afterByTerm[$item["term"]] =
                    $item["weight"];
                check(
                    isset($beforeByTerm[$item["term"]]),
                    "Unexpected term after selection."
                );
                check(
                    abs(
                        $beforeByTerm[$item["term"]]
                        - $item["weight"]
                    ) < 1e-8,
                    "TF-IDF weight changed after selection."
                );
            }
            $norm = $data["tfidf"]["statistics"]
                ["normalization_factor"];
            $sumSquared = 0;
            foreach ($features as $feature) {
                $expectedTf =
                    1 + log($feature["frequency"]);
                check(
                    abs($expectedTf - $feature["tf"]) < 1e-8,
                    "Sublinear TF mismatch."
                );
                $expectedRaw =
                    $feature["tf"] * $feature["idf"];
                check(
                    abs(
                        $expectedRaw
                        - $feature["raw_tfidf"]
                    ) < 1e-8,
                    "Raw TF-IDF mismatch."
                );
                if ($norm > 0) {
                    check(
                        abs(
                            $feature["raw_tfidf"] / $norm
                            - $feature["tfidf"]
                        ) < 1e-8,
                        "L2 normalization mismatch."
                    );
                }
                $sumSquared +=
                    $feature["tfidf"] ** 2;
                check(
                    isset($afterByTerm[$feature["term"]])
                        === $feature["selected"],
                    "Selection mask mismatch."
                );
                if (!$expectedIg) {
                    check(
                        $feature["ig_score"] === null,
                        "Unexpected IG score."
                    );
                }
            }
            if (count($features) > 0) {
                check(
                    abs($sumSquared - 1.0) < 1e-8,
                    "Initial vector is not L2 normalized."
                );
            }
            if (!$expectedIg) {
                check(
                    $ig["top_features"] === [],
                    "Unexpected IG ranking."
                );
                check(
                    $stats["active_before"]
                        === $stats["active_after"],
                    "No-IG model changed active features."
                );
            }
            if ($dimensions[0] === $dimensions[1]) {
                check(
                    $stats["active_before"]
                        === $stats["active_after"],
                    "All-retained model removed features."
                );
            }
            printf(
                "%-12s %-5s %5d -> %-5d | Active: %3d -> %-3d | PASS\n",
                $model,
                $ratio,
                $dimensions[0],
                $dimensions[1],
                $stats["active_before"],
                $stats["active_after"]
            );
            $passed++;
        } catch (Throwable $exception) {
            printf(
                "%-12s %-5s FAIL: %s\n",
                $model,
                $ratio,
                $exception->getMessage()
            );
            $failed++;
        }
    }
}
echo "\n======================================\n";
echo "PASSED : {$passed}\n";
echo "FAILED : {$failed}\n";
echo "======================================\n";
exit($failed > 0 ? 1 : 0);
'@
    $phpCode | docker compose exec -T app php
    if ($LASTEXITCODE -ne 0) {
        throw "Feature integration test failed."
    }
    Write-Host ""
    Write-Host "All integration tests passed." `
        -ForegroundColor Green
}
finally {
    Pop-Location
}
