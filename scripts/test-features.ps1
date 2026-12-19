$ErrorActionPreference = "Stop"
$apiUrl = "http://localhost:8011/features/analyze"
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
        try {
            $body = @{
                text = "Kebijakan TAPERA sangat memberatkan masyarakat karena potongan gaji."
                model_type = $model
                ratio = $ratio
                top_k = 30
            } | ConvertTo-Json
            $response = Invoke-RestMethod `
                -Uri $apiUrl `
                -Method Post `
                -ContentType "application/json" `
                -Body $body `
                -TimeoutSec 120
            $data = $response.data
            $stats = $data.information_gain.statistics
            $expectedIG = $model -in @(
                "cnb_ig",
                "svm_ig"
            )
            $valid = (
                $response.success -eq $true -and
                $data.information_gain.enabled -eq $expectedIG -and
                $stats.total_features -gt 0 -and
                $stats.selected_features -gt 0 -and
                $stats.selected_features -le $stats.total_features -and
                $stats.active_after -le $stats.active_before -and
                $data.vectors.before_shape[1] -eq $stats.total_features -and
                $data.vectors.after_shape[1] -eq $stats.selected_features
            )
            if (-not $expectedIG) {
                $valid = (
                    $valid -and
                    $stats.removed_features -eq 0 -and
                    $stats.active_removed -eq 0
                )
            }
            if (-not $valid) {
                throw "Invalid feature analysis response."
            }
            [PSCustomObject]@{
                Model = $model
                Ratio = $ratio
                Before = $stats.total_features
                After = $stats.selected_features
                Active = $stats.active_before
                ActiveSelected = $stats.active_after
                Reduction = [math]::Round(
                    $stats.reduction_percentage,
                    2
                )
                Status = "PASS"
            }
        } catch {
            Write-Warning "$model $ratio : $_"
            [PSCustomObject]@{
                Model = $model
                Ratio = $ratio
                Before = "-"
                After = "-"
                Active = "-"
                ActiveSelected = "-"
                Reduction = "-"
                Status = "FAIL"
            }
        }
    }
}
$results | Format-Table -AutoSize
$passed = @(
    $results |
        Where-Object Status -eq "PASS"
).Count
Write-Host ""
Write-Host "Passed: $passed / 16"
if ($passed -ne 16) {
    exit 1
}
