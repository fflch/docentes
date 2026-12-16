<?php

use Illuminate\Support\Facades\Schedule;

// Atualiza a cópia local dos docentes uma vez por dia, de madrugada.
// Precisa do agendador rodando: serviço "scheduler" do docker-compose ou schedule:run no cron.
Schedule::command('docentes:sync')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/docentes-sync.log'));

// Depois dos docentes, o Lattes (só os currículos que mudaram)
Schedule::command('lattes:sync')
    ->dailyAt('04:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/lattes-sync.log'));

// Orientações, disciplinas e cursos de extensão do momento
Schedule::command('atividades:sync')
    ->dailyAt('05:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/atividades-sync.log'));
