## Project Website Managament backend API HRIS
### Setup
1.  Install Laravel 12
   ```bash
    laravel new nama_project
   ```
2.  Install sanctum
   ```bash
    composer require laravel/sanctum
    composer require spatie/laravel-permission
    php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
    php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
    php artisan migrate
    composer require barryvdh/laravel-dompdf
    php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
   ```


### Feature Testing
```bash
php artisan test --coverage-html coverage
```
