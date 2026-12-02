<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('expenses:process-recurring')->daily();
