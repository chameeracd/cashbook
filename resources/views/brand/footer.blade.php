<?php
use Orchid\Platform\Dashboard;
?>
<!-- <p class="small m-n float-start">
    © Copyright {{date('Y')}}
    <a href="{{ config('app.url') }}" target="_blank">
        {{ config('app.name') }}
    </a>
</p>
<p class="float-end">
    version {{ Dashboard::version() }}
</p> -->
<footer class="py-4 border-top">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
    <!-- Left Content -->
    <p class="mb-0 text-body-secondary">&copy; 2026 YourBrand. All rights reserved.</p>
    
    <!-- Right Content -->
    version {{ Dashboard::version() }}
  </div>
</footer>