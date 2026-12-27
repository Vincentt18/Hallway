<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * @param  string|null  $title  The page's name in the browser tab ("Events · Hallway"). Pages
     *                              built with <x-page title="…"> get theirs from that; others pass it here.
     */
    public function __construct(public ?string $title = null) {}

    public function render(): View
    {
        return view('layouts.app');
    }
}
