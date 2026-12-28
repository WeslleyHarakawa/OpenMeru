<?php

return [
    // Photos from gravatar.com for addresses without an uploaded one. The server asks Gravatar
    // (with a hash of the address), so it never sees who is reading. OPENMERU_GRAVATAR=false turns it off.
    'gravatar' => (bool) env('OPENMERU_GRAVATAR', true),
];
