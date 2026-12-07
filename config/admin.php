<?php

return [
    // Admin screens in their own app shell (sidebar, top bar, no public
    // header or footer). Set ADMIN_SHELL=false to put them back inside the
    // public site's header and footer.
    'shell' => (bool) env('ADMIN_SHELL', true),
];
