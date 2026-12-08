# Step 49: category photos you already put in public\images\categories show in the CMS and home page
# ASCII only. Run from D:\IdeaProjects\cinnamon-passport

if (-not (Test-Path 'artisan')) { Write-Host "ERROR: run this in the project folder" -ForegroundColor Red; exit 1 }
$utf8 = New-Object System.Text.UTF8Encoding($false)
$root = (Get-Location).Path

function Save($path, $content) {
    $full = Join-Path $root $path
    $dir = Split-Path $full -Parent
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
    $content = $content -replace "`r`n", "`n"
    [System.IO.File]::WriteAllText($full, $content, $utf8)
    Write-Host "wrote: $path"
}

function Patch($path, $find, $replace, $marker) {
    $full = Join-Path $root $path
    if (-not (Test-Path $full)) { Write-Warning "missing file: $path"; return }
    $t = [System.IO.File]::ReadAllText($full, $utf8)
    if ($t.Contains($marker)) { Write-Host "skipped (already done): $path"; return }
    if (-not $t.Contains($find)) { Write-Warning "COULD NOT PATCH $path - text not found: $find"; return }
    $i = $t.IndexOf($find)
    $t = $t.Substring(0, $i) + $replace + $t.Substring($i + $find.Length)
    [System.IO.File]::WriteAllText($full, $t, $utf8)
    Write-Host "patched: $path"
}








$find = @'
return \Illuminate\Database\Eloquent\Casts\Attribute::get(fn () => $this->image_path ? '/storage/'.$this->image_path : null);
'@.Trim()
$new = @'
return \Illuminate\Database\Eloquent\Casts\Attribute::get(function () {
            if ($this->image_path) {
                return '/storage/'.$this->image_path;
            }

            // photos you already put in public/images/categories (named like the category slug)
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                if (file_exists(public_path("images/categories/{$this->slug}.{$ext}"))) {
                    return "/images/categories/{$this->slug}.{$ext}";
                }
            }

            return null;
        });
'@.TrimEnd()
Patch 'app\Models\Category.php' $find $new 'images/categories/{'

Patch 'resources\js\Pages\Admin\Categories\Index.vue' '<button v-if="c.image_url" type="button" @click="removeImage(c)"' '<button v-if="c.image_path" type="button" @click="removeImage(c)"' 'v-if="c.image_path"'

Write-Host "Building frontend..." -ForegroundColor Cyan
npm run build
Write-Host "Running tests..." -ForegroundColor Cyan
php artisan test
Write-Host "DONE. Ctrl+F5 on Admin > Categories: your photos show there now." -ForegroundColor Green
