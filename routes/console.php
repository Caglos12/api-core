<?php

use Illuminate\Support\Facades\Schedule;

// Limpia tokens de Sanctum expirados hace más de 24 h
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Depura la bitácora (config activitylog.delete_records_older_than_days)
Schedule::command('activitylog:clean')->weekly();
