<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Scheduler Engine Driver
    |--------------------------------------------------------------------------
    |
    | Supported: "cpsat" (Google OR-Tools Constraint Programming), "heuristic" (PHP Greedy)
    |
    */
    'driver' => env('SCHEDULER_DRIVER', 'cpsat'),

    /*
    |--------------------------------------------------------------------------
    | Python Binary Path & Solver Script
    |--------------------------------------------------------------------------
    |
    | Path to the Python executable and OR-Tools CP-SAT solver script.
    |
    */
    'python_path' => env('PYTHON_PATH', 'python'),
    'solver_script' => base_path('scripts/scheduler_solver.py'),

    /*
    |--------------------------------------------------------------------------
    | CP-SAT Solver Settings
    |--------------------------------------------------------------------------
    |
    | Default timeout in seconds and number of worker threads for CP-SAT.
    |
    */
    'timeout' => (int) env('SCHEDULER_TIMEOUT', 30),
    'num_workers' => (int) env('SCHEDULER_WORKERS', 8),
];
