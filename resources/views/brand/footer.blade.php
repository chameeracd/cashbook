<?php
use Orchid\Platform\Dashboard;
?>
<footer class="py-4 border-top">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
    <!-- Left Content -->
    <p class="mb-0 text-body-secondary">{{ config('app.name') }} &copy; 2027 <a href="https://cdsoft.lk" target="_blank">cdsoft.lk</a>. All rights reserved.</p>
    
    <!-- Right Content -->
    version {{ Dashboard::version() }}
  </div>
</footer>