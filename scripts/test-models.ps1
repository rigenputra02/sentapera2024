$ErrorActionPreference = "Stop"
$apiUrl = "http://localhost:8011"
$modelTypes = @(
    "cnb_ig",
    "cnb_no_ig",
    "svm_ig",
    "svm_no_ig"
)
$ratios = @(
    "6-4",
    "7-3",
    "8-2",
    "9-1"
)
$results = foreach ($model in $modelTypes) {
    foreach ($ratio in $ratios) {
        $timer = [System.Diagnostics.Stopwatch]::StartNew()
        try {
            $body = @{
                text = "Kebijakan TAPERA sangat memberatkan masyarakat."
                model_type = $model
                ratio = $ratio
            } | ConvertTo-Json
            $response = Invoke-RestMethod `
                -Uri "$apiUrl/predict" `
                -Method Post `
                -ContentType "application/json" `
                -Body $body `
                -TimeoutSec 120
            if (
                $response.success -ne $true -or
                $response.result.prediction -notin @(
                    "positif", "negatif",
                    "positive", "negative"
                )
            ) {
                throw "Invalid prediction response"
            }
            $timer.Stop()
            [PSCustomObject]@{
                Model = $model
                Ratio = $ratio
                Prediction = $response.result.prediction
                TimeMs = $timer.ElapsedMilliseconds
                Status = "PASS"
            }
        } catch {
            $timer.Stop()
            [PSCustomObject]@{
                Model = $model
                Ratio = $ratio
                Prediction = "-"
                TimeMs = $timer.ElapsedMilliseconds
                Status = "FAIL"
            }
            Write-Warning "$model $ratio : $_"
        }
    }
}
$results | Format-Table -AutoSize
$passed = @(
    $results | Where-Object Status -eq "PASS"
).Count
Write-Host ""
Write-Host "Passed: $passed / 16"
if ($passed -ne 16) {
    exit 1
}
