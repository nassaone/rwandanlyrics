<?php

return [
    // Set COMMENTS_REQUIRE_APPROVAL=true in .env to hold every new comment for an editor.
    'require_approval' => (bool) env('COMMENTS_REQUIRE_APPROVAL', false),
    // Different visitors who must report a comment before it is hidden automatically.
    'report_threshold' => 3,
];
